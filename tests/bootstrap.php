<?php
/**
 * PHPUnit bootstrap for Like-Girl regression tests.
 *
 * Many service scripts call header() and include ../admin/connect.php
 * which expects a configured database. We pre-declare globals service
 * code expects and rely on PHPUnit's per-test process isolation to
 * keep state clean.
 *
 * Since this project has no composer autoloader configured, we wire one
 * up manually for the test namespace.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'LG\\Tests\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$_SERVER['HTTP_ORIGIN'] = $_SERVER['HTTP_ORIGIN'] ?? '';

// Force the "no DB" branch in service code.
$connect = null;
$conn = null;
