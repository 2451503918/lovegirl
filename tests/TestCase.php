<?php
/**
 * Minimal homegrown test framework for LikeGirl regression tests.
 *
 * This avoids introducing a heavy dependency (PHPUnit) while providing
 * familiar assert helpers, isolated per-test method invocation, and a
 * small assertion-style API that reads naturally.
 *
 * Conventions:
 *   - Each test class extends TestCase and exposes a `run()` method that
 *     calls `$this->assertX(...)` for each behavior under test.
 *   - Assertions throw AssertionFailed on failure; TestRunner converts
 *     those into a single "F" tick and logs the message.
 *   - A single TestCase may bundle many small assertions (PHPUnit-style
 *     methods are not required for our minimal scope).
 */

class AssertionFailed extends RuntimeException {}

abstract class TestCase
{
    /** @var int */
    private $assertions = 0;
    /** @var string */
    private $name = '';

    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }

    public function name(): string
    {
        if ($this->name === '') {
            $this->name = get_class($this);
        }
        return $this->name;
    }

    public function run(): void
    {
        $this->setUp();
        try {
            $this->execute();
        } finally {
            $this->tearDown();
        }
    }

    abstract protected function execute(): void;

    /* ---------- assertions ---------- */

    protected function assertTrue($v, string $msg = ''): void
    {
        $this->assertions++;
        if ($v !== true) {
            throw new AssertionFailed($msg ?: 'Expected true, got ' . var_export($v, true));
        }
    }

    protected function assertFalse($v, string $msg = ''): void
    {
        $this->assertions++;
        if ($v !== false) {
            throw new AssertionFailed($msg ?: 'Expected false, got ' . var_export($v, true));
        }
    }

    protected function assertEquals($expected, $actual, string $msg = ''): void
    {
        $this->assertions++;
        if ($expected != $actual) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected %s, got %s', var_export($expected, true), var_export($actual, true))
            );
        }
    }

    protected function assertSame($expected, $actual, string $msg = ''): void
    {
        $this->assertions++;
        if ($expected !== $actual) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected identical %s, got %s', var_export($expected, true), var_export($actual, true))
            );
        }
    }

    protected function assertNotSame($expected, $actual, string $msg = ''): void
    {
        $this->assertions++;
        if ($expected === $actual) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected %s not to be identical to actual', var_export($expected, true))
            );
        }
    }

    protected function assertNotNull($v, string $msg = ''): void
    {
        $this->assertions++;
        if ($v === null) {
            throw new AssertionFailed($msg ?: 'Expected non-null value');
        }
    }

    protected function assertNull($v, string $msg = ''): void
    {
        $this->assertions++;
        if ($v !== null) {
            throw new AssertionFailed($msg ?: 'Expected null, got ' . var_export($v, true));
        }
    }

    protected function assertIsArray($v, string $msg = ''): void
    {
        $this->assertions++;
        if (!is_array($v)) {
            throw new AssertionFailed($msg ?: 'Expected array, got ' . gettype($v));
        }
    }

    protected function assertIsString($v, string $msg = ''): void
    {
        $this->assertions++;
        if (!is_string($v)) {
            throw new AssertionFailed($msg ?: 'Expected string, got ' . gettype($v));
        }
    }

    protected function assertContains(string $needle, string $haystack, string $msg = ''): void
    {
        $this->assertions++;
        if (strpos($haystack, $needle) === false) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected substring %s in %s', var_export($needle, true), var_export($haystack, true))
            );
        }
    }

    protected function assertNotContains(string $needle, string $haystack, string $msg = ''): void
    {
        $this->assertions++;
        if (strpos($haystack, $needle) !== false) {
            throw new AssertionFailed(
                $msg ?: sprintf('Did not expect substring %s in %s', var_export($needle, true), var_export($haystack, true))
            );
        }
    }

    protected function assertGreaterThan($threshold, $actual, string $msg = ''): void
    {
        $this->assertions++;
        if (!($actual > $threshold)) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected > %s, got %s', var_export($threshold, true), var_export($actual, true))
            );
        }
    }

    protected function assertLessThanOrEqual($threshold, $actual, string $msg = ''): void
    {
        $this->assertions++;
        if (!($actual <= $threshold)) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected <= %s, got %s', var_export($threshold, true), var_export($actual, true))
            );
        }
    }

    protected function assertGreaterThanOrEqual($threshold, $actual, string $msg = ''): void
    {
        $this->assertions++;
        if (!($actual >= $threshold)) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected >= %s, got %s', var_export($threshold, true), var_export($actual, true))
            );
        }
    }

    protected function assertCount(int $expected, $value, string $msg = ''): void
    {
        $this->assertions++;
        if (!is_array($value) && !($value instanceof Countable)) {
            throw new AssertionFailed($msg ?: 'assertCount requires array or Countable');
        }
        $actual = is_array($value) ? count($value) : count($value);
        if ($actual !== $expected) {
            throw new AssertionFailed(
                $msg ?: sprintf('Expected count %d, got %d', $expected, $actual)
            );
        }
    }

    public function assertionCount(): int
    {
        return $this->assertions;
    }
}
