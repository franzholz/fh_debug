<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace JambageCom\FhDebug\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Package\Event\AfterPackageActivationEvent;
use TYPO3\CMS\Core\Package\Event\AfterPackageDeactivationEvent;

use JambageCom\FhDebug\Utility\DebugFunctions;

#[AsEventListener(identifier: 'fh-debug/package-activation')]
#[AsEventListener(identifier: 'fh-debug/package-deactivation')]
final class PackageManagementEventListener
{
    public function __invoke(AfterPackageActivationEvent|AfterPackageDeactivationEvent $event): void
    {
        if ($event->getPackageKey() === 'fh_debug') {
            DebugFunctions::truncateFile();
        }
    }
}
