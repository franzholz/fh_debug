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

/**
 * Components for the Debug
 */
class DebugApi extends BaseDebugApi
{
    public function getClass(object $variable): string
    {
        return $variable::class;
    }

    public function getTypeView(mixed $variable): string
    {
        $type = gettype($variable);

        return match ($type) {
            'array' => ' (' . $type . ' of ' . count($variable) . ' items )',
            'object' => ' (' . $type . ' of class ' . $variable::class . ')',
            default => ' (' . $type . ')',
        };
    }

    public function printObjectVariable(
        string $header,
        object $variable,
        int $depth,
        int $recursiveDepth,
        bool $html
    ): string {
        // TODO: show private member variables
        $variableArray = $this->object2array($variable);
        $classname = $variable::class;
        $header .= $classname;

        return $this->printArrayVariable($header, $variableArray, $depth, $recursiveDepth, $html);
    }

    public function printVariable(
        string $header,
        mixed $variable,
        int $recursiveDepth,
        bool $html
    ): string {
        $result = '';

        if (is_array($variable)) {
            if ($header === '') {
                $header = 'Array';
            }
            $result = $this->printArrayVariable(
                $header,
                $variable,
                0,
                $recursiveDepth,
                $html
            );
        } elseif (is_object($variable)) {
            if ($header === '') {
                $header = 'Object ';
            }
            $result = $this->printObjectVariable(
                $header,
                $variable,
                0,
                $recursiveDepth,
                $html
            );
        } elseif ($html) {
            if (is_bool($variable)) {
                $result = '<td class="el">' .
                    $this->printTypeVariable(
                        'Boolean',
                        ($variable ? 'true' : 'false'),
                        true
                    ) .
                    '</td>';
            } elseif (is_int($variable) || is_float($variable)) {
                $result = '<td class="el">' .
                    $this->printTypeVariable(
                        ($header === '' ? ucfirst(gettype($variable)) : ''),
                        (string)$variable,
                        true
                    ) .
                    '</td>';
            } elseif (gettype($variable) === 'object') {
                // uninitialized object: is_object($variable) === false
                $result = '<p>unloaded object of class "' . $variable::class . '"</p>';
            } elseif (is_resource($variable)) {
                $result = '<p>*RESOURCE*</p>';
            } else {
                $stringValue = (string)$variable;
                $result = '<p>' . ($stringValue !== '' ? nl2br(htmlspecialchars($stringValue)) : '') . '</p>';
            }
        } elseif (is_bool($variable)) {
            $result = $variable ? 'true' : 'false';
        } elseif ($variable === null) {
            $result = 'NULL';
        } else {
            $result = (string)$variable;
        }

        return $result;
    }

    public function getAttributes(\Reflector $reflection): array
    {
        $attributes = $reflection->getAttributes();
        $result = [];
        foreach ($attributes as $attribute) {
            $result[$attribute->getName()] = $attribute->getArguments();
        }
        return $result;
    }

    public function var_dump_ret(mixed $mixed = null): string
    {
        ob_start();
        var_dump($mixed);
        $content = ob_get_contents();
        ob_end_clean();
        return $content !== false ? $content : '';
    }
}
