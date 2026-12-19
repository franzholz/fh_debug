<?php

declare(strict_types=1);

namespace JambageCom\FhDebug\Utility;

/***************************************************************
*  Copyright notice
*
*  (c) 2026 Franz Holzinger (franz@ttproducts.de)
*  All rights reserved
*
*  This script is part of the TYPO3 project. The TYPO3 project is
*  free software; you can redistribute it and/or modify
*  it under the terms of the GNU General Public License as published by
*  the Free Software Foundation; either version 2 of the License, or
*  (at your option) any later version.
*
*  The GNU General Public License can be found at
*  http://www.gnu.org/copyleft/gpl.html.
*
*  This script is distributed in the hope that it will be useful,
*  but WITHOUT ANY WARRANTY; without even the implied warranty of
*  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
*  GNU General Public License for more details.
*
*  This copyright notice MUST APPEAR in all copies of the script!
***************************************************************/

use Psr\Http\Message\ServerRequestInterface;

use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

use TYPO3\CMS\Core\Charset\CharsetConverter;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

use JambageCom\FhDebug\Api\DebugApi;

/**
 * Debug extension.
 *
 * @author Franz Holzinger <franz@ttproducts.de>
 */
class DebugFunctions
{
    public const BEGIN = 'B';
    public const END = 'E';
    public const RESET = 'RESET';
    public const CONFIG = 'CONFIG';
    public const ERROR_LOG_MAX = 64;
    public const EMPTY_TITLE = '---';

    public static string $extensionKey = 'fh_debug';
    public static array $prefixFieldArray = [
        'file' => '',
        'line' => '#',
        'function' => '->',
    ];
    public static ?CharsetConverter $csConvObj = null;
    public static string $errorLogFile = 'fileadmin/phpDebugErrorLog.txt';
    public static string $debugFile = '';
    public static bool $internalErrorLog = false;

    protected static bool $active = false; // inactive without initialization
    protected static bool $bInitialization = false;
    protected static bool $internalError = false;
    protected static bool $bErrorWritten = false;
    protected static bool $useErrorLog = false;

    private static string $username = '';
    private static bool $isUserAllowed = true;
    private static array $extConf = [];
    private static mixed $hndFile = 0;
    private static bool $hasBeenInitialized = false;
    private static bool $needsFileInit = true;
    private static array $starttimeArray = [];
    private static bool $createFile = false;
    private static mixed $hndProcessfile = false;
    private static int $processCount = 0;
    private static int $recursiveDepth = 3;
    private static int $exceptionRecursiveDepth = 3;
    private static int $traceDepth = 5;
    private static int $appendDepth = 3;
    private static bool $html = true;
    private static bool $headerWritten = false;
    private static int $instanceCount = 0;
    private static string $errorLogFilename = '';
    private static string $debugFilename = '';
    private static string $typo3Mode = 'ALL';
    private static string $currentTypo3Mode = 'FE';
    private static string $startFiles = '';
    private static string $partFiles = '';
    private static string $excludeFiles = '';
    private static string $ipAddress = '127.0.0.1';
    private static bool $debugBegin = false;
    private static string $traceFields = 'file,line,function';
    private static string $feUserNames = '';
    private static string $debugFileMode = 'wb';
    private static bool $devLog = false;
    private static bool $devLogDebug = false;
    private static bool $sysLog = false;
    private static string $sysLogExclude = '';
    private static bool $proxyForward = false;
    private static string $title = 'debug file';
    private static float $maxFileSize = 3.0;
    private static bool $maxFileSizeReached = false;
    private static int $minFreeMemory = 0;
    private static bool $minFreeMemoryReached = false;
    private static int $memoryAvailable = 1000000;
    private static string $dateTime = 'l jS \of F Y h:i:s A';
    private static array $config = [];
    private static ?DebugApi $api = null;
    private static string $id = '';
    private static ?ServerRequestInterface $request = null;

