<?php
/**
 * LangRouter
 *
 * Copyright 2012-2014 by Grzegorz Adamiak <https://github.com/gadamiak>
 * Copyright 2015-2026 by Thomas Jakobi <office@treehillstudio.com>
 *
 * @package langrouter
 * @subpackage classfile
 */

namespace TreehillStudio\LangRouter;

use modX;
use xPDO;

/**
 * Class LangRouter
 */
class LangRouter
{
    /**
     * A reference to the modX instance
     * @var modX $modx
     */
    public $modx;

    /**
     * The namespace
     * @var string $namespace
     */
    public $namespace = 'langrouter';

    /**
     * The package name
     * @var string $packageName
     */
    public $packageName = 'LangRouter';

    /**
     * The version
     * @var string $version
     */
    public $version = '1.6.0';

    /**
     * The class options
     * @var array $options
     */
    public $options = [];

    /**
     * LangRouter constructor
     *
     * @param modX $modx A reference to the modX instance.
     * @param array $options An array of options. Optional.
     */
    public function __construct(modX &$modx, $options = [])
    {
        $this->modx =& $modx;

        $corePath = $this->getOption('core_path', $options, $this->modx->getOption('core_path', null, MODX_CORE_PATH) . 'components/' . $this->namespace . '/');
        $assetsPath = $this->getOption('assets_path', $options, $this->modx->getOption('assets_path', null, MODX_ASSETS_PATH) . 'components/' . $this->namespace . '/');
        $assetsUrl = $this->getOption('assets_url', $options, $this->modx->getOption('assets_url', null, MODX_ASSETS_URL) . 'components/' . $this->namespace . '/');

        // Load some default paths for easier management
        $this->options = array_merge([
            'namespace' => $this->namespace,
            'version' => $this->version,
            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'vendorPath' => $corePath . 'vendor/',
            'chunksPath' => $corePath . 'elements/chunks/',
            'pagesPath' => $corePath . 'elements/pages/',
            'snippetsPath' => $corePath . 'elements/snippets/',
            'pluginsPath' => $corePath . 'elements/plugins/',
            'controllersPath' => $corePath . 'controllers/',
            'processorsPath' => $corePath . 'processors/',
            'templatesPath' => $corePath . 'templates/',
            'assetsPath' => $assetsPath,
            'assetsUrl' => $assetsUrl,
            'jsUrl' => $assetsUrl . 'js/',
            'cssUrl' => $assetsUrl . 'css/',
            'imagesUrl' => $assetsUrl . 'images/',
            'connectorUrl' => $assetsUrl . 'connector.php'
        ], $options);

        // Add default options
        $this->options = array_merge($this->options, [
            'debug' => (bool)$this->modx->getOption($this->namespace . '.debug', null, '0') == 1,
            'cacheKey' => $this->namespace . '.contextmap',
            'cacheOptions' => [
                xPDO::OPT_CACHE_KEY => $this->namespace,
                xPDO::OPT_CACHE_HANDLER => $this->modx->getOption('cache_resource_handler', null, $this->modx->getOption(xPDO::OPT_CACHE_HANDLER, null, 'xPDOFileCache')),
            ],
            'response_code' => $this->getOption('response_code', $options, 'HTTP/1.1 302 Found'),
        ]);

        $lexicon = $this->modx->getService('lexicon', 'modLexicon');
        $lexicon->load($this->namespace . ':default');
    }

    /**
     * Get a local configuration option or a namespaced system setting by key.
     *
     * @param string $key The option key to search for.
     * @param array $options An array of options that override local options.
     * @param mixed $default The default value returned if the option is not found locally or as a
     * namespaced system setting; by default this value is null.
     * @return mixed The option value or the default value specified.
     */
    public function getOption($key, $options = [], $default = null)
    {
        $option = $default;
        if (!empty($key) && is_string($key)) {
            if ($options != null && array_key_exists($key, $options)) {
                $option = $options[$key];
            } elseif (array_key_exists($key, $this->options)) {
                $option = $this->options[$key];
            } elseif (array_key_exists("$this->namespace.$key", $this->modx->config)) {
                $option = $this->modx->getOption("$this->namespace.$key");
            }
        }
        return $option;
    }

    /**
     * Check if LangRouter is disabled on a context
     *
     * @param string $context
     * @return bool
     */
    public function isExcludedContext($context)
    {
        $excludedContexts = explode(',', (string)$this->modx->getOption('langrouter.excludedContexts', null, ''));
        return in_array($context, array_map('trim', $excludedContexts), true);
    }

    /**
     * Get contexts and their cultureKeys
     *
     * @param array $contexts
     * @return array
     */
    public function contextmap($contexts)
    {
        $contextmap = array();
        foreach ($contexts as $context) {
            $context = trim($context);
            if ($context === '' || $this->isExcludedContext($context)) {
                continue;
            }
            $ctx = $this->modx->getContext($context);
            if (isset($ctx->config['cultureKey'])) {
                $contextmap[$ctx->config['cultureKey']] = $context;
            } else {
                $this->modx->log(xpdo::LOG_LEVEL_ERROR, 'No cultureKey exists in the "' . $context . '" context!', '', 'LangRouter');
            }
            if (isset($ctx->config['cultureKeyAliases'])) {
                $cultureKeyAliases = explode(',', $ctx->config['cultureKeyAliases']);
                foreach ($cultureKeyAliases as $cultureKeyAlias) {
                    $cultureKeyAlias = trim($cultureKeyAlias);
                    if ($cultureKeyAlias !== '') {
                        $contextmap[$cultureKeyAlias] = $context;
                    }
                }
            }
        }
        return $contextmap;
    }

