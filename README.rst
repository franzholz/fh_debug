.. image:: https://shields.io/badge/TYPO3-13.4%20%7C%2014.3-orange.svg
   :alt: TYPO3 Compatibility
   :target: https://typo3.org

.. image:: https://shields.io/badge/PHP-8.2%20--%208.5-blue.svg
   :alt: PHP Compatibility
   :target: https://php.net

.. image:: https://shields.io/badge/License-GPL--2.0--or--later-green.svg
   :alt: License
   :target: https://gnu.org/licenses/old-licenses/gpl-2.0.html

========================
TYPO3 extension fh_debug
========================

:Extension key:
   fh_debug

:Package name:
   jambagecom/fh-debug

:Version:
   0.19.1

:Language:
   en

:Author:
   Franz Holzinger

:License:
   This document is published under the Open Content License
   available from https://opencontent.org

:Rendered:
   2026-12-12

:Repository:
   https://github.com/franzholz/fh_debug

:Bug Tracker:
   https://github.com/franzholz/fh_debug/issues

----

Installation Requirement
------------------------

To use the global TYPO3 ``debug()`` function with ``fh_debug``, you must overwrite
the TYPO3 Core file ``GlobalDebugFunctions.php`` with the replacement file provided
by ``fh_debug``. Depending on your TYPO3 version, the target path differs:

**TYPO3 v14:**

* Classic installation:
  Overwrite ``typo3/sysext/core/Classes/Core/GlobalDebugFunctions.php``
  with ``fh_debug/Patches/TYPO3/sysext/core/Classes/Core/GlobalDebugFunctions.php``.
* Composer installation:
  Overwrite ``vendor/typo3/cms-core/Classes/Core/GlobalDebugFunctions.php``
  with ``fh_debug/Patches/TYPO3/sysext/core/Classes/Core/GlobalDebugFunctions.php``.

**TYPO3 v13:**

* Classic installation:
  Overwrite ``typo3/sysext/core/Resources/PHP/GlobalDebugFunctions.php``
  with ``fh_debug/Patches/TYPO3/sysext/core/Resources/PHP/GlobalDebugFunctions.php``.
* Composer installation:
  Overwrite ``vendor/typo3/cms-core/Resources/PHP/GlobalDebugFunctions.php``
  with ``fh_debug/Patches/TYPO3/sysext/core/Resources/PHP/GlobalDebugFunctions.php``.

Alternatively, you can automate this in your root ``composer.json`` using
``post-install-cmd`` and ``post-autoload-dump`` scripts.
See `Defining scripts <https://getcomposer.org>`__ .

Example for TYPO3 v14 in your root ``composer.json``:

.. code-block:: JSON

   "scripts": {
       "post-autoload-dump": [
           "@php -r \"copy('vendor/jambagecom/fh-debug/Patches/TYPO3/sysext/core/Classes/Core/GlobalDebugFunctions.php', 'vendor/typo3/cms-core/Classes/Core/GlobalDebugFunctions.php');\""
       ]
   }

This brings back the former methods ``debugBegin`` and ``debugEnd`` into the TYPO3 Core
and routes all ``debug()`` calls to ``fh_debug`` when the extension is active.

Alternatively, you can call ``fhdebug()``, ``fhdebugBegin()``, and ``fhdebugEnd()``
directly in your PHP code without replacing any TYPO3 Core file (requires ``fh_debug``
to be installed).


What it does
------------

Use this extension to generate debug output files for the PHP code of
TYPO3 and TYPO3 extensions in the Front End or Back End if they have PHP
debug statements. Consider to also install **debug_mysql_db** if you
want to debug the generated SQL queries or track down the PHP errors in
the table **sys_log** or the Developer traces written to the TYPO3
function **devLog**.

The debug output is written to an HTML file (by default
``typo3temp/debug/debug.html``). All configuration is done in the TYPO3 backend
under *Admin Tools -> Settings -> Extension Configuration* for ``fh_debug``.
You can customize the appearance of the output via the CSS file
``fhdebug.css``. If your code generates a large amount of debug output, wrap the
relevant PHP ``debug()`` calls between ``debug('B')`` and ``debug('E')`` to
temporarily activate and deactivate logging and keep the output file concise.

If you call ``debug($variable)`` without a title parameter, ``---`` will be displayed
as the default heading in the debug output.

force output
~~~~~~~~~~~~

