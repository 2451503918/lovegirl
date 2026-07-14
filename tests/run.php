<?php
/**
 * Main test runner script
 * Usage: php tests/run.php
 */

require_once __DIR__ . '/TestRunner.php';

$runner = new TestRunner();

$testFiles = glob(__DIR__ . '/*Test.php');
sort($testFiles);

foreach ($testFiles as $file) {
    if (basename($file) === 'TestRunner.php') {
        continue;
    }
    $runner->run($file);
}

$runner->printSummary();
exit($runner->getExitCode());
