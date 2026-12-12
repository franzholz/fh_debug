<?php

declare(strict_types=1);

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Utility\DebugUtility;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use JambageCom\FhDebug\Api\BootstrapApi;
use JambageCom\FhDebug\Utility\DebugFunctions;

/* Replace the file typo3/sysext/core/Classes/Core/GlobalDebugFunctions.php by this file!
 * Otherwise this debug extension will not work, because it is the only way to define a
 * global function with a short name.
 *
 * Short-hand debug function
 * If you wish to use the debug()-function, and it does not output something,
 * please edit the dev IP mask in TYPO3_CONF_VARS
 */

function debug(mixed $variable = '', ?string $title = null, ?string $group = null): void
{
    if (!GeneralUtility::cmpIP(
        (string)GeneralUtility::getIndpEnv('REMOTE_ADDR'),
        (string)($GLOBALS['TYPO3_CONF_VARS']['SYS']['devIPmask'] ?? '')
    )) {
        return;
    }

    $requestEmpty = true;
    $request = getRequest($requestEmpty);

    try {
        $currentTypo3Mode = 'BE';
        if (
            !$requestEmpty &&
            $request instanceof ServerRequestInterface &&
            $request->getAttribute('applicationType') !== null
        ) {
            $currentTypo3Mode = ApplicationType::fromRequest($request)->isFrontend() ? 'FE' : 'BE';
        }

        if (
            isset($GLOBALS['error']) &&
            is_object($GLOBALS['error']) &&
            is_callable([$GLOBALS['error'], 'debug']) &&
            is_callable([$GLOBALS['error'], 'getTypo3Mode']) &&
            !$requestEmpty &&
            $currentTypo3Mode === $GLOBALS['error']->getTypo3Mode()
        ) {
            $GLOBALS['error']->debug($variable, $title, $group);
        } elseif (
            ExtensionManagementUtility::isLoaded('fh_debug') &&
            file_exists(ExtensionManagementUtility::extPath('fh_debug') . 'Classes/Api/BootstrapApi.php')
        ) {
            $api = GeneralUtility::makeInstance(BootstrapApi::class);
            $api->init($request, $requestEmpty);

            if (isset($GLOBALS['error']) && is_object($GLOBALS['error']) && is_callable([$GLOBALS['error'], 'debug'])) {
                $GLOBALS['error']->debug($variable, $title, $group);
            }
        } else {
            DebugUtility::debug($variable, $title);
        }
    } catch (\Throwable) {
        // continue if an exception or error has been thrown
    }
}

function debugBegin(mixed ...$parameters): void
{
    if (ExtensionManagementUtility::isLoaded('fh_debug')) {
        DebugFunctions::debugBegin();
    }
}

function debugEnd(mixed ...$parameters): void
{
    if (ExtensionManagementUtility::isLoaded('fh_debug')) {
        DebugFunctions::debugEnd();
    }
}

function getRequest(bool &$empty): ServerRequestInterface
{
    $empty = true;
    if (isset($GLOBALS['TYPO3_REQUEST']) && $GLOBALS['TYPO3_REQUEST'] instanceof ServerRequestInterface) {
        $result = $GLOBALS['TYPO3_REQUEST'];
        $empty = false;
    } else {
        $result = GeneralUtility::makeInstance(ServerRequest::class);
    }
    return $result;
}
