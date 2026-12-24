<?php
/**
 * Resolve Setup options
 *
 * @package langrouter
 * @subpackage build
 *
 * @var array $options
 * @var xPDOTransport $transport
 */

/** @var modX $modx */
$modx = $transport->xpdo;

$success = true;

switch ($options[xPDOTransport::PACKAGE_ACTION]) {
    case xPDOTransport::ACTION_INSTALL:
    case xPDOTransport::ACTION_UPGRADE:
        /** @var modSystemSetting $setting */
        $setting = $modx->getObject('modSystemSetting', 'babel.contextDefault');
        if (!$setting) {
            $setting = $modx->newObject('modSystemSetting');
            $setting->set('key', 'babel.contextDefault');
        }
        $setting->set('area', 'system');

        // The value is only missing, if the package is installed without the setup options form
        if (isset($options['contextDefault'])) {
            $contextDefault = trim($options['contextDefault']);
            if ($contextDefault !== '') {
                $modx->log(xPDO::LOG_LEVEL_INFO, 'Set system setting "babel.contextDefault" to "' . $contextDefault . '"');

                $babelNamespace = $modx->getObject('modNamespace', 'babel');
                if (!$babelNamespace) {
                    $modx->log(xPDO::LOG_LEVEL_ERROR, 'Babel has to be installed before LangRouter to create the settings right. Please install Babel and reinstall LangRouter after.');
                } else {
                    $setting->addOne($babelNamespace);
                }
            }
            $setting->set('value', $contextDefault);
        }
        $setting->save();

        $success = true;
        break;
    case xPDOTransport::ACTION_UNINSTALL:
        $success = true;
        break;
}
return $success;
