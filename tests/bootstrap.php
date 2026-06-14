<?php
/**
 * PHPUnit bootstrap.
 *
 * Loads Composer autoloader and configures a writable session for the
 * CSRF token tests in admin/Function.php.
 */

// Configure session before any autoloaded file (Function.php) calls
// session_start(). We point at a private temp dir so tests can wipe
// state between runs and don't pollute the system session store.
// @ is used because if a previous PHPUnit invocation in the same
// process has already started a session, session_save_path() warns.
$sessionDir = sys_get_temp_dir() . '/lgnewui-test-sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0700, true);
}
@session_save_path($sessionDir);

// Locate Composer autoloader whether tests are run from the project root
// or from a CI runner that pre-installed dependencies.
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    fwrite(STDERR, "Missing vendor/autoload.php. Run `composer install` first.\n");
    exit(1);
}
require_once $autoload;

// Reset superglobals that procedural endpoints read from so tests start
// in a known state regardless of how PHPUnit was invoked.
$_GET = [];
$_POST = [];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
