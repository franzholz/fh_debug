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

use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Components for the Debug
 */
class BaseDebugApi
{
    protected string $ignore = '';

    public function __construct(array $extConf)
    {
        $this->setIgnore((string)($extConf['IGNORE'] ?? ''));
    }

    public function setIgnore(string $value): void
    {
        $this->ignore = trim($value);
    }

    public function getIgnore(): string
    {
        return $this->ignore;
    }

    public function object2array(object $instance): array
    {
        $clone = (array)$instance;
        $result = [];

        foreach ($clone as $key => $value) {
            $aux = explode("\0", (string)$key);
            $newkey = $aux[count($aux) - 1];
            $result[$newkey] = $value;
        }

        return $result;
    }

    public function printTypeVariable(
        string $header,
        string $variable,
        bool $html
    ): string {
        $result = '';
        if ($html) {
            $result .= '<table>';
            $result .= '<tr><th>' . $header . '</th></tr>';
            $result .= '<tr><td>' . $variable . '</td></tr>';
            $result .= '</table>';
        }
        return $result;
    }

    public function printObjectVariable(
        string $header,
        object $variable,
        int $depth,
        int $recursiveDepth,
        bool $html
    ): string {
        $variableArray = $this->object2array($variable);
        $header .= $variable::class;

        return $this->printArrayVariable($header, $variableArray, $depth, $recursiveDepth, $html);
    }

    public function printArrayVariable(
        string $header,
        array $variable,
        int $depth,
        int $recursiveDepth,
        bool $html
    ): string {
        if ($depth >= $recursiveDepth) {
            return '->...';
        }

        $debugArray = [];
        if ($html) {
            if ($header !== '') {
                $debugArray[] = '<tr><th>' . $header . '</th><th></th></tr>';
            }

            foreach ($variable as $k => $v1) {
                $keyString = (string)$k;
                if (
                    $keyString !== '' &&
                    GeneralUtility::inList($this->getIgnore(), $keyString)
                ) {
                    continue;
                }

                $value = '<tr><td>';
                if ($keyString !== '') {
                    $value .= nl2br(htmlspecialchars($keyString));
                }
                $value .= '</td>';

                if (is_array($v1)) {
                    $value .= '<td class="ela">' .
                        $this->printArrayVariable('Array', $v1, $depth + 1, $recursiveDepth, true) .
                        '</td>';
                } elseif (is_object($v1)) {
                    $value .= '<td class="elo">' .
                        $this->printObjectVariable('', $v1, $depth + 1, $recursiveDepth, true) .
                        '</td>';
                } elseif (is_bool($v1)) {
                    $value .= '<td class="el">' .
                        $this->printTypeVariable('Boolean', ($v1 ? 'true' : 'false'), true) .
                        '</td>';
                } elseif (is_int($v1) || is_float($v1)) {
                    $value .= '<td class="el">' .
                        $this->printTypeVariable(ucfirst(gettype($v1)), (string)$v1, true) .
                        '</td>';
                } elseif (is_resource($v1)) {
                    $value .= '<td class="el">Resource of type ' . get_resource_type($v1) . ':' . (int)$v1 . '</td>';
                } elseif ($v1 !== null && !is_scalar($v1)) {
                    $value .= '<td class="el">' . htmlspecialchars(get_debug_type($v1)) . '</td>';
                } else {
                    $value .= '<td class="el">';
                    $stringVal = (string)$v1;
                    if ($stringVal !== '') {
                        $value .= nl2br(htmlspecialchars($stringVal));
                    }
                    $value .= '</td>';
                }

                $value .= '</tr>' . chr(13);
                $debugArray[] = $value;
            }
        } else {
            if ($header !== '') {
                $debugArray[] = '"' . $header . '"';
            }
            foreach ($variable as $k => $v1) {
                $keyString = (string)$k;
                if (
                    $keyString !== '' &&
                    GeneralUtility::inList($this->getIgnore(), $keyString)
                ) {
                    continue;
                }

                $value = $keyString . '|';
                if (is_array($v1)) {
                    $value .= $this->printArrayVariable('Array', $v1, $depth + 1, $recursiveDepth, $html);
                } elseif (is_object($v1)) {
                    $value .= $this->printObjectVariable('', $v1, $depth + 1, $recursiveDepth, $html);
                } elseif (is_bool($v1)) {
                    $value .= $v1 ? 'true' : 'false';
                } else {
                    $value .= (string)$v1;
                }
                $value .= '|' . PHP_EOL;
                $debugArray[] = $value;
            }
        }

        $result = implode('', $debugArray);

        if ($html) {
            $result = '<table>' . $result . '</table>' . chr(13);
        }

        return $result;
    }
}
