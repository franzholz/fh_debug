<?php

declare(strict_types=1);

namespace JambageCom\FhDebug\Log\Writer;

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

use TYPO3\CMS\Core\Log\LogRecord;
use TYPO3\CMS\Core\Log\Writer\AbstractWriter;

/**
 * Log writer that writes the log records into the debug file.
 */
class LogWriter extends AbstractWriter
{
    public function writeLog(LogRecord $record): void
    {
        $data = $record->getData();
        unset($data['trace']);
        $record->setData($data);

        debug($record, 'debug Log'); // keep this
    }
}
