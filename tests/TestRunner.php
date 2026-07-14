<?php
/**
 * Lightweight PHP Test Runner
 * Minimal dependency-free testing framework for utility function tests
 */

class TestRunner
{
    private $passed = 0;
    private $failed = 0;
    private $skipped = 0;
    private $results = [];
    private $startTime;

    public function __construct()
    {
        $this->startTime = microtime(true);
    }

    public function run(string $testFile): void
    {
        $className = $this->extractClassName($testFile);
        if ($className === null) {
            echo "Warning: Could not find test class in $testFile\n";
            return;
        }

        require_once $testFile;

        if (!class_exists($className)) {
            echo "Warning: Class $className not found in $testFile\n";
            return;
        }

        $test = new $className();
        $methods = get_class_methods($test);
        $testMethods = array_filter($methods, fn($m) => str_starts_with($m, 'test'));

        echo "\n=== $className ===\n";

        foreach ($testMethods as $method) {
            $this->runTest($test, $method);
        }
    }

    private function runTest(object $test, string $method): void
    {
        $testName = $this->formatTestName($method);
        try {
            if (method_exists($test, 'setUp')) {
                $test->setUp();
            }

            $test->$method();
            $this->passed++;
            $this->results[] = ['type' => 'pass', 'name' => $testName];
            echo "  ✓ $testName\n";
        } catch (TestSkippedException $e) {
            $this->skipped++;
            $this->results[] = ['type' => 'skip', 'name' => $testName, 'reason' => $e->getMessage()];
            echo "  - $testName (skipped: {$e->getMessage()})\n";
        } catch (Throwable $e) {
            $this->failed++;
            $this->results[] = ['type' => 'fail', 'name' => $testName, 'error' => $e->getMessage()];
            echo "  ✗ $testName\n";
            echo "    " . get_class($e) . ": " . $e->getMessage() . "\n";
            echo "    File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
        } finally {
            if (method_exists($test, 'tearDown')) {
                try { $test->tearDown(); } catch (Throwable $_) {}
            }
        }
    }

    private function extractClassName(string $file): ?string
    {
        $content = file_get_contents($file);
        if (preg_match('/class\s+(\w+Test)\s+/', $content, $m)) {
            return $m[1];
        }
        return null;
    }

    private function formatTestName(string $method): string
    {
        $name = substr($method, 4);
        $name = preg_replace('/([A-Z])/', ' $1', $name);
        return lcfirst(trim($name));
    }

    public function printSummary(): void
    {
        $elapsed = round(microtime(true) - $this->startTime, 3);
        $total = $this->passed + $this->failed + $this->skipped;

        echo "\n\n=== Test Summary ===\n";
        echo "Total:   $total\n";
        echo "Passed:  {$this->passed}\n";
        echo "Failed:  {$this->failed}\n";
        echo "Skipped: {$this->skipped}\n";
        echo "Time:    {$elapsed}s\n";

        if ($this->failed > 0) {
            echo "\n--- Failed Tests ---\n";
            foreach ($this->results as $r) {
                if ($r['type'] === 'fail') {
                    echo "  ✗ {$r['name']}\n";
                }
            }
        }

        echo "\n" . ($this->failed === 0 ? "ALL TESTS PASSED" : "SOME TESTS FAILED") . "\n";
    }

    public function getExitCode(): int
    {
        return $this->failed === 0 ? 0 : 1;
    }
}

class TestSkippedException extends Exception {}

function assertTrue(bool $condition, string $message = ''): void
{
    if (!$condition) {
        throw new AssertionError($message ?: 'Failed asserting that true is true');
    }
}

function assertFalse(bool $condition, string $message = ''): void
{
    if ($condition) {
        throw new AssertionError($message ?: 'Failed asserting that false is false');
    }
}

function assertEquals($expected, $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $expectedStr = var_export($expected, true);
        $actualStr = var_export($actual, true);
        throw new AssertionError($message ?: "Failed asserting that $actualStr equals $expectedStr");
    }
}

function assertSame($expected, $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $expectedStr = var_export($expected, true);
        $actualStr = var_export($actual, true);
        throw new AssertionError($message ?: "Failed asserting that $actualStr is identical to $expectedStr");
    }
}

function assertNull($actual, string $message = ''): void
{
    if ($actual !== null) {
        $actualStr = var_export($actual, true);
        throw new AssertionError($message ?: "Failed asserting that $actualStr is null");
    }
}

function assertNotNull($actual, string $message = ''): void
{
    if ($actual === null) {
        throw new AssertionError($message ?: 'Failed asserting that value is not null');
    }
}

function assertNotEmpty($actual, string $message = ''): void
{
    if (empty($actual)) {
        throw new AssertionError($message ?: 'Failed asserting that value is not empty');
    }
}

function assertEmpty($actual, string $message = ''): void
{
    if (!empty($actual)) {
        $actualStr = var_export($actual, true);
        throw new AssertionError($message ?: "Failed asserting that $actualStr is empty");
    }
}

function assertStringContainsString(string $needle, string $haystack, string $message = ''): void
{
    if (strpos($haystack, $needle) === false) {
        throw new AssertionError($message ?: "Failed asserting that string contains \"$needle\"");
    }
}

function assertMatchesRegularExpression(string $pattern, string $string, string $message = ''): void
{
    if (!preg_match($pattern, $string)) {
        throw new AssertionError($message ?: "Failed asserting that string matches pattern $pattern");
    }
}

function assertGreaterThan($expected, $actual, string $message = ''): void
{
    if ($actual <= $expected) {
        throw new AssertionError($message ?: "Failed asserting that $actual is greater than $expected");
    }
}

function assertLessThan($expected, $actual, string $message = ''): void
{
    if ($actual >= $expected) {
        throw new AssertionError($message ?: "Failed asserting that $actual is less than $expected");
    }
}

function assertCount(int $expectedCount, $haystack, string $message = ''): void
{
    $actualCount = is_countable($haystack) ? count($haystack) : -1;
    if ($actualCount !== $expectedCount) {
        throw new AssertionError($message ?: "Failed asserting that count is $expectedCount, got $actualCount");
    }
}

function skipTest(string $reason = ''): void
{
    throw new TestSkippedException($reason);
}