    public function __construct(
        ServerRequestInterface $request,
        array $extConf,
        string $currentTypo3Mode = 'FE'
    ) {
        static::$request = $request;
        static::$currentTypo3Mode = $currentTypo3Mode;
        static::$extConf = $extConf;
        static::$memoryAvailable = static::return_bytes((string)ini_get('memory_limit'));

        static::$instanceCount++;
        static::$csConvObj = GeneralUtility::makeInstance(CharsetConverter::class);
        static::setErrorLogFile((string)($extConf['ERROR_LOG'] ?? static::$errorLogFile));

        if (!empty($extConf['USE_ERROR_LOG'])) {
            static::setUseErrorLog(true);
        }

        if (isset($extConf['DEBUGFILE'])) {
            static::setDebugFile((string)$extConf['DEBUGFILE']);
        }
        if (isset($extConf['DEBUGFILEMODE'])) {
            static::setDebugFileMode((string)$extConf['DEBUGFILEMODE']);
        }
        if (isset($extConf['LEVEL'])) {
            static::setRecursiveDepth((int)$extConf['LEVEL']);
        }
        if (isset($extConf['LEVEL_EXCEPTION'])) {
            static::setExceptionRecursiveDepth((int)$extConf['LEVEL_EXCEPTION']);
        }
        if (isset($extConf['TRACEDEPTH'])) {
            static::setTraceDepth((int)$extConf['TRACEDEPTH']);
        }
        if (isset($extConf['APPENDDEPTH'])) {
            static::setAppendDepth((int)$extConf['APPENDDEPTH']);
        }
        if (isset($extConf['STARTFILES'])) {
            static::setStartFiles((string)$extConf['STARTFILES']);
        }
        if (isset($extConf['PARTFILES'])) {
            static::setPartFiles((string)$extConf['PARTFILES']);
        }
        if (isset($extConf['EXCLUDEFILES'])) {
            static::setExcludeFiles((string)$extConf['EXCLUDEFILES']);
        }
        if (isset($extConf['IPADDRESS'])) {
            static::setIpAddress((string)$extConf['IPADDRESS']);
        }
        if (isset($extConf['DEBUGBEGIN'])) {
            static::setDebugBegin((bool)$extConf['DEBUGBEGIN']);
        }
        if (isset($extConf['TRACEFIELDS'])) {
            static::setTraceFields((string)$extConf['TRACEFIELDS']);
        }
        if (isset($extConf['FEUSERNAMES'])) {
            static::setFeUserNames((string)$extConf['FEUSERNAMES']);
        }
        if (isset($extConf['DEVLOG'])) {
            static::setDevLog((bool)$extConf['DEVLOG']);
        }
        if (isset($extConf['DEVLOGDEBUG'])) {
            static::setDevLogDebug((bool)$extConf['DEVLOGDEBUG']);
        }
        if (isset($extConf['SYSLOG'])) {
            static::setSysLog((bool)$extConf['SYSLOG']);
        }
        if (isset($extConf['SYSLOG_EXCLUDE'])) {
            static::setSysLogExclude((string)$extConf['SYSLOG_EXCLUDE']);
        }
        if (isset($extConf['HTML'])) {
            static::setHtml((bool)$extConf['HTML']);
        }
        if (isset($extConf['PROXY'])) {
            static::setProxyForward((bool)$extConf['PROXY']);
        }
        if (isset($extConf['TITLE'])) {
            static::setTitle((string)$extConf['TITLE']);
        }
        if (isset($extConf['MAXFILESIZE'])) {
            static::setMaxFileSize((float)$extConf['MAXFILESIZE']);
        }
        if (isset($extConf['MINFREEMEMORY'])) {
            static::setMinFreeMemory((int)$extConf['MINFREEMEMORY']);
        }
        if (isset($extConf['DATETIME'])) {
            static::setDateTime((string)$extConf['DATETIME']);
        }

        static::setTypo3Mode((string)(!empty($extConf['TYPO3_MODE']) ? $extConf['TYPO3_MODE'] : 'OFF'));
        static::setDeterminedId();
        static::$api = GeneralUtility::makeInstance(
            DebugApi::class,
            $extConf
        );
    }

    public static function getApi(): ?DebugApi
    {
        return static::$api;
    }

    public static function init(string $ipAddress = ''): bool
    {
        $result = true;
        $startFiles = static::getStartFiles();
        $initialized = static::hasBeenInitialized();

        if (
            $initialized &&
            $startFiles === ''
        ) {
            return false;
        }

        $traceFieldArray = static::getTraceFieldArray();
        $trailOptions = DEBUG_BACKTRACE_IGNORE_ARGS;
        if (in_array('args', $traceFieldArray, true)) {
            $trailOptions = 0;
        }
        $trail = debug_backtrace($trailOptions);
        $backtrace = static::getTraceArray($trail);

        if (
            $startFiles !== '' &&
            is_array($backtrace) &&
            !empty($backtrace)
        ) {
            $startFileArray = GeneralUtility::trimExplode(',', $startFiles);
            $startFileFound = false;
            $traceRow = current($backtrace);

            foreach ($startFileArray as $startFile) {
                if (($traceRow['file'] ?? '') === $startFile) {
                    $startFileFound = true;
                    break;
                }
            }

            if (!$startFileFound) {
                $result = false;
            }
        }

        static::setIsInitialization(true);

        if (
            $result &&
            !static::getDebugBegin()
        ) {
            static::setActive(true);
        }

        if (
            $result &&
            GeneralUtility::cmpIP($ipAddress, '::1')
        ) {
            if (
                !GeneralUtility::cmpIP(
                    $ipAddress,
                    static::getIpAddress()
                )
            ) {
                static::$starttimeArray = [
                    'no debugging possible',
                    'Attention: The server variable REMOTE_ADDR is set to local.',
                ];
                static::setActive(false);
                $result = false;
            }
        }

        static::setHasBeenInitialized($result);
        static::setIsInitialization(false);

        return $result;
    }

    public static function initFile(string &$errorText): bool
    {
        $result = true;

        if (static::$isUserAllowed && static::getDebugFilename() !== '') {
            $filename = static::getDebugFilename();
            $pathParts = pathinfo($filename);
            $dirname = $pathParts['dirname'] ?? '';

            if ($dirname !== '' && !is_dir($dirname)) {
                GeneralUtility::mkdir_deep($dirname);
            }

            $processFilename = static::getProcessFilename();
            $processDirname = dirname($processFilename);
            if ($processDirname !== '' && !is_dir($processDirname)) {
                GeneralUtility::mkdir_deep($processDirname);
            }

            $readBytes = 0;
            if (!is_writable($processFilename)) {
                static::$hndProcessfile = fopen($processFilename, 'w+b');
                $readBytes = 0;
            } else {
                static::$hndProcessfile = fopen($processFilename, 'r+b');
                $readBytes = (int)filesize($processFilename);
            }

            if (static::$hndProcessfile) {
                if ($readBytes > 0) {
                    $processCount = (int)fread(static::$hndProcessfile, $readBytes);
                    $processCount++;
                } else {
                    $processCount = 1;
                }

                if ($processCount > static::getAppendDepth()) {
                    $processCount = 1;
                    static::setCreateFile();
                }
                static::writeTemporaryFile($processCount);
            }

            if (
                $filename !== '' &&
                (
                    is_writable($filename) ||
                    ($dirname !== '' && is_writable($dirname))
                )
            ) {
                static::$headerWritten = static::getHtml();
                if (static::getAppendDepth() > 1) {
                    if (static::getCreateFile()) {
                        $openMode = 'w+b';
                    } else {
                        $openMode = 'a+b';
                    }
                } else {
                    $openMode = static::getDebugFileMode();
                }
                static::$hndFile = fopen($filename, $openMode);

                if (static::$hndFile !== false) {
                    $ipAddress = static::readIpAddress();
                    static::$starttimeArray = [
                        date(static::getDateTime()) . '  (' . $ipAddress . ')',
                        'start time, date and IP of debug session (mode "' . $openMode . '")',
                    ];
                } elseif (!is_writable($filename)) {
                    $result = false;
                    $errorText = 'DEBUGFILE: "' . $filename . '" is not writable in mode="' . $openMode . '"';
                }
            } else {
                $result = false;
                $errorText = 'DEBUGFILE: directory "' . $dirname . '" is not writable for file "' . $filename . '" .';
            }

            if (!$result) {
                error_log(static::$extensionKey . ': ' . $errorText . PHP_EOL); // keep this
                error_log(static::$extensionKey . ': ' . $errorText . PHP_EOL, 3, static::getErrorLogFilename()); // keep this
                static::setActive(false); // no debug is necessary when the file cannot be written anyways
            }
        }

        return $result;
    }

