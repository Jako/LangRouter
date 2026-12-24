<?php
/**
 * @package langrouter
 * @subpackage plugin
 */

namespace TreehillStudio\LangRouter\Plugins\Events;

use TreehillStudio\LangRouter\Plugins\Plugin;
use xPDO;

class OnHandleRequest extends Plugin
{
    /**
     * Initialize the plugin event.
     *
     * @return bool
     */
    public function init()
    {
        if ($this->modx->context->get('key') == 'mgr' ||
            (defined('MODX_API_MODE') && MODX_API_MODE) ||
            (defined('MODX_CONNECTOR_INCLUDED') && MODX_CONNECTOR_INCLUDED) ||
            $this->langrouter->isExcludedContext($this->modx->context->get('key'))
        ) {
            return false;
        }

        return true;
    }

    public function process()
    {
        $queryKey = $this->modx->getOption('request_param_alias', null, 'q');
        // An array in the query parameter (i.e. ?q[]=x) is not a valid request path
        if (isset($_REQUEST[$queryKey]) && !is_string($_REQUEST[$queryKey])) {
            unset($_REQUEST[$queryKey], $_GET[$queryKey]);
        }

        $this->langrouter->logRequest('Unhandled request');

        // Get contexts and their cultureKeys
        $contextmap = $this->modx->cacheManager->get($this->langrouter->getOption('cacheKey'), $this->langrouter->getOption('cacheOptions'));
        if (empty($contextmap)) {
            $babelContexts = explode(',', (string)$this->modx->getOption('langrouter.contextKeys', null, $this->modx->getOption('babel.contextKeys'), true));
            $contextmap = $this->langrouter->contextmap($babelContexts);
            $this->modx->cacheManager->set($this->langrouter->getOption('cacheKey'), $contextmap, 0, $this->langrouter->getOption('cacheOptions'));
        }
        $this->langrouter->logDump($contextmap, 'contextmap');

        // Determine language from request
        $query = $this->modx->getOption($queryKey, $_REQUEST, '');

        $cultureKey = (strpos($query, '/') !== false) ? substr($query, 0, strpos($query, '/')) : $query;

        if ($cultureKey || $query === '') {
            // Serve the proper context and language
            $cultureKeys = array();
            foreach (array_keys($contextmap) as $key) {
                $cultureKeys[strtolower($key)] = $key;
            }
            if (isset($cultureKeys[strtolower($cultureKey)])) {
                $matchedKey = $cultureKeys[strtolower($cultureKey)];
                $contextKey = $this->modx->context->get('key');
                if ($contextKey != $contextmap[$matchedKey]) {
                    $this->modx->switchContext($contextmap[$matchedKey]);
                }

                if ($query === $cultureKey) {
                    $this->redirectToTrailingSlash($cultureKey);
                }

                // Remove cultureKey from request
                $_REQUEST[$queryKey] = preg_replace('~^' . preg_quote($cultureKey, '~') . '/(.*)~', '$1', $_REQUEST[$queryKey]);
                // The culture key follows the base_url, that contains the subfolder of an installation
                $baseUrl = $this->modx->context->getOption('base_url') ?: '/';
                $_SERVER['REQUEST_URI'] = preg_replace('~^(' . preg_quote($baseUrl, '~') . ')' . preg_quote($cultureKey, '~') . '/~', '$1', $_SERVER['REQUEST_URI']);

                $this->langrouter->logRequest('Culture key found in URI');
                $this->modx->cultureKey = $matchedKey;
            } else {
                $contextKey = $this->langrouter->contextKeyDetect($contextmap);
                if ($this->modx->getContext($contextKey)) {
                    // switchContext returns false, if the context is already active
                    $switched = $this->modx->context->get('key') === $contextKey || $this->modx->switchContext($contextKey);
                } else {
                    if ($contextKey) {
                        $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'The system setting langrouter.contextDefault/babel.contextDefault is invalid!', '', 'LangRouter');
                    } else {
                        $this->modx->log(xPDO::LOG_LEVEL_ERROR, 'The system setting langrouter.contextDefault/babel.contextDefault is empty!', '', 'LangRouter');
                    }
                    $switched = false;
                }
                $this->langrouter->logRequest('Culture key not found in URI');

                if ($switched) {
                    if (!empty($this->modx->context)) {
                        $get = $_GET;
                        unset($get[$queryKey]);
                        $path = $this->encodePath($query);
                        $path = (empty($get)) ? $path : $path . '?' . http_build_query($get);
                        $siteUrl = $this->modx->context->getOption('site_url') . $path;

                        $currentUrl = $this->getUrlScheme() . $this->modx->getOption('HTTP_HOST', $_SERVER, '') . $this->modx->getOption('REQUEST_URI', $_SERVER, '');

                        if (urldecode($siteUrl) != urldecode($currentUrl)) {
                            // Redirect to valid context
                            $this->langrouter->logMessage('Redirect to ' . $siteUrl);
                            if ($this->langrouter->detectsBrowserLanguage()) {
                                // The target depends on the browser language
                                header('Vary: Accept-Language', false);
                            }
                            // A 307 keeps the method and the body of i.e. a POST request
                            $responseCode = $this->isGetRequest() ? $this->langrouter->getOption('response_code') : 'HTTP/1.1 307 Temporary Redirect';
                            $this->modx->sendRedirect($siteUrl, ['responseCode' => $responseCode]);
                        }
                    } else {
                        $this->langrouter->logMessage('The switched MODX context was not valid');
                    }
                } else {
                    $this->langrouter->logMessage('Context switch to "' . $contextKey . '" was not valid.');
                }
            }

            // Set locale since $this->modx->_initCulture is called before OnHandleRequest
            if ($this->modx->context && $this->modx->getOption('setlocale', null, true)) {
                $locale = setlocale(LC_ALL, '0');
                setlocale(LC_ALL, $this->modx->context->getOption('locale', null, $locale));
            }
        }
    }

    /**
     * Check if the current request is a GET or HEAD request
     *
     * @return bool
     */
    private function isGetRequest()
    {
        return in_array($this->modx->getOption('REQUEST_METHOD', $_SERVER, 'GET'), array('GET', 'HEAD'));
    }

    /**
     * Redirect a GET or HEAD request of /cultureKey to /cultureKey/
     *
     * @param string $cultureKey
     */
    private function redirectToTrailingSlash($cultureKey)
    {
        $parts = explode('?', $this->modx->getOption('REQUEST_URI', $_SERVER, ''), 2);
        // Only if the path ends with the culture key, i.e. not for index.php?q=de
        if (!$this->isGetRequest() ||
            !preg_match('~/' . preg_quote($cultureKey, '~') . '$~', $parts[0])
        ) {
            return;
        }

        // Only one leading slash, a redirect to //host would leave the site
        $url = '/' . ltrim($parts[0], '/\\') . '/' . (isset($parts[1]) ? '?' . $parts[1] : '');
        $this->langrouter->logMessage('Redirect to ' . $url);
        $this->modx->sendRedirect($url, array('responseCode' => 'HTTP/1.1 301 Moved Permanently'));
    }

    /**
     * Encode the characters of a decoded request path, that are not allowed in
     * a URL path
     *
     * @param string $path
     * @return string
     */
    private function encodePath($path)
    {
        return preg_replace_callback('~[^a-z0-9\-._\~!$&\'()*+,;=:@/]+~i', function ($matches) {
            return rawurlencode($matches[0]);
        }, $path);
    }

    /**
     * Get the URL scheme of the current request
     *
     * @return string
     */
    private function getUrlScheme()
    {
        if (defined('MODX_URL_SCHEME')) {
            return MODX_URL_SCHEME;
        }
        $https = $this->modx->getOption('HTTPS', $_SERVER, '');
        return (!empty($https) && strtolower($https) !== 'off') ? 'https://' : 'http://';
    }
}
