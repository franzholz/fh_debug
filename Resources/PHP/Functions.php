<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

use Psr\Http\Message\ServerRequestInterface;

use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Utility\DebugUtility;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

use JambageCom\FhDebug\Api\BootstrapApi;
use JambageCom\FhDebug\Utility\DebugFunctions;

function fhdebug(mixed $variable = '', ?string $title = null, ?string $group = null): void
{
    if (!GeneralUtility::cmpIP(
        (string)GeneralUtility::getIndpEnv('REMOTE_ADDR'),
        (string)($GLOBALS['TYPO3_CONF_VARS']['SYS']['devIPmask'] ?? '')
    )) {
        return;
    }

    try {
        if (
            isset($GLOBALS['error']) &&
            is_object($GLOBALS['error']) &&
            is_callable([$GLOBALS['error'], 'debug'])
        ) {
            $GLOBALS['error']->debug($variable, $title, $group);
        } elseif (
            ExtensionManagementUtility::isLoaded('fh_debug') &&
            class_exists(BootstrapApi::class)
        ) {
            $requestEmpty = true;
            if (isset($GLOBALS['TYPO3_REQUEST']) && $GLOBALS['TYPO3_REQUEST'] instanceof ServerRequestInterface) {
                $request = $GLOBALS['TYPO3_REQUEST'];
                $requestEmpty = false;
            } else {
                $request = GeneralUtility::makeInstance(ServerRequest::class);
            }

            $api = GeneralUtility::makeInstance(BootstrapApi::class);
            $api->init($request, $requestEmpty);

            if (isset($GLOBALS['error']) && is_object($GLOBALS['error']) && is_callable([$GLOBALS['error'], 'debug'])) {
                $GLOBALS['error']->debug($variable, $title, $group);
            }
        } else {
            DebugUtility::debug($variable, $title);
        }
    } catch (\Throwable) {
        // continue if an exception has been thrown
    }
}

function fhdebugBegin(mixed ...$parameters): void
{
    if (ExtensionManagementUtility::isLoaded('fh_debug')) {
        DebugFunctions::debugBegin();
    }
}

function fhdebugEnd(mixed ...$parameters): void
{
    if (ExtensionManagementUtility::isLoaded('fh_debug')) {
        DebugFunctions::debugEnd();
    }
}
