<?php
/**
 * Setting Lexicon Entries for LangRouter
 *
 * @package langrouter
 * @subpackage lexicon
 */
$_lang['setting_langrouter.debug'] = 'Debug';
$_lang['setting_langrouter.debug_desc'] = 'Log debug information in MODX error log.';
$_lang['setting_langrouter.response_code'] = 'Response Code';
$_lang['setting_langrouter.response_code_desc'] = 'Response code for the redirect to the right context, if the culture key is not set.';
$_lang['setting_langrouter.contextKeys'] = 'Context Keys';
$_lang['setting_langrouter.contextKeys_desc'] = 'Comma-separated list of context keys LangRouter should route to. If empty, the system setting babel.contextKeys is used.';
$_lang['setting_langrouter.contextDefault'] = 'Default Context';
$_lang['setting_langrouter.contextDefault_desc'] = 'Default Context for LangRouter (supersedes babel.contextDefault system setting).';
$_lang['setting_langrouter.excludedContexts'] = 'Excluded Contexts';
$_lang['setting_langrouter.excludedContexts_desc'] = 'Comma-separated list of context keys on which LangRouter is disabled. LangRouter doesn’t route requests of these contexts and doesn’t redirect visitors to them.';
$_lang['setting_langrouter.detectBrowserLanguage'] = 'Detect Browser Language';
$_lang['setting_langrouter.detectBrowserLanguage_desc'] = 'Redirect visitors to the context matching their browser language, if the URL contains no culture key. Otherwise the default context is used.';