    /**
     * Debugs request handling
     *
     * @param string $message
     */
    public function logRequest($message = 'Request')
    {
        if ($this->getOption('debug')) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, $message . ':' .
                "\nREQUEST_URI:   " . htmlspecialchars($this->modx->getOption('REQUEST_URI', $_SERVER, '')) .
                "\nREDIRECT_URI:  " . htmlspecialchars($this->modx->getOption('REDIRECT_URI', $_SERVER, '')) .
                "\nQUERY_STRING:  " . htmlspecialchars($this->modx->getOption('QUERY_STRING', $_SERVER, '')) .
                "\nq:             " . htmlspecialchars($this->modx->getOption($this->modx->getOption('request_param_alias', null, 'q'), $_REQUEST, '')) .
                "\nContext:       " . (($this->modx->context) ? $this->modx->context->get('key') : '- none -') .
                "\nSite start:    " . (($this->modx->context) ? $this->modx->context->getOption('site_start') : $this->modx->getOption('site_start')),
                '', 'LangRouter');
        }
    }

    /**
     * Dump variables
     *
     * @param mixed $var
     * @param string $name
     */
    public function logDump($var, $name = '')
    {
        if ($this->getOption('debug')) {
            $name = ($name) ? $name . ': ' : '';
            ob_start();
            var_dump($var);
            $dump = ob_get_clean();
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, $name . $dump, '', 'LangRouter');
        }
    }

    /**
     * Log message
     *
     * @param string $message
     */
    public function logMessage($message = '')
    {
        if ($this->getOption('debug')) {
            $this->modx->log(xPDO::LOG_LEVEL_ERROR, $message, '', 'LangRouter');
        }
    }

    /**
     * Detects client language preferences and returns associative array sorted
     * by importance (q factor). Languages with the same q factor keep the order
     * of the Accept-Language header, languages with q=0 are not acceptable.
     *
     * @return array
     */
    public function clientLangDetect()
    {
        $items = array();

        if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            foreach (explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']) as $index => $part) {
                $params = explode(';', $part);
                $lang = trim(array_shift($params));
                if (!preg_match('/^[a-z]{1,8}([-_][a-z0-9]{1,8})*$/i', $lang)) {
                    continue;
                }
                $q = 1.0;
                foreach ($params as $param) {
                    if (preg_match('/^\s*q\s*=\s*([01](\.\d*)?)\s*$/i', $param, $matches)) {
                        $q = (float)$matches[1];
                    }
                }
                if ($q > 0) {
                    $items[] = array($lang, $q, $index);
                }
            }
            usort($items, function ($a, $b) {
                if ($a[1] != $b[1]) {
                    return ($a[1] > $b[1]) ? -1 : 1;
                }
                return $a[2] - $b[2];
            });
        }

        $langs = array();
        foreach ($items as $item) {
            if (!isset($langs[$item[0]])) {
                $langs[$item[0]] = $item[1];
            }
        }
        return $langs;
    }

    /**
     * Find the culture key that matches a client language best: the same tag,
     * then a shortened tag, then any culture key with the same primary language
     *
     * @param string $lang
     * @param array $contextmap
     * @return string|null
     */
    protected function matchCultureKey($lang, $contextmap)
    {
        $cultureKeys = array();
        foreach (array_keys($contextmap) as $cultureKey) {
            $normalized = strtolower(str_replace('_', '-', $cultureKey));
            if (!isset($cultureKeys[$normalized])) {
                $cultureKeys[$normalized] = $cultureKey;
            }
        }

        $subtags = explode('-', strtolower(str_replace('_', '-', $lang)));
        $primary = $subtags[0];
        while (count($subtags)) {
            $tag = implode('-', $subtags);
            if (isset($cultureKeys[$tag])) {
                return $cultureKeys[$tag];
            }
            array_pop($subtags);
        }
        foreach ($cultureKeys as $normalized => $cultureKey) {
            if (strpos($normalized, $primary . '-') === 0) {
                return $cultureKey;
            }
        }
        return null;
    }

    /**
     * Check if the context is detected by the browser language, if the URL
     * contains no culture key
     *
     * @return bool
     */
    public function detectsBrowserLanguage()
    {
        return (bool)$this->modx->getOption('langrouter.detectBrowserLanguage', null, true);
    }

    /**
     * Detect a context key
     *
     * @param array $contextmap
     * @return string
     */
    public function contextKeyDetect($contextmap)
    {
        $cultureKey = null;
        $langs = $this->detectsBrowserLanguage() ? array_keys($this->clientLangDetect()) : array();
        foreach ($langs as $lang) {
            $cultureKey = $this->matchCultureKey($lang, $contextmap);
            if ($cultureKey !== null) {
                break;
            }
        }

        if ($cultureKey !== null) {
            $contextKey = $contextmap[$cultureKey];
            $this->logDump($cultureKey, 'Detected culture key');
            $this->logDump($contextKey, 'Detected context key');
        } else {
            // Use default context key
            $contextKey = trim( $this->modx->getOption('langrouter.contextDefault', null, $this->modx->getOption('babel.contextDefault', null, 'web', true), true));
            $this->logDump($contextKey, 'Default context key');
        }
        return $contextKey;
    }
}
