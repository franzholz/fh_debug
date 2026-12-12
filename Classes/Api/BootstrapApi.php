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

namespace JambageCom\FhDebug\Api;

use Psr\Http\Message\ServerRequestInterface;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Log\LogLevel;
use TYPO3\CMS\Core\Log\Writer\FileWriter;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;

use JambageCom\FhDebug\Configuration\Variant;
use JambageCom\FhDebug\Hooks\DBALException;
use JambageCom\FhDebug\Hooks\ProductionExceptionHandler;
use JambageCom\FhDebug\Log\Writer\LogWriter;
use JambageCom\FhDebug\Utility\DebugFunctions;

/**
 * Components for the Debug
 */
class BootstrapApi
{
    /**
     * Initialize the global debug object
     */
    public function init(ServerRequestInterface $request, bool $requestEmpty = false): void
    {
        $extensionKey = 'fh_debug';

        $extensionConfiguration = GeneralUtility::makeInstance(
            ExtensionConfiguration::class
        )->get($extensionKey);

        $tmpArray = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey] ?? null;

        if (is_array($extensionConfiguration)) {
            $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey] = $extensionConfiguration;
            if (is_array($tmpArray)) {
                $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey] = array_merge(
                    $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey],
                    $tmpArray
                );
            }
        }

        if (
            !isset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey]) ||
            !is_array($GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey])
        ) {
            return;
        }

        $currentTypo3Mode = 'BE';
        if ($request->getAttribute('applicationType') !== null) {
            $currentTypo3Mode = ApplicationType::fromRequest($request)->isFrontend() ? 'FE' : 'BE';
        }

        if (
            !isset($GLOBALS['error']) ||
            !($GLOBALS['error'] instanceof DebugFunctions) ||
            !$GLOBALS['error']->hasBeenInitialized() ||
            $currentTypo3Mode !== $GLOBALS['error']->getTypo3Mode() ||
            $requestEmpty
        ) {
            $myDebugObject = null;
            $newExtConf = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF'][$extensionKey];

            if (
                !isset($GLOBALS['error']) ||
                !($GLOBALS['error'] instanceof DebugFunctions)
            ) {
                $config = $newExtConf;
                $config['default'] = 1;
                GeneralUtility::makeInstance(
                    Variant::class,
                    $config
                );

                $myDebugObject = GeneralUtility::makeInstance(
                    DebugFunctions::class,
                    $request,
                    $newExtConf,
                    $currentTypo3Mode
                );
            }

            $ipIsAllowed = false;
            $ipAddress = DebugFunctions::initIpAddress($ipIsAllowed);
            $modeIsAllowed = DebugFunctions::verifyTypo3Mode($currentTypo3Mode);

            if (
                $modeIsAllowed &&
                (
                    $ipIsAllowed ||
                    GeneralUtility::cmpIP($ipAddress, '127.0.0.1') ||
                    ($currentTypo3Mode === 'FE' && !empty($newExtConf['FEUSERNAMES']))
                )
            ) {
                $GLOBALS['TYPO3_CONF_VARS']['LOG']['JambageCom']['FhDebug']['writerConfiguration'] = [
                    LogLevel::DEBUG => [
                        FileWriter::class => [
                            'logFileInfix' => 'debug',
                        ],
                    ],
                ];

                if (
                    isset($GLOBALS['error']) &&
                    $GLOBALS['error'] instanceof DebugFunctions
                ) {
                    $GLOBALS['error']->init($ipAddress);
                } else {
                    DebugFunctions::init($ipAddress);
                }

                if (!empty($newExtConf['OOPS_AN_ERROR_OCCURRED'])) {
                    $GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][ProductionExceptionHandler::class] = [
                        'className' => ProductionExceptionHandler::class,
                    ];
                }

                if (!empty($newExtConf['DBAL'])) {
                    $GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][\Doctrine\DBAL\Exception::class] = [
                        'className' => DBALException::class,
                    ];
                }
            }

            if (
                $myDebugObject instanceof DebugFunctions &&
                (
                    !isset($GLOBALS['error']) ||
                    !($GLOBALS['error'] instanceof DebugFunctions)
                )
            ) {
                $GLOBALS['error'] = $myDebugObject;
            }

            $logLevel = -1;
            if (isset($newExtConf['LOGLEVEL']) && MathUtility::canBeInterpretedAsInteger($newExtConf['LOGLEVEL'])) {
                $logLevel = (int)$newExtConf['LOGLEVEL'];
            }

            if (
                $logLevel >= LogLevel::EMERGENCY &&
                $logLevel <= LogLevel::DEBUG
            ) {
                if (!isset($GLOBALS['TYPO3_CONF_VARS']['LOG']['writerConfiguration'][$logLevel])) {
                    $GLOBALS['TYPO3_CONF_VARS']['LOG']['writerConfiguration'][$logLevel] = [];
                }

                $GLOBALS['TYPO3_CONF_VARS']['LOG']['writerConfiguration'][$logLevel][LogWriter::class] = [];
            }
        }
    }
}