    public static function setTypo3Mode(string $value): void
    {
        static::$typo3Mode = strtoupper($value);
    }

    public static function getTypo3Mode(): string
    {
        return static::$typo3Mode;
    }

    public static function setRecursiveDepth(int|string $value): void
    {
        static::$recursiveDepth = (int)$value;
    }

    public static function getRecursiveDepth(): int
    {
        return static::$recursiveDepth;
    }

    public static function setExceptionRecursiveDepth(int|string $value): void
    {
        static::$exceptionRecursiveDepth = (int)$value;
    }

    public static function getExceptionRecursiveDepth(): int
    {
        return static::$exceptionRecursiveDepth;
    }

    public static function setTraceDepth(int|string $value): void
    {
        static::$traceDepth = (int)$value;
    }

    public static function getTraceDepth(): int
    {
        return static::$traceDepth;
    }

    public static function setAppendDepth(int|string $value): void
    {
        static::$appendDepth = (int)$value;
    }

    public static function getAppendDepth(): int
    {
        return static::$appendDepth;
    }

    public static function setStartFiles(string $value): void
    {
        static::$startFiles = trim($value);
    }

    public static function getStartFiles(): string
    {
        return static::$startFiles;
    }

    public static function setPartFiles(string $value): void
    {
        static::$partFiles = trim($value);
    }

    public static function getPartFiles(): string
    {
        return static::$partFiles;
    }

    public static function setExcludeFiles(string $value): void
    {
        static::$excludeFiles = trim($value);
    }

    public static function getExcludeFiles(): string
    {
        return static::$excludeFiles;
    }

    public static function setIpAddress(string $value): void
    {
        static::$ipAddress = trim($value);
    }

    public static function getIpAddress(): string
    {
        return static::$ipAddress;
    }

    public static function setDebugBegin(bool|int|string $value): void
    {
        static::$debugBegin = (bool)$value;
    }

    public static function getDebugBegin(): bool
    {
        return static::$debugBegin;
    }

    public static function setTraceFields(string $value): void
    {
        static::$traceFields = trim($value);
    }

    public static function getTraceFields(): string
    {
        return static::$traceFields;
    }

    public static function setFeUserNames(string $value): void
    {
        static::$feUserNames = trim($value);
    }

    public static function getFeUserNames(): string
    {
        return static::$feUserNames;
    }

    public static function setDebugFileMode(string $value): void
    {
        static::$debugFileMode = trim($value);
    }

    public static function getDebugFileMode(): string
    {
        return static::$debugFileMode;
    }

    public static function setDevLog(bool|int|string $value): void
    {
        static::$devLog = (bool)$value;
    }

    public static function getDevLog(): bool
    {
        return static::$devLog;
    }

    public static function setDevLogDebug(bool|int|string $value): void
    {
        static::$devLogDebug = (bool)$value;
    }

    public static function getDevLogDebug(): bool
    {
        return static::$devLogDebug;
    }

    public static function setSysLog(bool|int|string $value): void
    {
        static::$sysLog = (bool)$value;
    }

    public static function getSysLog(): bool
    {
        return static::$sysLog;
    }

    public static function setSysLogExclude(string $value): void
    {
        static::$sysLogExclude = $value;
    }

    public static function getSysLogExclude(): string
    {
        return static::$sysLogExclude;
    }

    public static function setHtml(bool|int|string $value): void
    {
        static::$html = (bool)$value;
    }

    public static function getHtml(): bool
    {
        return static::$html;
    }

    public static function setProxyForward(bool|int|string $value): void
    {
        static::$proxyForward = (bool)$value;
    }

    public static function getProxyForward(): bool
    {
        return static::$proxyForward;
    }

    public static function setTitle(string $value): void
    {
        static::$title = $value;
    }

    public static function getTitle(): string
    {
        return static::$title;
    }

    public static function getErrorLogFile(): string
    {
        return static::$errorLogFile;
    }

    public static function setErrorLogFile(string $errorLogFile = ''): void
    {
        if ($errorLogFile === '') {
            $errorLogFile = static::getErrorLogFile();
        } else {
            static::$errorLogFile = $errorLogFile;
        }

        $path = Environment::getPublicPath() . '/';
        static::$errorLogFilename = $path . $errorLogFile;
    }

    public static function getErrorLogFilename(): string
    {
        return static::$errorLogFilename;
    }

    public static function setUseErrorLog(bool|int|string $useErrorLog = true): void
    {
        static::$useErrorLog = (bool)$useErrorLog;
    }

    public static function getUseErrorLog(): bool
    {
        return static::$useErrorLog;
    }

