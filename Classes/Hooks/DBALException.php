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

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Exception as DoctrineException;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use JambageCom\FhDebug\Utility\DebugFunctions;

/**
 * Exception handler class for DBAL exceptions
 */
class DBALException extends \Exception implements DoctrineException
{
    public static function debug(
        \Throwable $exception,
        ?string $title = null
    ): void {
        $maxCount = (int)($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['fh_debug']['TRACEDEPTH_EXCEPTION'] ?? 5);
        $trail = $exception->getTrace();

        $traceArray = DebugFunctions::getTraceArray(
            $trail,
            $maxCount,
            0
        );

        debug($title, 'DBALException::debug $title'); // keep this
        debug($traceArray, 'fh_debug DBAL exception handler exception trace'); // keep this
        debug($exception->getFile(), 'fh_debug exception handler exception File'); // keep this
        debug($exception->getLine(), 'fh_debug exception handler exception Line'); // keep this
    }

    public static function notSupported(string $method): self
    {
        $title = sprintf("Operation '%s' is not supported by platform.", $method);
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function invalidPlatformSpecified(): self
    {
        $title = "Invalid 'platform' option specified, need to give an instance of " . AbstractPlatform::class . '.';
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function invalidPlatformType(mixed $invalidPlatform): self
    {
        if (is_object($invalidPlatform)) {
            $title = sprintf(
                "Option 'platform' must be a subtype of '%s', instance of '%s' given",
                AbstractPlatform::class,
                $invalidPlatform::class
            );
        } else {
            $title = sprintf(
                "Option 'platform' must be an object and subtype of '%s'. Got '%s'",
                AbstractPlatform::class,
                gettype($invalidPlatform)
            );
        }
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    /**
     * Returns a new instance for an invalid specified platform version.
     */
    public static function invalidPlatformVersionSpecified(string $version, string $expectedFormat): self
    {
        $title = sprintf(
            'Invalid platform version "%s" specified. ' .
            'The platform version has to be specified in the format: "%s".',
            $version,
            $expectedFormat
        );
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function invalidPdoInstance(): self
    {
        $title = sprintf(
            "The 'pdo' option was used in DriverManager::getConnection() but no " .
            'instance of PDO was given.'
        );
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function driverRequired(?string $url = null): self
    {
        if ($url !== null && $url !== '') {
            $title = sprintf(
                "The options 'driver' or 'driverClass' are mandatory if a connection URL without scheme " .
                'is given to DriverManager::getConnection(). Given URL: %s',
                $url
            );
        } else {
            $title =
                "The options 'driver' or 'driverClass' are mandatory if no PDO " .
                'instance is given to DriverManager::getConnection().';
        }
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    /**
     * @param string[] $knownDrivers
     */
    public static function unknownDriver(string $unknownDriverName, array $knownDrivers): self
    {
        $title =
            "The given 'driver' " . $unknownDriverName . ' is unknown, ' .
            'Doctrine currently supports only the following drivers: ' . implode(', ', $knownDrivers);

        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }


    /**
     * @param mixed[] $params
     */
    public static function driverExceptionDuringQuery(
        Driver $driver,
        \Throwable $driverEx,
        string $sql,
        array $params = []
    ): self {
        $msg = "An exception occurred while executing '" . $sql . "'";
        if ($params !== []) {
            $msg .= ' with params ' . self::formatParameters($params);
        }
        $msg .= ":\n\n" . $driverEx->getMessage();

        return static::wrapException($driver, $driverEx, $msg);
    }

    public static function driverException(Driver $driver, \Throwable $driverEx): self
    {
        return static::wrapException(
            $driver,
            $driverEx,
            'An exception occurred in driver: ' . $driverEx->getMessage()
        );
    }

    private static function wrapException(Driver $driver, \Throwable $driverEx, string $msg): self
    {
        if ($driverEx instanceof self) {
            $result = $driverEx;
        } else {
            $result = new self($msg, 0, $driverEx);
        }
        static::debug($result, $msg);
        return $result;
    }

    /**
     * Returns a human-readable representation of an array of parameters.
     * This properly handles binary data by returning a hex representation.
     *
     * @param mixed[] $params
     */
    private static function formatParameters(array $params): string
    {
        return '[' . implode(', ', array_map(static function (mixed $param): string {
            if (is_resource($param)) {
                return (string)$param;
            }

            $json = @json_encode($param);

            if (!is_string($json) || ($json === 'null' && is_string($param))) {
                // JSON encoding failed, this is not a UTF-8 string.
                return sprintf('"%s"', preg_replace('/.{2}/', '\\x$0', bin2hex((string)$param)));
            }

            return $json;
        }, $params)) . ']';
    }

    public static function invalidWrapperClass(string $wrapperClass): self
    {
        $title = "The given 'wrapperClass' " . $wrapperClass . ' has to be a ' .
            'subtype of \Doctrine\DBAL\Connection.';
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function invalidDriverClass(string $driverClass): self
    {
        $title = "The given 'driverClass' " . $driverClass . ' has to implement the ' . Driver::class . ' interface.';
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function invalidTableName(string $tableName): self
    {
        $title = 'Invalid table name specified: ' . $tableName;
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function noColumnsSpecifiedForTable(string $tableName): self
    {
        $title = 'No columns specified for table ' . $tableName;
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function limitOffsetInvalid(): self
    {
        $title = 'Invalid Offset in Limit Query, it has to be larger than or equal to 0.';
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function typeExists(string $name): self
    {
        $title = 'Type ' . $name . ' already exists.';
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function unknownColumnType(string $name): self
    {
        $title = 'Unknown column type "' . $name . '" requested. Any Doctrine type that you use has ' .
            'to be registered with \Doctrine\DBAL\Types\Type::addType(). You can get a list of all the ' .
            'known types with \Doctrine\DBAL\Types\Type::getTypesMap(). If this error occurs during database ' .
            'introspection then you might have forgotten to register all database types for a Doctrine Type. Use ' .
            'AbstractPlatform#registerDoctrineTypeMapping() or have your custom types implement ' .
            'Type#getMappedDatabaseTypes(). If the type name is empty you might ' .
            'have a problem with the cache or forgot some mapping information.';
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function typeNotFound(string $name): self
    {
        $title = 'Type to be overwritten ' . $name . ' does not exist.';
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function typeNotRegistered(Type $type): self
    {
        $title = sprintf('Type of the class %s@%s is not registered.', $type::class, spl_object_hash($type));
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }

    public static function typeAlreadyRegistered(Type $type): self
    {
        $title = sprintf('Type of the class %s@%s is already registered.', $type::class, spl_object_hash($type));
        $result = new self($title);
        static::debug($result, $title);
        return $result;
    }
}
