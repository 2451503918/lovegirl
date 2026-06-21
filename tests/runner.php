<?php
/**
 * Lightweight dependency-free test runner for the LikeGirl regression suite.
 *
 * Usage:   php tests/runner.php [TestFile.php ...]
 * Default: runs every *Test.php in this directory.
 *
 * Conventions:
 *   - Each test file declares one or more callables named `test*`.
 *   - Tests are pure functions of the global state they explicitly set up.
 *   - Assertions use the global `assert(...)` (see register_assertion_handler()).
 */

declare(strict_types=1);

ini_set('session.save_path', sys_get_temp_dir());

// ---------------------------------------------------------------------------
// Minimal assertion helpers
// ---------------------------------------------------------------------------

final class TestFailure extends AssertionError {}

function register_assertion_handler(): void
{
    // Translate PHP `assert()` warnings into thrown TestFailure so a failure
    // does not abort the whole suite - one test should not poison the others.
    set_error_handler(static function (int $errno, string $errstr, string $errfile = '', int $errline = 0): bool {
        if (str_starts_with($errstr, 'assert(): ')) {
            throw new TestFailure($errstr);
        }
        return false; // let other warnings through
    }, E_ALL);
}

function reset_globals(): void
{
    $_GET     = [];
    $_POST    = [];
    $_REQUEST = [];
    $_COOKIE  = [];
    $_FILES   = [];
    $_SERVER  = [
        'HTTP_HOST'      => 'localhost',
        'REQUEST_METHOD' => 'GET',
        'REMOTE_ADDR'    => '127.0.0.1',
        'PHP_SELF'       => '/index.php',
        'HTTP_ORIGIN'    => '',
    ];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
    }
    if (function_exists('headers_reset')) {
        // PHPUnit-style helper, not always present. Fall through silently.
    }
}

function capture_included_output(string $path, array $globals = []): string
{
    // Production scripts (interaction.php, message.php, photo-list.php, ...)
    // call `exit;` to short-circuit. We can't catch that from in-process.
    // Run the include in a child PHP process so its `exit;` only kills
    // the child, not the test runner.

    $query    = http_build_query($globals['_GET']    ?? []);
    $postJson = json_encode($globals['_POST']        ?? [], JSON_UNESCAPED_UNICODE);
    $origin   = (string) ($globals['_SERVER']['HTTP_ORIGIN'] ?? '');
    $host     = (string) ($globals['_SERVER']['HTTP_HOST']   ?? 'localhost');
    $method   = (string) ($globals['_SERVER']['REQUEST_METHOD'] ?? 'GET');
    $remote   = (string) ($globals['_SERVER']['REMOTE_ADDR']  ?? '127.0.0.1');

    $cmd = sprintf(
        '%s -d display_errors=0 -d error_reporting=0 %s %s %s %s %s %s %s %s 2>/dev/null',
        escapeshellarg(PHP_BINARY),
        escapeshellarg(__DIR__ . '/harness.php'),
        escapeshellarg($path),
        escapeshellarg($query),
        escapeshellarg($postJson),
        escapeshellarg($origin),
        escapeshellarg($host),
        escapeshellarg($method),
        escapeshellarg($remote)
    );

    $output = shell_exec($cmd);
    return (string) ($output ?? '');
}

// ---------------------------------------------------------------------------
// Discovery & execution
// ---------------------------------------------------------------------------

function discover_tests(array $argv): array
{
    if (count($argv) > 1) {
        $files = array_slice($argv, 1);
        return array_map(static fn(string $f) => realpath($f) ?: $f, $files);
    }
    $files = glob(__DIR__ . '/*Test.php') ?: [];
    sort($files);
    return $files;
}

function collect_test_functions(string $file): array
{
    $before = get_defined_functions()['user'];
    require_once $file;
    $after  = get_defined_functions()['user'];
    // Only the freshly-declared test* functions in this file count.
    $fresh = array_values(array_diff($after, $before));
    $tests = [];
    foreach ($fresh as $f) {
        if (str_starts_with($f, 'test')) {
            $tests[] = $f;
        }
    }
    sort($tests);
    return $tests;
}

// ---------------------------------------------------------------------------
// Main
// ---------------------------------------------------------------------------

register_assertion_handler();
reset_globals();

$files   = discover_tests($argv);
$pass    = 0;
$fail    = 0;
$failures = [];

foreach ($files as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "skip: $file (not a file)\n");
        continue;
    }
    $name = basename($file, '.php');
    $tests = collect_test_functions($file);
    foreach ($tests as $t) {
        reset_globals();
        try {
            $t();
            echo "  ok   $name::$t\n";
            $pass++;
        } catch (TestFailure $e) {
            echo "  FAIL $name::$t -> " . trim($e->getMessage()) . "\n";
            $fail++;
            $failures[] = "$name::$t: " . trim($e->getMessage());
        } catch (Throwable $e) {
            echo "  ERR  $name::$t -> " . get_class($e) . ': ' . $e->getMessage() . "\n";
            $fail++;
            $failures[] = "$name::$t threw " . get_class($e) . ': ' . $e->getMessage();
        }
    }
}

echo "\n";
echo "passed: $pass\n";
echo "failed: $fail\n";
exit($fail === 0 ? 0 : 1);
