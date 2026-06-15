<?php
/**
 * Minimal test helpers for the LGNewUi regression suite.
 *
 * Design goals:
 *  - Zero external dependencies (no PHPUnit, no Composer).
 *  - Deterministic: every assertion is a strict comparison unless noted.
 *  - Self-contained: each test file exits 0 on success, 1 on failure.
 *
 * Usage:
 *   require_once __DIR__ . '/_helpers.php';
 *   it('time_tran returns X for input Y', function () {
 *       assertEquals('1秒前', time_tran(time() - 1));
 *   });
 *   runTests();
 */

if (!function_exists('it')) {
    /**
     * Register a named test case.  No-op if a previous test has already failed.
     */
    function it(string $name, callable $fn): void
    {
        global $__LG_TESTS, $__LG_FAILURES;
        if ($__LG_FAILURES > 0) {
            return; // short-circuit remaining tests after first failure
        }
        try {
            $fn();
            $__LG_TESTS['passed']++;
            fwrite(STDOUT, "  \xE2\x9C\x93 $name\n");
        } catch (Throwable $e) {
            $__LG_TESTS['failed']++;
            $__LG_FAILURES++;
            fwrite(STDOUT, "  \xE2\x9C\x97 $name\n");
            fwrite(STDOUT, "      " . $e->getMessage() . "\n");
        }
    }
}

if (!function_exists('assertEquals')) {
    function assertEquals($expected, $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            $exp = is_scalar($expected) ? var_export($expected, true) : print_r($expected, true);
            $act = is_scalar($actual) ? var_export($actual, true) : print_r($actual, true);
            throw new RuntimeException(($msg ? $msg . ' | ' : '') . "expected $exp, got $act");
        }
    }
}

if (!function_exists('assertTrue')) {
    function assertTrue($actual, string $msg = ''): void
    {
        if ($actual !== true) {
            throw new RuntimeException(($msg ? $msg . ' | ' : '') . 'expected true, got ' . var_export($actual, true));
        }
    }
}

if (!function_exists('assertFalse')) {
    function assertFalse($actual, string $msg = ''): void
    {
        if ($actual !== false) {
            throw new RuntimeException(($msg ? $msg . ' | ' : '') . 'expected false, got ' . var_export($actual, true));
        }
    }
}

if (!function_exists('assertNear')) {
    /**
     * Float comparison with tolerance.  Useful for Haversine distance.
     */
    function assertNear(float $expected, float $actual, float $tolerance = 0.5, string $msg = ''): void
    {
        if (abs($expected - $actual) > $tolerance) {
            throw new RuntimeException(sprintf(
                '%sexpected %s +/- %s, got %s',
                $msg ? $msg . ' | ' : '',
                $expected,
                $tolerance,
                $actual
            ));
        }
    }
}

if (!function_exists('runTests')) {
    /**
     * Emit summary and exit with proper status code.
     */
    function runTests(): void
    {
        global $__LG_TESTS, $__LG_FAILURES;
        $passed = $__LG_TESTS['passed'] ?? 0;
        $failed = $__LG_TESTS['failed'] ?? 0;
        $total = $passed + $failed;
        fwrite(STDOUT, sprintf("\n%d assertions: %d passed, %d failed\n", $total, $passed, $failed));
        exit($failed > 0 ? 1 : 0);
    }
}

if (!isset($__LG_TESTS)) {
    $__LG_TESTS = ['passed' => 0, 'failed' => 0];
}
if (!isset($__LG_FAILURES)) {
    $__LG_FAILURES = 0;
}