    public static function dump(mixed $variable): string
    {
        $cloner = new VarCloner();
        $cloner->setMaxString(static::ERROR_LOG_MAX);
        $dumper = new CliDumper();
        $output = '';
        $dumper->dump(
            $cloner->cloneVar($variable),
            function (string $line, int $depth) use (&$output): void {
                // A negative depth means "end of dump"
                if (
                    $depth >= 0 &&
                    strlen($output) < static::ERROR_LOG_MAX
                ) {
                    // Adds a two spaces indentation to the line
                    $output .= str_repeat('  ', $depth) . $line . PHP_EOL;
                }
            }
        );

        return $output;
    }

    public static function errorLog(mixed $variable, string $comment = ''): bool
    {
        if (!is_string($variable)) {
            $variable = static::dump($variable);
        }

        return error_log(
            ($comment !== '' ? $comment . ': ' : '') .
            substr($variable, 0, static::ERROR_LOG_MAX) . PHP_EOL,
            3,
            static::getErrorLogFilename()
        ); // keep this
    }

    public static function setDebugFile(string $debugFile = ''): void
    {
        if ($debugFile === '') {
            $debugFile = static::getDebugFile();
        } else {
            static::$debugFile = $debugFile;
        }

        $path = Environment::getPublicPath() . '/';
        static::setDebugFilename($path . $debugFile);
    }

    public static function getDebugFile(): string
    {
        return static::$debugFile;
    }

    public static function setDebugFilename(string $debugFilename): void
    {
        static::$debugFilename = $debugFilename;
    }

    public static function getDebugFilename(): string
    {
        return static::$debugFilename;
    }

    public static function setMaxFileSizeReached(bool $value): void
    {
        static::$maxFileSizeReached = $value;
    }

    public static function getMaxFileSizeReached(): bool
    {
        return static::$maxFileSizeReached;
    }

    public static function setMaxFileSize(float|int|string $value): void
    {
        static::$maxFileSize = (float)$value;
    }

    public static function getMaxFileSize(): float
    {
        return static::$maxFileSize;
    }

    public static function setMinFreeMemoryReached(bool $value): void
    {
        static::$minFreeMemoryReached = $value;
    }

    public static function getMinFreeMemoryReached(): bool
    {
        return static::$minFreeMemoryReached;
    }

    public static function setMinFreeMemory(int|string $value): void
    {
        static::$minFreeMemory = (int)$value;
    }

    public static function getMinFreeMemory(): int
    {
        return static::$minFreeMemory;
    }

    public static function setDateTime(string $value): void
    {
        static::$dateTime = $value;
    }

    public static function getDateTime(): string
    {
        return static::$dateTime;
    }

    public static function hasError(): bool
    {
        return static::$bErrorWritten;
    }

    public static function writeHeader(string $cssFilename): void
    {
        $pageId = 0;
        $title = static::getTitle();

        if (
            static::$currentTypo3Mode === 'FE' &&
            !static::getAppendDepth()
        ) {
            if (
                static::$request instanceof ServerRequestInterface &&
                static::$request->getAttribute('applicationType') !== null &&
                ApplicationType::fromRequest(static::$request)->isFrontend()
            ) {
                $pageArguments = static::$request->getAttribute('routing');
                if ($pageArguments instanceof PageArguments) {
                    $pageId = $pageArguments->getPageId();
                }
            }

            if ($pageId > 0) {
                $title .= ' id=' . $pageId;
            } else {
                $title .= ' id: unknown';
            }
        }

        $out = '
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN"
"http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<title>' . $title . '</title>
<meta http-equiv="content-type" content="text/html;charset=utf-8"/>
<link href="' . $cssFilename . '" rel="stylesheet" media="screen" type="text/css"/>
</head>

<body>
';

        $errorOut = '';
        if (static::getUseErrorLog()) {
            $errorOut = '=>';
        }
        static::write($out, $errorOut, static::getDebugFile() === '');
    }


    public static function writeBodyEnd(): void
    {
        $out = '</body></html>';

        $errorOut = '';
        if (static::getUseErrorLog()) {
            $errorOut = '<=';
        }
        static::write($out, $errorOut, static::getDebugFile() === '');
    }

    public static function readIpAddress(): string
    {
        // Nothing to do without any reliable information
        if (!isset($_SERVER['REMOTE_ADDR'])) {
            return '';
        }

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ipAddress = (string)$_SERVER['HTTP_CLIENT_IP'];
        } elseif (
            static::getProxyForward() &&
            !empty($_SERVER['HTTP_X_FORWARDED_FOR'])
        ) {
            $ips = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
            $ipAddress = trim($ips[count($ips) - 1]);
        } else {
            $ipAddress = (string)GeneralUtility::getIndpEnv('REMOTE_ADDR');
        }

