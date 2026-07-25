<?php
/**
 * Test Runner - executes all PHP unit tests
 * Usage: php tests/run_tests.php
 */

require_once __DIR__ . '/TestCase.php';

$runner = new TestRunner();

echo "\033[1m============================================\033[0m\n";
echo "\033[1m  LG-NewUi Test Gap Analysis - Test Suite\033[0m\n";
echo "\033[1m============================================\033[0m\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "Test Directory: " . __DIR__ . "\n";

$runner->runDirectory(__DIR__);

$allPassed = $runner->printSummary();

exit($allPassed ? 0 : 1);
