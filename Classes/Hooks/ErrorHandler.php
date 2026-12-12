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

use TYPO3\CMS\Core\Error\ErrorHandler as CoreErrorHandler;

/**
 * Custom error handler that logs PHP errors to the debug output
 */
class ErrorHandler extends CoreErrorHandler
{
    public function handleError(int $errorLevel, string $errorMessage, string $errorFile, int $errorLine): bool
    {
        debug($errorLevel, 'handleError $errorLevel'); // keep this
        debug($errorMessage, 'handleError $errorMessage'); // keep this
        debug($errorFile, 'handleError $errorFile'); // keep this
        debug($errorLine, 'handleError $errorLine'); // keep this

        return parent::handleError($errorLevel, $errorMessage, $errorFile, $errorLine);
    }
}
