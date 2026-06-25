<?php
/**
 * 测试运行器 - 统一执行所有单元测试
 */

$testFiles = [
    'test_function.php',
    'test_services.php',
];

$totalPass = 0;
$totalFail = 0;

echo "=" . str_repeat("=", 78) . "\n";
echo "                    测试运行器 - 全部单元测试\n";
echo "=" . str_repeat("=", 78) . "\n\n";

foreach ($testFiles as $file) {
    echo "▶ 运行测试: $file\n";
    echo "-" . str_repeat("-", 78) . "\n";
    
    ob_start();
    $exitCode = 0;
    passthru("php $file", $exitCode);
    $output = ob_get_clean();
    
    echo $output;
    
    if (preg_match('/测试结果:\s*(\d+)\s+PASS\s*\/\s*(\d+)\s+FAIL/', $output, $matches)) {
        $totalPass += (int)$matches[1];
        $totalFail += (int)$matches[2];
    }
    
    echo "\n";
}

echo "=" . str_repeat("=", 78) . "\n";
echo sprintf("                    总计: %d PASS / %d FAIL\n", $totalPass, $totalFail);
echo "=" . str_repeat("=", 78) . "\n";

if ($totalFail > 0) {
    exit(1);
}
exit(0);
?>