        return $ipAddress;
    }

    public static function verifyIpAddress(string $ipAddress): bool
    {
        $debugIpAddress = static::getIpAddress();

        return GeneralUtility::cmpIP(
            $ipAddress,
            $debugIpAddress
        );
    }

    public static function verifyFeusername(string $username): bool
    {
        $result = true;
        $feUserNames = static::getFeUserNames();

        if (
            static::$currentTypo3Mode === 'FE' &&
            $feUserNames !== ''
        ) {
            $tmpArray = GeneralUtility::trimExplode(',', $feUserNames);

            if (!in_array($username, $tmpArray, true)) {
                $result = false;
            }
        }

        return $result;
    }

    public static function verifyTypo3Mode(string $verifyMode): bool
    {
        $typo3Mode = static::getTypo3Mode();

        return $typo3Mode === $verifyMode || $typo3Mode === 'ALL';
    }

    public static function initIpAddress(bool &$ipIsAllowed): string
    {
        $ipAddress = static::readIpAddress();

        if (!$ipIsAllowed) {
            $ipIsAllowed = static::verifyIpAddress($ipAddress);
        }

        if ($ipIsAllowed) {
            $devIPmask = (string)($GLOBALS['TYPO3_CONF_VARS']['SYS']['devIPmask'] ?? '');

            if ($ipAddress === '*') {
                $devIPmask = '*';
            } elseif ($ipAddress !== '') {
                if ($devIPmask !== '') {
                    $devIPmask .= ',' . $ipAddress;
                } else {
                    $devIPmask = $ipAddress;
                }
            }

            $GLOBALS['TYPO3_CONF_VARS']['SYS']['devIPmask'] = $devIPmask;
        }

        return $ipAddress;
    }

    public static function getProcessFilename(): string
    {
        $path = Environment::getPublicPath() . '/';

        return $path . 'typo3temp/fh_debug.txt';
    }

    public static function getActive(): bool
    {
        return static::$active;
    }

    public static function setActive(bool $v): void
    {
        static::$active = $v;
    }

    public static function setDeterminedId(): void
    {
        $id = '';

        if (static::$currentTypo3Mode === 'FE') {
            $id = 'unknown';

            if (
                static::$request instanceof ServerRequestInterface &&
                static::$request->getAttribute('applicationType') !== null &&
                ApplicationType::fromRequest(static::$request)->isFrontend()
            ) {
                $pageArguments = static::$request->getAttribute('routing');
                if ($pageArguments instanceof PageArguments) {
                    $id = (string)$pageArguments->getPageId();
                }
            }
        }
        static::$id = $id;
    }

    public static function getId(): string
    {
        return static::$id;
    }

    public static function setIsInitialization(bool $bInitialization): void
    {
        static::$bInitialization = $bInitialization;
    }

    public static function bIsInitialization(): bool
    {
        return static::$bInitialization;
    }

    public static function setHasBeenInitialized(bool $hasBeenInitialized): void
    {
        static::$hasBeenInitialized = $hasBeenInitialized;
    }

    public static function hasBeenInitialized(): bool
    {
        return static::$hasBeenInitialized;
    }

    public static function truncateFile(): void
    {
        // TODO
        // if (static::$hndFile) {
        //     static::$hndFile = ftruncate(static::$hndFile, 0);
        //     static::writeTemporaryFile(0);
        //     static::setHasBeenInitialized(false);
        // }
    }

    public static function setCreateFile(): void
    {
        static::$createFile = true;
    }

    public static function getCreateFile(): bool
    {
        return static::$createFile;
    }

    public static function createInfoText(): string
    {
        $ipAddress = static::readIpAddress();
        $result = date(static::getDateTime()) . ', ' . $ipAddress;
        $id = static::getId();
        if ($id !== '') {
            $result .= ' id: ' . $id;
        }
        return $result;
    }

    public static function debugBegin(): void
    {
        static::$internalErrorLog = true;

        if (static::hasBeenInitialized() && !static::hasError()) {
            if (static::getDebugBegin()) {
                static::setActive(true);

                static::setDeterminedId();
                $infoText = static::createInfoText();
                static::debug(
                    'debugBegin (' . $infoText . ') BEGIN [--->',
                    'debugBegin',
                    ''
                );
            }
        }

        static::$internalErrorLog = false;
    }

    public static function debugEnd(): void
    {
        if (static::hasBeenInitialized() && !static::hasError()) {
            if (static::getDebugBegin()) {
                $infoText = static::createInfoText();
                static::debug(
                    'debugEnd (' . $infoText . ') END <---]',
                    'debugEnd',
                    ''
                );
                static::setActive(false);
            }
        }
    }

    public static function getExtConf(): array
    {
        return static::$extConf;
    }

    public static function getTraceFieldArray(): array
    {
        return GeneralUtility::trimExplode(',', static::getTraceFields());
    }

    public static function getTraceArray(
        array $trail,
        int $depth = 0,
        int $offset = 0
    ): array {
        if ($trail === []) {
            return [];
        }

        $last = count($trail) - 1;

        if ($depth === 0) {
            $depth = $last + 1;
            $offset = 0;
        } elseif ($depth - $offset > $last) {
            $depth = $last - $offset + 1;
        }

        $traceFieldArray = static::getTraceFieldArray();
        $traceArray = [];
        $j = 0;

        for ($i = $offset; $i <= $last; ++$i) {
            if (!isset($trail[$i]) || !is_array($trail[$i])) {
                continue;
            }
            $theTrail = $trail[$i];

            if (
                (isset($theTrail['file']) && $theTrail['file'] === '') ||
                (isset($theTrail['line']) && $theTrail['line'] === '') ||
                (isset($theTrail['class']) && str_contains($theTrail['class'], '\\FhDebug\\'))
            ) {
                continue;
            }

            foreach ($traceFieldArray as $traceField) {
                if (isset($theTrail[$traceField])) {
                    $traceValue = $theTrail[$traceField];
                    if ($traceField === 'file') {
                        $value = basename((string)$traceValue);

                        if ($offset === 0 && stripos($value, 'debug') !== false) {
                            unset($traceArray[$j]);
                            break;
                        }

                        $traceValue = $value;
                    }

                    $traceArray[$j][$traceField] = $traceValue;
                }
            }

            $j++;
            if ($j > $depth) {
                break;
            }
        }

        return $traceArray;
    }

    public static function printTraceLine(
        array $traceArray,
        bool $html,
        bool $inverted = true
    ): string {
        $result = '';
        $debugTrail = [];

        if ($traceArray !== []) {
            if ($inverted) {
                $traceArray = array_reverse($traceArray);
            }
            foreach ($traceArray as $i => $trace) {
                $debugTrail[$i] = '';
                if ($html) {
                    $debugTrail[$i] .= '<tr>';
                    foreach ($trace as $field => $v) {
                        $prefix = static::$prefixFieldArray[$field] ?? '';
                        $value = is_scalar($v) ? (string)$v : json_encode($v);
                        $debugTrail[$i] .= '<td>' . $prefix . $value . '</td>';
                    }
                    $debugTrail[$i] .= '</tr>';
                } else {
                    $debugTrail[$i] .= '|';
                    foreach ($trace as $field => $v) {
                        $prefix = static::$prefixFieldArray[$field] ?? '';
                        $value = is_scalar($v) ? (string)$v : json_encode($v);
                        $debugTrail[$i] .= $prefix . $value . '|';
                    }
                    $debugTrail[$i] .= chr(13);
                }
            }

            $result = implode('', $debugTrail);
            if ($html) {
                $result = '<table>' . $result . '</table>';
            } else {
                $result = PHP_EOL . '==============================' . PHP_EOL . $result . PHP_EOL;
            }
        }
        return $result;
    }

    public static function processUser(): void
    {
        if (
            static::$currentTypo3Mode === 'FE' &&
            static::getFeUserNames() !== '' &&
            static::$request instanceof ServerRequestInterface &&
            static::$request->getAttribute('applicationType') !== null &&
            ApplicationType::fromRequest(static::$request)->isFrontend()
        ) {
            $username = (string)GeneralUtility::makeInstance(Context::class)
                ->getPropertyFromAspect('frontend.user', 'username', '');

            if ($username !== static::$username) {
                $bAllowFeuser = static::verifyFeusername($username);
                static::$isUserAllowed = $bAllowFeuser;

                if ($bAllowFeuser) {
                    static::$username = $username;
                }
            }
        }
    }

    public static function writeTemporaryFile(int $processCount): void
    {
        $processFilename = static::getProcessFilename();
        if (!is_resource(static::$hndProcessfile)) {
            static::$hndProcessfile = fopen($processFilename, 'r+');
        }
        if (is_resource(static::$hndProcessfile)) {
            ftruncate(static::$hndProcessfile, 0);
            rewind(static::$hndProcessfile);
            fwrite(static::$hndProcessfile, (string)$processCount);
            static::$processCount = $processCount;
            fclose(static::$hndProcessfile);
            static::$hndProcessfile = false;
        }
    }

    public static function write(
        string $out,
        string $errorOut,
        bool $bPrintOnScreen
    ): bool {
        $result = true;

        if ($errorOut !== '') {
            // keep the following line
            $result = static::errorLog($errorOut); // keep this
        }

        if (is_resource(static::$hndFile)) {
            fwrite(static::$hndFile, $out);
        } elseif ($bPrintOnScreen) {
            echo $out;
        } else {
            $result = false;
        }

        return $result;
    }

    public static function readBackTrace(): array
    {
        $traceFieldArray = static::getTraceFieldArray();
        $trailOptions = DEBUG_BACKTRACE_IGNORE_ARGS;
        if (in_array('args', $traceFieldArray, true)) {
            $trailOptions = 0;
        }
        $trail = debug_backtrace($trailOptions);

        $traceArray = static::getTraceArray(
            $trail,
            static::getTraceDepth(),
            0
        );

        return array_reverse($traceArray);
    }

    public static function writeOut(
        mixed $variable,
        ?string $title,
        int $recursiveDepth,
        bool $html,
        array $traceArray = [],
        bool $showHeader = false
    ): bool {
        $type = '';
        $out = '';
        $errorOut = '';
        $backTrace = '';
        $titleString = (string)$title;

        if ($titleString === '') {
            $titleString = static::EMPTY_TITLE;
        }

        if ($showHeader && static::$api !== null) {
            $type = static::$api->getTypeView($variable);
        }

        $debugFile = static::getDebugFile();
        $debugFilename = static::getDebugFilename();

        if (
            is_resource(static::$hndFile) ||
            static::getUseErrorLog() ||
            $debugFile === ''
        ) {
            if ($traceArray !== []) {
                $backTrace = static::printTraceLine($traceArray, $html, true);
            }

            if (
                !$html ||
                static::getUseErrorLog()
            ) {
                $printedVariable = static::$api !== null
                    ? static::$api->printVariable('', $variable, $recursiveDepth, false)
                    : '';

                $out =
                    $printedVariable . PHP_EOL .
                    '###' . $titleString . $type . '###' . PHP_EOL .
                    '|' . $backTrace . PHP_EOL .
                    '--------------------------------------------' . PHP_EOL;

                if (static::getUseErrorLog()) {
                    $errorOut = $out;
                }
            }

            if ($html) {
                $printedVariable = static::$api !== null
                    ? static::$api->printVariable('', $variable, $recursiveDepth, true)
                    : '';

                $out =
                    $printedVariable . chr(13) .
                    '<h3>' . $titleString . $type . '</h3>' .
                    chr(13) . $backTrace . chr(13) .
                    '<hr />' . chr(13);
            }
        }

        $bWritten = static::write($out, $errorOut, $debugFile === '');

        if (
            !$bWritten &&
            !static::hasError()
        ) {
            $overwriteModeArray = ['x', 'x+', 'xb', 'x+b'];

            if (
                file_exists($debugFilename) &&
                in_array(static::getDebugFileMode(), $overwriteModeArray, true)
            ) {
                echo '<b>DEBUGFILE: "' . $debugFile . '" is not empty.</b>';
            } else {
                echo '<b>DEBUGFILE: "' . $debugFile . '" is not writable.</b>';
            }
            static::$bErrorWritten = true;
        }

        return $bWritten;
    }

    public static function checkTrace(array $traceArray): bool
    {
        $result = true;
        $partFiles = static::getPartFiles();
        $excludeFiles = static::getExcludeFiles();
        $partFileCheck = $partFiles !== '';

        if (
            ($partFiles !== '' || $excludeFiles !== '') &&
            $traceArray !== []
        ) {
            $partFileArray = GeneralUtility::trimExplode(',', $partFiles);
            $excludeFileArray = GeneralUtility::trimExplode(',', $excludeFiles);
            $partFileFound = false;
            $excludeFileFound = false;

            foreach ($traceArray as $traceRow) {
                $rowFile = (string)($traceRow['file'] ?? '');

                if ($partFileCheck) {
                    foreach ($partFileArray as $partFile) {
                        if ($rowFile === $partFile) {
                            $partFileFound = true;
                            break;
                        }
                    }
                }

                foreach ($excludeFileArray as $excludeFile) {
                    if ($rowFile === $excludeFile) {
                        $excludeFileFound = true;
                        break;
                    }
                }

                if (
                    ($partFileCheck && $partFileFound) ||
                    $excludeFileFound
                ) {
                    break;
                }
            }

            if (
                ($partFileCheck && !$partFileFound) ||
                $excludeFileFound
            ) {
                $result = false;
            }
        }

        return $result;
    }

    public static function getSubdirectory(): string
    {
        $result = '';
        $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
        $slashArray = preg_split('$/$', $scriptName, -1, PREG_SPLIT_NO_EMPTY);
        if (
            is_array($slashArray) &&
            count($slashArray) > 1
        ) {
            array_pop($slashArray);
            $result = implode('/', $slashArray) . '/';
        }
        if (static::$currentTypo3Mode === 'BE') {
            $position = strpos($result, 'typo3/');
            if ($position !== false) {
                // Remove the 'typo3' part of the directory in order not to have a duplicate of it.
                $result = substr($result, 0, $position);
            }
        }
        return $result;
    }

    public static function getHost(): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $httpHost = (string)($_SERVER['HTTP_HOST'] ?? '');

        return 'http' . ($https ? 's' : '') . '://' . $httpHost;
    }

    public static function getMemorySize(mixed $value): int
    {
        $start = memory_get_usage();
        $encoded = json_encode($value);
        if ($encoded !== false) {
            json_decode($encoded);
        }
        unset($encoded);

        return memory_get_usage() - $start;
    }

    protected static function return_bytes(string $val): int
    {
        $val = trim($val);
        if ($val === '' || $val === '-1') {
            return -1;
        }

        $num = (int)rtrim($val, 'KMGkmg');
        $last = strtolower($val[strlen($val) - 1]);

        switch ($last) {
            case 'g':
                $num *= 1024 * 1024 * 1024;
                break;
            case 'm':
                $num *= 1024 * 1024;
                break;
            case 'k':
                $num *= 1024;
                break;
        }

        return $num;
    }

    protected static function processFreeMemory(mixed $variable): bool
    {
        $result = true;
        $memoryUsed = memory_get_peak_usage(false);

        // If the PHP memory_limit is set to -1, unlimited memory is allowed.
        if (static::$memoryAvailable <= 0) {
            $free = 999999999;
        } else {
            $free = static::$memoryAvailable - $memoryUsed;
        }

        $required = static::getMemorySize($variable);
        $minFree = self::getMinFreeMemory() * (1024 * 1024);

        // Avoid a memory exception
        if (
            static::$memoryAvailable > 0 &&
            $free - $required < $minFree &&
            $minFree > 0
        ) {
            self::setMinFreeMemoryReached(true);
            $errorText = 'Minimum free memory reached for the debug output file.';
            if (is_resource(static::$hndFile)) {
                static::writeOut(
                    $minFree . ' MByte',
                    static::$extensionKey . ': ' . $errorText,
                    0,
                    static::getHtml(),
                    [],
                    false
                );
            }
            $result = false;
        }

        return $result;
    }

    public static function debug(
        mixed $variable = '',
        ?string $title = null,
        ?string $group = null
    ): bool {
        $force = false;
        $storeIsActive = static::getActive();

        if (self::getMinFreeMemoryReached()) {
            return false;
        }

        if ($group === 'F') {
            // force a debug output no matter which other options are active
            $force = true;
        }

        if (
            $title === null &&
            $group === null &&
            is_string($variable)
        ) {
            $isControlMode = true;
            $upperVariable = strtoupper($variable);
            $parts = explode(':', $upperVariable);
            $command = $parts[0];
            switch ($command) {
                case static::BEGIN:
                    static::debugBegin();
                    break;
                case static::CONFIG:
                    // TODO: $parts[1] enthält den Index auf die $config[$variant]
                    break;
                case static::END:
                    static::debugEnd();
                    break;
                case static::RESET:
                    static::truncateFile();
                    break;
                default:
                    $isControlMode = false;
                    break;
            }

            if ($isControlMode) {
                return true;
            }
        }

        $titleString = (string)$title;
        $ignoreList = static::$api !== null ? static::$api->getIgnore() : '';

        $titleString = (string)$title;
        $ignoreList = static::$api !== null ? static::$api->getIgnore() : '';

        $isIgnored = (
            !$force &&
            $ignoreList !== '' &&
            $titleString !== '' &&
            GeneralUtility::inList($ignoreList, $titleString)
        );

        if ($isIgnored || static::$internalError) {
            return false;
        }

        static::processUser();

        $debugSysLog = false;
        $debugDevLog = false;
        $excludeSysLog = false;

        if (
            static::getSysLog() &&
            $title !== null &&
            str_contains($title, 'sysLog from ' . static::$extensionKey)
        ) {
            $debugSysLog = true;

            if (
                is_array($variable) &&
                isset($variable['backTrace']) &&
                is_array($variable['backTrace']) &&
                isset($variable['backTrace']['args']) &&
                is_array($variable['backTrace']['args']) &&
                isset($variable['backTrace']['args'][0])
            ) {
                $sysLogTopic = (string)$variable['backTrace']['args'][0];
                $expression = '/' . preg_quote(static::getSysLogExclude(), '/') . '/';
                preg_match($expression, $sysLogTopic, $matches);

                if (
                    !empty($matches) &&
                    !empty($matches[0])
                ) {
                    $debugSysLog = false;
                    $excludeSysLog = true;
                }
            }
        }

        if (
            static::getDevLog() &&
            $title !== null &&
            str_contains($title, 'devLog from ' . static::$extensionKey)
        ) {
            $debugDevLog = true;
        }

        if (
            (
                $storeIsActive ||
                $force ||
                static::bIsInitialization() ||
                ($debugSysLog && !$excludeSysLog) ||
                $debugDevLog
            ) &&
            !self::getMaxFileSizeReached()
        ) {
            static::setActive(false);

            if (static::$isUserAllowed) {
                $recursiveDepth = null;
                if (is_object($variable) && static::$api !== null) {
                    $classname = static::$api->getClass($variable);
                    if (str_ends_with($classname, 'Exception')) {
                        $recursiveDepth = static::getExceptionRecursiveDepth();
                    }
                }

                if ($recursiveDepth === null) {
                    $recursiveDepth = static::getRecursiveDepth();
                }

                if (static::$needsFileInit) {
                    $errorText = '';
                    $resultInit = static::initFile($errorText);
                    if ($resultInit) {
                        static::$needsFileInit = false;
                    } else {
                        static::$internalError = true;
                        echo $errorText;
                        static::errorLog($errorText, static::$extensionKey);
                        return false;
                    }
                }

                $resultFreeMemory = static::processFreeMemory($variable);
                if (!$resultFreeMemory) {
                    return false;
                }

                if (static::$headerWritten) {
                    $headerPostFix = '';
                    $headerValue = '';

                    $extConf = static::getExtConf();
                    $rawCssPath = (string)($extConf['CSSPATH'] ?? '');
                    $rawCssFile = trim((string)($extConf['CSSFILE'] ?? ''));

                    if (($position = strpos($rawCssPath, 'EXT:' . static::$extensionKey)) !== false) {
                        $subdirectory = $position > 0
                            ? substr($rawCssPath, 0, $position)
                            : static::getSubdirectory();

                        $extPath = ExtensionManagementUtility::extPath(static::$extensionKey);
                        $publicPath = Environment::getPublicPath() . '/';
                        $relPath = str_starts_with($extPath, $publicPath)
                            ? substr($extPath, strlen($publicPath))
                            : '';

                        $cssPath = static::getHost() . '/' . $subdirectory . $relPath . 'Resources/Public/Css/';
                    } else {
                        $cssPath = $rawCssPath;
                    }

                    static::writeHeader($cssPath . $rawCssFile);
                    static::$headerWritten = false;

                    if (static::$starttimeArray !== []) {
                        $headerPostFix = static::$starttimeArray[1];
                        $headerValue = static::$starttimeArray[0];
                        static::$starttimeArray = [];
                    }

                    $appendText = ' - counter: ' . static::$processCount . ' ' . $headerPostFix;
                    $head = '';
                    switch (static::$currentTypo3Mode) {
                        case 'FE':
                            if (static::getHtml()) {
                                $head = 'Front End Debugging' . chr(13) . $appendText;
                            } else {
                                $head = '#Front End Debugging' . $appendText . '#';
                            }
                            break;
                        case 'BE':
                            if (static::getHtml()) {
                                $head = 'Back End Debugging' . chr(13) . $appendText;
                            } else {
                                $head = '#Back End Debugging' . $appendText . '#';
                            }
                            break;
                    }

                    static::writeOut(
                        $headerValue,
                        $head,
                        $recursiveDepth,
                        static::getHtml(),
                        [],
                        true
                    );
                }

                $traceArray = static::readBackTrace();
                $isValidTrace = static::checkTrace($traceArray);

                if ($isValidTrace) {
                    static::writeOut(
                        $variable,
                        $title,
                        $recursiveDepth,
                        static::getHtml(),
                        $traceArray,
                        false
                    );

                    if (is_resource(static::$hndFile)) {
                        $fileInformation = fstat(static::$hndFile);

                        if (is_array($fileInformation)) {
                            $size = round(($fileInformation['size'] / (1024 * 1024)), 3);
                            $maxSize = self::getMaxFileSize();
                            if (
                                $size > $maxSize &&
                                $maxSize > 0
                            ) {
                                self::setMaxFileSizeReached(true);
                                static::writeOut(
                                    $size . ' MByte',
                                    static::$extensionKey . ': Maximum filesize reached for the debug output file.',
                                    0,
                                    static::getHtml(),
                                    [],
                                    false
                                );
                            }
                        }
                    }
                }
            }

            if (
                !$isValidTrace ||
                !self::getMaxFileSizeReached()
            ) {
                static::setActive($storeIsActive);
            }
        }

        return true;
    }

    /**
     * Returns the internal debug messages as a string.
     */
    public static function toString(): string
    {
        $debugFilename = static::getDebugFilename();

        if (static::getUseErrorLog()) {
            $errorLogFilename = static::getErrorLogFilename();
            return static::$extensionKey . ': Debug messages have been written to the files "' . $debugFilename . '" and "' . $errorLogFilename . '"';
        }

        return static::$extensionKey . ': Debug messages have been written to the file "' . $debugFilename . '"';
    }

    public static function close(): void
    {
        if (is_resource(static::$hndFile)) {
            $headerValue = date(static::getDateTime()) . '  (' . static::readIpAddress() . ')';
            $head = '=== END time, date and IP of debug session  ===';

            static::writeOut(
                $headerValue,
                $head,
                static::getRecursiveDepth(),
                static::getHtml(),
                [],
                true
            );

            static::$instanceCount--;

            if (static::$instanceCount <= 0 && static::getAppendDepth() === 0) {
                static::writeBodyEnd();
            }

            if (static::$instanceCount <= 0) {
                fclose(static::$hndFile);
                static::setHasBeenInitialized(false);
                static::$hndFile = null; // this is a static class which remains even after the closing of the object
            } else {
                fflush(static::$hndFile);
            }
        }
    }

    public function __destruct()
    {
        static::close();
    }
}

