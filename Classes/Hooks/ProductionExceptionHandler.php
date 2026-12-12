<?php

declare(strict_types=1);

namespace JambageCom\FhDebug\Hooks;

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

use TYPO3\CMS\Core\Crypto\Random;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\AbstractContentObject;
use TYPO3\CMS\Frontend\ContentObject\Exception\ProductionExceptionHandler as CoreFrontendProductionExceptionHandler;

use JambageCom\FhDebug\Utility\DebugFunctions;

/**
 * Exception handler class for content object rendering
 */
class ProductionExceptionHandler extends CoreFrontendProductionExceptionHandler
{
    public const TYPO3_DIR = 'typo3';

    /**
     * Handles exceptions thrown during rendering of content objects
     * The handler can decide whether to re-throw the exception or
     * return a nice error message for production context.
     *
     * @throws \Exception
     */
    public function handle(
        \Exception $exception,
        ?AbstractContentObject $contentObject = null,
        array $contentObjectConfiguration = []
    ): string {
        if (!empty($this->configuration['ignoreCodes.']) && is_array($this->configuration['ignoreCodes.'])) {
            if (
                in_array(
                    $exception->getCode(),
                    array_map('intval', $this->configuration['ignoreCodes.']),
                    true
                )
            ) {
                debug($exception->getCode(), 'fh_debug handle: Ignore exception with this code.'); // keep this
                throw $exception;
            }
        }

        debug($exception, 'fh_debug handle $exception'); // keep this
        $errorMessage = (string)($this->configuration['errorMessage'] ?? 'Oops, an error occurred! Code: %s');
        $requestTime = (int)($_SERVER['REQUEST_TIME'] ?? time());
        $code = date('YmdHis', $requestTime);

        $randomHex = GeneralUtility::makeInstance(Random::class)->generateRandomHexString(8);
        $code .= $randomHex;

        $result = sprintf($errorMessage, $code);

        $typo3String = DIRECTORY_SEPARATOR . self::TYPO3_DIR;
        $exceptionFile = $exception->getFile();
        $typo3Position = strrpos($exceptionFile, $typo3String);
        $shortExceptionFile = $typo3Position !== false ? substr($exceptionFile, $typo3Position) : $exceptionFile;

        $result .= "\r\n" . $exception->getMessage() . "\r\n"
            . ' exception code:' . $exception->getCode()
            . ' file:' . $shortExceptionFile
            . ' line:' . $exception->getLine() . "\r\n";

        $trail = $exception->getTrace();
        $result .= 'fh_debug trace:' . "\r\n";
        $maxCount = (int)($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['fh_debug']['TRACEDEPTH_EXCEPTION'] ?? 5);

        $traceArray = DebugFunctions::getTraceArray(
            $trail,
            $maxCount,
            0
        );
        debug($traceArray, 'fh_debug exception handler exception trace'); // keep this

        $count = 0;
        foreach ($trail as $trace) {
            $traceFile = (string)($trace['file'] ?? '');
            $tracePosition = $traceFile !== '' ? strrpos($traceFile, $typo3String) : false;
            $shortTraceFile = $tracePosition !== false ? substr($traceFile, $tracePosition) : $traceFile;

            $result .= 'file: ' . $shortTraceFile
                . '" line:' . (string)($trace['line'] ?? 0)
                . ' function:' . (string)($trace['function'] ?? '');
            $result .= "\r\n";
            $count++;
            if ($count > $maxCount) {
                break;
            }
        }

        $this->logException($exception, $errorMessage, $code);
        debug($result, 'fh_debug exception handler'); // keep this

        return $result;
    }
}