If a ``debug('B')`` is required, but maybe not active,
then you can use the third parameter ``(group) 'F'`` to force an output.
This is a special case to produce the output no matter if ``debug('B')`` is
set to be mandatory or not.

example:
~~~~~~~~

.. code-block:: PHP

   debug('B');
   $a = 'myString';
   debug($a, '$a at position 1');
   debug('E');

No debug output will be shown on the screen. Otherwise you must
deactivate the debug output in the Install Tool / System Settings.

.. code-block:: PHP

   $a = 'myString2';
   debug($a, '$a at position 1', 'F');

The debug output will always be shown.


News
----

* **Version 0.19.0:** Added full support for **TYPO3 v14.3** and **PHP 8.2–8.5**.
  Dropped support for TYPO3 v12. Updated the Core ``GlobalDebugFunctions.php``
  replacement path for TYPO3 v14 (``Classes/Core/GlobalDebugFunctions.php``),
  migrated package activation handling to PSR-14 events, updated Doctrine DBAL 4
  exception handling, and added ``---`` as default title when ``debug()`` is called
  without a title.
* **Version 0.15.0:** The global error object is initialized automatically if it is not
  existent. This allows inserting ``debug()`` calls almost everywhere in the TYPO3
  backend even before the Middleware is dispatched.

Configuration
-------------

Just enter any invalid IP address in ``config/system/settings.php`` (or in the
Install Tool / Settings module):

.. code-block:: PHP

   'SYS' => [
       'devIPmask' => '1.1.1.1',
   ],

The Extension Configuration of ``fh_debug`` (*Admin Tools -> Settings ->
Extension Configuration*) will be added to the ``devIPmask`` of TYPO3:
``IPADDRESS = 34.22.11.12``. Your current client IP address is shown in the
Extension Configuration view of ``fh_debug`` directly below the ``IPADDRESS``
field.

If your provider has IPv6 activated, enter your IP address in IPv6 format. For
local development, use ``::1,127.0.0.1``—or simply enter ``*`` if you are using
Docker/DDEV (where requests originate from internal container networks) or want
to allow all IP addresses temporarily.

By default, the debug output is written to ``typo3temp/debug/debug.html`` and can
be viewed in your browser at ``https://example.com/typo3temp/debug/debug.html``.
The target directory is created automatically when the first debug output is
written.


.. _example-1:

example:
~~~~~~~~

   Enter your current IP address ``11.12.13.14`` if you want to debug this
   client's actions.

config/system/settings.php:
~~~~~~~~~~~~~~~~~~~~~~~~~~~

Use the ``fh_debug`` error handler in order to get debug messages of all
exceptions. Add these lines into your file ``config/system/settings.php``
(formerly ``typo3conf/LocalConfiguration.php``):

.. code-block:: PHP

   'SYS' => [
       'displayErrors' => '2',
       'errorHandler' => \JambageCom\FhDebug\Hooks\ErrorHandler::class,
   ],

You can show more debug info and a backtrace with the TYPO3 error
message **Oops, an error occurred!**. This is activated by default:
``OOPS_AN_ERROR_OCCURRED = 1``. This will also add a detailed debug output to
the debug file.

To get the debug output for “Oops, an error occurred!” you must set
this configuration in the Install Tool / System Settings or ``config/system/settings.php``:

.. code-block:: PHP

   'SYS' => [
       'productionExceptionHandler' => \JambageCom\FhDebug\Hooks\CoreProductionExceptionHandler::class,
   ],

Remove these settings before you uninstall ``fh_debug``. Otherwise you will
get a PHP fatal error:

.. code-block:: text

   PHP Fatal error: Uncaught Error: Class
   "JambageCom\FhDebug\Hooks\CoreProductionExceptionHandler" not found

The default TYPO3 setting is:

.. code-block:: PHP

   'SYS' => [
       'productionExceptionHandler' => \TYPO3\CMS\Core\Error\ProductionExceptionHandler::class,
   ],


.. _example-2:

example:
~~~~~~~~

.. code-block:: PHP

   use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
   use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
   use TYPO3\CMS\Core\Utility\GeneralUtility;

   use JambageCom\FhDebug\Utility\DebugFunctions;

   if (ExtensionManagementUtility::isLoaded('fh_debug')) {
       // some configuration:
       DebugFunctions::setErrorLogFile(''); // necessary if you use the error_log file
       // if you use the debug HTML file:
       DebugFunctions::setDebugFile('typo3temp/debug/debug.html');

       DebugFunctions::setDebugBegin(false);
       DebugFunctions::setRecursiveDepth(12);
       DebugFunctions::setTraceDepth(12);
       DebugFunctions::setAppendDepth(0);
       DebugFunctions::setTypo3Mode('ALL');
       DebugFunctions::setActive(true);
       $errorText = '';
       DebugFunctions::initFile($errorText);
   }

   $extConf = GeneralUtility::makeInstance(ExtensionConfiguration::class)->get('fh_debug');
   DebugFunctions::debug($extConf, '$extConf');


