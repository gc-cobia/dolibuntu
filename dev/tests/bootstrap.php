<?php
/*
 * Bootstrap of the unit tests (dev/tests/Unit/, run by dev/checks/tests.sh).
 *
 * Tests run without Dolibarr. This file defines only the minimum that Dolibarr code commonly expects:
 * DOL_DOCUMENT_ROOT (pointing to the Dolibarr sources of dev/dolibarr/htdocs), the log level constants and a no-op
 * dol_syslog(). It loads nothing: each test file requires the file it tests.
 */

declare(strict_types=1);

define('DOL_DOCUMENT_ROOT', dirname(__DIR__) . '/dolibarr/htdocs');

foreach (['LOG_ERR' => 3, 'LOG_WARNING' => 4, 'LOG_INFO' => 6, 'LOG_DEBUG' => 7] as $name => $value) {
    defined($name) || define($name, $value);
}

if (!function_exists('dol_syslog')) {
    function dol_syslog($message, $level = LOG_INFO): void {}
}
