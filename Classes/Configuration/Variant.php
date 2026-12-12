<?php

declare(strict_types=1);

namespace JambageCom\FhDebug\Configuration;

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

class Variant
{
    private static array $default = [];
    private array $config = [];
    protected string $debugFileMode = 'wb';

    public function __construct(array $params = [])
    {
        if (
            isset($params['default']) &&
            (int)$params['default'] === 1
        ) {
            static::$default = $params;
            $this->config = $params;
        } else {
            $this->config = array_merge(static::$default, $params);
        }

        if (isset($this->config['DEBUGFILEMODE'])) {
            $this->setDebugFileMode((string)$this->config['DEBUGFILEMODE']);
        }
    }

    public function setDebugFileMode(string $value): void
    {
        $this->debugFileMode = trim($value);
    }

    public function getDebugFileMode(): string
    {
        return $this->debugFileMode;
    }
}