If you use the file **ext_localconf.php** or early TYPO3 core bootstrap files,
the extension ``fh_debug`` might not have been initialized yet. Therefore you
can initialize and call ``DebugFunctions`` directly via its full namespace:

.. _example-3:

example:
~~~~~~~~

.. code-block:: PHP

   use JambageCom\FhDebug\Utility\DebugFunctions;

   DebugFunctions::init();
   DebugFunctions::setErrorLogFile('');
   DebugFunctions::setDebugFile('typo3temp/debug/debug.html');

   debug($tmp, 'variable before fh_debug has been started yet.');

debug begin and end
-------------------

There are 2 control commands available to begin and to end the
generation of debug output: ``debug('B')`` and ``debug('E')``.

debug-begin and debug-end:
~~~~~~~~~~~~~~~~~~~~~~~~~~

.. _example-4:

example:
~~~~~~~~

.. code-block:: PHP

   debug('B'); // begin debugging
   debug($myVariable, 'my variable');
   debug('E'); // end debugging

debug object with private members
---------------------------------

Use the class ``\JambageCom\FhDebug\Utility\DebugFunctions::getApi`` method ``object2array``
to convert an object into an array. Then it will be possible to access the formerly private member variables. This is needed for large objects in order to generate less output.

.. code-block:: PHP

   // only for Debug START:
   $debugApi = \JambageCom\FhDebug\Utility\DebugFunctions::getApi();
   $queryArray = $debugApi->object2array($query);
   debug($queryArray['container'], '$queryArray[\'container\'] search Pos 1');
   // only for Debug END:


Error
-----

If ``fh_debug`` does not work, then there is probably the case where
``fh_debug`` has not been activated yet. You can use PHP error logging as an
alternative.

example PHP error_log:
~~~~~~~~~~~~~~~~~~~~~~

.. code-block:: PHP

   use JambageCom\FhDebug\Utility\DebugFunctions;

   error_log('mymethod Position 2 $variableName: ' . print_r($variableName, true) . PHP_EOL, 3, '/var/www/html/fileadmin/phpDebugErrorLog.txt');
   error_log('printVariable $header: ' . $header . PHP_EOL, 3, DebugFunctions::getErrorLogFilename());
   error_log('printVariable $variable: ' . substr((string)json_encode($variable), 0, 120) . PHP_EOL, 3, DebugFunctions::getErrorLogFilename());

Use your own path as the last parameter of the above method ``error_log`` or use the method
``getErrorLogFilename`` to use the error filename set in the extension configuration.
Use ``json_encode`` to avoid a **PHP Fatal error: Allowed memory size of 268435456 bytes exhausted.** error.


Troubleshooting
---------------

If nothing is displayed when opening ``https://example.com/typo3temp/debug/debug.html``
in your browser, check the settings in the Extension Configuration module:

* Verify the path configured in ``DEBUGFILE`` (default: ``typo3temp/debug/debug.html``).
  Note that storing the debug file inside ``fileadmin/`` may prevent CSS styling
  from loading due to TYPO3's default Content Security Policy (CSP) headers.
* In the field for client browser IP addresses (``IPADDRESS``), you can
  temporarily enter an asterisk ``*`` so that every client IP address generates
  debug output.

By default, the directory ``typo3temp/debug/`` is created automatically during
extension setup or activation. However, if you clear temporary files via the
TYPO3 Maintenance module (*Remove temporary files*), this directory will be
removed. In that case, recreate the directory ``typo3temp/debug/`` (or re-run
``vendor/bin/typo3 extension:setup``) before triggering new debug output.


Improvements
------------

Please check or comment on the related TYPO3 Core Forge issues:
`add a control function for debugging <https://forge.typo3.org/issues/23899>`__ and
`enhanced debug methods <https://forge.typo3.org/issues/86220>`__.

Global functions can only be implemented directly in the TYPO3 Core (or via replacement files).


ToDO
----

Program a TYPO3 patch extension which automatically applies or verifies TYPO3 Core replacement files.
