<?php
/**
 * Lightweight PHP Test Framework (no external dependencies)
 * Follows xUnit-style assertions and test discovery
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

class TestCase {
    protected $passed = 0;
    protected $failed = 0;
    protected $errors = [];
    protected $currentTest = '';

    public function run() {
        $methods = get_class_methods($this);
        foreach ($methods as $method) {
            if (strpos($method, 'test') === 0) {
                $this->currentTest = $method;
                try {
                    $this->setUp();
                    $this->$method();
                    $this->tearDown();
                    $this->passed++;
                    echo "  \033[32m✓\033[0m $method\n";
                } catch (TestAssertionError $e) {
                    $this->failed++;
                    $this->errors[] = [$method => $e->getMessage()];
                    echo "  \033[31m✗\033[0m $method\n";
                    echo "    \033[31m" . $e->getMessage() . "\033[0m\n";
                } catch (Throwable $e) {
                    $this->failed++;
                    $this->errors[] = [$method => 'Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()];
                    echo "  \033[31m✗\033[0m $method (Exception)\n";
                    echo "    \033[31m" . $e->getMessage() . "\033[0m\n";
                }
            }
        }
        return [$this->passed, $this->failed, $this->errors];
    }

    protected function setUp() {}
    protected function tearDown() {}

    protected function assertEqual($expected, $actual, $msg = '') {
        if ($expected !== $actual) {
            $info = $msg ?: "Expected " . var_export($expected, true) . " but got " . var_export($actual, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertNotEqual($expected, $actual, $msg = '') {
        if ($expected === $actual) {
            $info = $msg ?: "Expected value should not equal " . var_export($expected, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertTrue($condition, $msg = '') {
        if ($condition !== true) {
            $info = $msg ?: "Expected true but got " . var_export($condition, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertFalse($condition, $msg = '') {
        if ($condition !== false) {
            $info = $msg ?: "Expected false but got " . var_export($condition, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertNull($actual, $msg = '') {
        if ($actual !== null) {
            $info = $msg ?: "Expected null but got " . var_export($actual, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertNotNull($actual, $msg = '') {
        if ($actual === null) {
            $info = $msg ?: "Expected not null";
            throw new TestAssertionError($info);
        }
    }

    protected function assertNotEmpty($actual, $msg = '') {
        if (empty($actual)) {
            $info = $msg ?: "Expected not empty value";
            throw new TestAssertionError($info);
        }
    }

    protected function assertEmpty($actual, $msg = '') {
        if (!empty($actual)) {
            $info = $msg ?: "Expected empty but got " . var_export($actual, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertContains($needle, $haystack, $msg = '') {
        if (is_array($haystack)) {
            $found = in_array($needle, $haystack, true);
        } else {
            $found = strpos($haystack, $needle) !== false;
        }
        if (!$found) {
            $info = $msg ?: "Expected to contain " . var_export($needle, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertNotContains($needle, $haystack, $msg = '') {
        if (is_array($haystack)) {
            $found = in_array($needle, $haystack, true);
        } else {
            $found = strpos($haystack, $needle) !== false;
        }
        if ($found) {
            $info = $msg ?: "Expected NOT to contain " . var_export($needle, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertMatches($pattern, $string, $msg = '') {
        if (!preg_match($pattern, $string)) {
            $info = $msg ?: "Expected string to match pattern $pattern";
            throw new TestAssertionError($info);
        }
    }

    protected function assertIsArray($actual, $msg = '') {
        if (!is_array($actual)) {
            $info = $msg ?: "Expected array but got " . gettype($actual);
            throw new TestAssertionError($info);
        }
    }

    protected function assertIsString($actual, $msg = '') {
        if (!is_string($actual)) {
            $info = $msg ?: "Expected string but got " . gettype($actual);
            throw new TestAssertionError($info);
        }
    }

    protected function assertIsInt($actual, $msg = '') {
        if (!is_int($actual)) {
            $info = $msg ?: "Expected int but got " . gettype($actual);
            throw new TestAssertionError($info);
        }
    }

    protected function assertNumeric($actual, $msg = '') {
        if (!is_numeric($actual)) {
            $info = $msg ?: "Expected numeric but got " . var_export($actual, true);
            throw new TestAssertionError($info);
        }
    }

    protected function assertGreaterThan($min, $actual, $msg = '') {
        if ($actual <= $min) {
            $info = $msg ?: "Expected > $min but got $actual";
            throw new TestAssertionError($info);
        }
    }

    protected function assertLessThan($max, $actual, $msg = '') {
        if ($actual >= $max) {
            $info = $msg ?: "Expected < $max but got $actual";
            throw new TestAssertionError($info);
        }
    }

    protected function assertBetween($min, $max, $actual, $msg = '') {
        if ($actual < $min || $actual > $max) {
            $info = $msg ?: "Expected between [$min, $max] but got $actual";
            throw new TestAssertionError($info);
        }
    }

    protected function assertGreaterThanOrEqual($min, $actual, $msg = '') {
        if ($actual < $min) {
            $info = $msg ?: "Expected >= $min but got $actual";
            throw new TestAssertionError($info);
        }
    }
}

class TestAssertionError extends Exception {}

class TestRunner {
    private $totalPassed = 0;
    private $totalFailed = 0;
    private $allErrors = [];

    public function runTestFile($file) {
        $className = $this->deriveClassName($file);
        require_once $file;
        if (!class_exists($className)) {
            echo "\n\033[33mWarning:\033[0m Test class $className not found in $file\n";
            return;
        }
        echo "\n\033[1m=== $className ===\033[0m\n";
        $test = new $className();
        list($passed, $failed, $errors) = $test->run();
        $this->totalPassed += $passed;
        $this->totalFailed += $failed;
        $this->allErrors = array_merge($this->allErrors, $errors);
    }

    private function deriveClassName($file) {
        $base = basename($file, '.php');
        return $base;
    }

    public function runDirectory($dir) {
        $files = glob($dir . '/*Test.php');
        if (empty($files)) {
            echo "No test files found in $dir\n";
            return;
        }
        foreach ($files as $file) {
            $this->runTestFile($file);
        }
    }

    public function printSummary() {
        $total = $this->totalPassed + $this->totalFailed;
        echo "\n" . str_repeat('=', 50) . "\n";
        echo "Test Summary: $total tests total\n";
        echo "  \033[32mPassed: $this->totalPassed\033[0m\n";
        if ($this->totalFailed > 0) {
            echo "  \033[31mFailed: $this->totalFailed\033[0m\n";
            foreach ($this->allErrors as $idx => $errMap) {
                foreach ($errMap as $test => $msg) {
                    echo "\n  [" . ($idx + 1) . "] $test:\n     $msg\n";
                }
            }
        } else {
            echo "  \033[32mAll tests passed!\033[0m\n";
        }
        echo str_repeat('=', 50) . "\n";
        return $this->totalFailed === 0;
    }
}
