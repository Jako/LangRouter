<?php
/**
 * Setting Lexicon Entries for LangRouter
 *
 * @package langrouter
 * @subpackage lexicon
 */
$_lang['setting_langrouter.debug'] = 'Debug';
$_lang['setting_langrouter.debug_desc'] = 'Debug-Informationen im MODX-Fehlerprotokoll ausgeben.';
$_lang['setting_langrouter.response_code'] = 'Statuscode';
$_lang['setting_langrouter.response_code_desc'] = 'HTTP-Statuscode für die Weiterleitung zum richtigen Kontext, wenn der Culture-Key nicht gesetzt ist.';
$_lang['setting_langrouter.contextKeys'] = 'Kontext-Schlüssel';
$_lang['setting_langrouter.contextKeys_desc'] = 'Kommaseparierte Liste der Kontext-Schlüssel, zu denen LangRouter weiterleiten soll. Ist sie leer, wird die Systemeinstellung babel.contextKeys verwendet.';
$_lang['setting_langrouter.contextDefault'] = 'Standard-Kontext';
$_lang['setting_langrouter.contextDefault_desc'] = 'Standard-Kontext für LangRouter (hat Vorrang vor der Systemeinstellung babel.contextDefault).';
$_lang['setting_langrouter.excludedContexts'] = 'Ausgeschlossene Kontexte';
$_lang['setting_langrouter.excludedContexts_desc'] = 'Kommaseparierte Liste von Kontext-Schlüsseln, für die LangRouter deaktiviert ist. LangRouter verarbeitet keine Anfragen dieser Kontexte und leitet keine Besucher zu ihnen weiter.';
$_lang['setting_langrouter.detectBrowserLanguage'] = 'Browsersprache erkennen';
$_lang['setting_langrouter.detectBrowserLanguage_desc'] = 'Besucher zum Kontext weiterleiten, der zu ihrer Browsersprache passt, wenn die URL keinen Culture-Key enthält. Andernfalls wird der Standard-Kontext verwendet.';
