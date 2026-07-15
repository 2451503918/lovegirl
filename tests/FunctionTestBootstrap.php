<?php
/**
 * Bootstrap helper for tests that include admin/Function.php.
 *
 * `admin/Function.php` calls session_start() at module load time. In CLI
 * mode session_start() emits a warning if session.save_path is unwritable
 * and pollutes the test output. We set a writable save path, suppress
 * notices, and pre-seed a session id so a real session file is created.
 *
 * The file is intentionally idempotent: including it twice has no effect
 * beyond the first include, because admin/Function.php is required
 * exactly once.
 */

error_reporting(E_ERROR | E_PARSE);

@ini_set('session.save_path', sys_get_temp_dir());
@ini_set('session.use_cookies', '0');
@ini_set('session.use_only_cookies', '0');

if (PHP_SAPI === 'cli' && session_status() === PHP_SESSION_NONE) {
    @session_id('likegirl-tests');
    @ob_start();
    @session_start();
    @ob_end_clean();
}

require_once __DIR__ . '/../admin/Function.php';
