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

use TYPO3\CMS\Core\Controller\ErrorPageController;
use TYPO3\CMS\Core\Error\ProductionExceptionHandler;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;

use JambageCom\FhDebug\Utility\DebugFunctions;

/**
 * Exception handler class for web exceptions
 */
class CoreProductionExceptionHandler extends ProductionExceptionHandler
{
    /**
     * Echoes an exception for the web.
     *
     * @param \Throwable $exception The throwable object.
     */
    public function echoExceptionWeb(\Throwable $exception): void
    {
        $maxCount = (int)($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['fh_debug']['TRACEDEPTH_EXCEPTION'] ?? 5);
        $trail = $exception->getTrace();

        $traceArray = DebugFunctions::getTraceArray(
            $trail,
            $maxCount,
            0
        );
        $this->sendStatusHeaders($exception);
        $this->writeLogEntries($exception, self::CONTEXT_WEB);
        $content = GeneralUtility::makeInstance(ErrorPageController::class)->errorAction(
            $this->getTitle($exception),
            $this->getMessage($exception),
            ContextualFeedbackSeverity::ERROR,
            $this->discloseExceptionInformation($exception) ? $exception->getCode() : 0
        );

        debug($traceArray, 'fh_debug exception handler exception trace'); // keep this
        debug($exception->getFile(), 'fh_debug exception handler exception File'); // keep this
        debug($exception->getLine(), 'fh_debug exception handler exception Line'); // keep this
        debug($content, 'CoreProductionExceptionHandler::echoExceptionWeb $content'); // keep this

        echo $content;
    }

    /**
     * Returns the message for the error message
     *
     * @param \Throwable $exception The throwable object.
     */
    protected function getMessage(\Throwable $exception): string
    {
        $result = $this->defaultMessage;
        if ($this->discloseExceptionInformation($exception)) {
            $errorContent = '* file: ' . $exception->getFile() . ' line: ' . $exception->getLine() . ' * : ';
            $result = $errorContent . $exception->getMessage();
        }
        return $result;
    }
}
