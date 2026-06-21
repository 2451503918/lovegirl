<?php
/**
 * Child harness - run in a separate PHP process by the test runner so
 * that production scripts can safely call `exit;` without killing the
 * runner itself.
 *
 * Args (CLI):
 *   1: absolute path of the script to include
 *   2: query string (decoded into $_GET) - e.g. action=like&type=article
 *   3: JSON blob for $_POST                       - e.g. {"name":"x"}
 *   4: HTTP_ORIGIN                                - e.g. https://example.com
 *
 * The harness writes the produced body on stdout and exits 0. Any stderr
 * from the production script is allowed to leak.
 */

declare(strict_types=1);

ini_set('session.save_path', sys_get_temp_dir());
error_reporting(E_ERROR | E_PARSE); // hide E_WARNING noise from production scripts
ini_set('display_errors', '0');

$target   = $argv[1] ?? '';
$query    = $argv[2] ?? '';
$postJson = $argv[3] ?? '';
$origin   = $argv[4] ?? '';

if ($target === '' || !is_file($target)) {
    fwrite(STDERR, "harness: missing or invalid target\n");
    exit(2);
}

parse_str($query, $_GET);
$_REQUEST = array_merge($_POST ?? [], $_GET);

if ($postJson !== '') {
    $decoded = json_decode($postJson, true);
    if (is_array($decoded)) {
        $_POST = $decoded;
        $_REQUEST = array_merge($_REQUEST, $decoded);
    }
}

$_SERVER['HTTP_HOST']      = $argv[5] ?? 'localhost';
$_SERVER['REQUEST_METHOD'] = $argv[6] ?? 'GET';
$_SERVER['REMOTE_ADDR']    = $argv[7] ?? '127.0.0.1';
$_SERVER['HTTP_ORIGIN']    = $origin;
$_SERVER['PHP_SELF']       = '/' . basename($target);

if (!headers_sent()) {
    // Make the harness resilient to the production script's header() calls
    // by turning output_buffering on and clearing any headers it sets.
    ini_set('output_buffering', '1');
    ob_start();
}

try {
    include $target;
} catch (Throwable $e) {
    fwrite(STDERR, "harness: target threw: " . $e->getMessage() . "\n");
    exit(3);
}

exit(0);
