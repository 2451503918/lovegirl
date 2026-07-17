#!/usr/bin/env php
<?php
/**
 * 测试运行脚本
 * 运行所有测试并生成报告
 */

define('TEST_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

echo "===========================================\n";
echo "  LikeGirl Project Test Suite\n";
echo "  Running all tests...\n";
echo "===========================================\n\n";

$testFiles = [
    'FunctionTest.php',
    'LoginSecurityTest.php',
    'ApiEndpointTest.php',
    'AvatarProxyTest.php',
];

$totalPassed = 0;
$totalFailed = 0;
$testResults = [];

foreach ($testFiles as $testFile) {
    $testPath = TEST_DIR . '/' . $testFile;
    
    if (!file_exists($testPath)) {
        echo "Warning: Test file not found: {$testFile}\n";
        continue;
    }
    
    echo "\n" . str_repeat("-", 60) . "\n";
    echo "Running: {$testFile}\n";
    echo str_repeat("-", 60) . "\n";
    
    ob_start();
    include $testPath;
    $output = ob_get_clean();
    
    echo $output;
    
    // 收集统计（简化版本，实际统计在各个测试类中）
    $testResults[$testFile] = [
        'executed' => true,
        'output' => $output
    ];
}

echo "\n\n===========================================\n";
echo "  Test Suite Complete\n";
echo "===========================================\n";
echo "\nTest files executed: " . count($testResults) . "\n";
echo "\nFor detailed results, see individual test outputs above.\n";
echo "\nKey Areas Covered:\n";
echo "  - Security functions (XSS prevention, SQL injection protection)\n";
echo "  - CSRF token generation and verification\n";
echo "  - Login brute-force protection\n";
echo "  - API input validation and sanitization\n";
echo "  - Avatar proxy security and file system protection\n";
echo "  - Error handling and graceful degradation\n";
echo "\n===========================================\n";