<?php
/**
 * Test runner for LikeGirl regression suite.
 *
 * Discovers test files under tests/, instantiates each TestCase subclass,
 * runs the test, and prints a one-line summary plus a detailed log on
 * failure. Exits non-zero on any failure so it can be wired into CI.
 *
 * Usage:
 *   php tests/runner.php                 # run all tests
 *   php tests/runner.php tests/FooTest.php # run a single file
 */

require_once __DIR__ . '/TestCase.php';

final class TestRunner
{
    /** @var TestCase[] */
    private $tests = [];
    /** @var string[] */
    private $logs = [];

    public function add(TestCase $t): void
    {
        $this->tests[] = $t;
    }

    public function loadDir(string $dir): void
    {
        foreach (glob($dir . '/*Test.php') as $file) {
            require_once $file;
            $base = basename($file, '.php');
            if (!class_exists($base)) {
                $this->logs[] = "Could not find class $base in $file";
                continue;
            }
            $ref = new ReflectionClass($base);
            if ($ref->isAbstract()) {
                continue;
            }
            $this->add($ref->newInstance());
        }
    }

    public function run(): int
    {
        $pass = 0;
        $fail = 0;
        $totalAssertions = 0;

        // Buffer all output so PHP header() calls inside the services
        // (which run via ServiceEndpointRunner) succeed even though the
        // test runner has already printed "== LikeGirl regression ...".
        ob_start();
        echo "\n== LikeGirl regression suite ==\n";
        foreach ($this->tests as $t) {
            $name = $t->name();
            try {
                $t->run();
                $pass++;
                $totalAssertions += $t->assertionCount();
                printf("  PASS  %s  (%d assertions)\n", $name, $t->assertionCount());
            } catch (Throwable $e) {
                $fail++;
                $totalAssertions += $t->assertionCount();
                $msg = $e->getMessage();
                $this->logs[] = sprintf("FAIL %s: %s\n  at %s:%d", $name, $msg, $e->getFile(), $e->getLine());
                printf("  FAIL  %s  (%d assertions)\n", $name, $t->assertionCount());
            }
        }

        echo "\n----------------------------------------\n";
        printf("  %d passed, %d failed, %d assertions\n", $pass, $fail, $totalAssertions);
        if ($this->logs) {
            echo "\nFailures:\n";
            foreach ($this->logs as $line) {
                echo "  " . $line . "\n";
            }
        }
        echo "----------------------------------------\n";
        $captured = ob_get_clean();
        // Print the buffered output to the real stdout in one go.
        fwrite(STDOUT, $captured);
        return $fail === 0 ? 0 : 1;
    }
}

$runner = new TestRunner();
if ($argc > 1) {
    foreach (array_slice($argv, 1) as $arg) {
        if (is_file($arg)) {
            require_once $arg;
            $base = basename($arg, '.php');
            if (class_exists($base)) {
                $ref = new ReflectionClass($base);
                if (!$ref->isAbstract()) {
                    $runner->add($ref->newInstance());
                }
            }
        }
    }
} else {
    $runner->loadDir(__DIR__);
}
exit($runner->run());
