<?php
/**
 * 测试运行器 - 运行所有测试套件
 * 
 * 使用方法:
 *   php tests/run_all_tests.php [--unit|--integration]
 */

declare(strict_types=1);

$runUnit = true;
$runIntegration = true;

// 解析命令行参数
if ($argc > 1) {
    $runUnit = in_array('--unit', $argv);
    $runIntegration = in_array('--integration', $argv);
    
    if (!$runUnit && !$runIntegration) {
        echo "用法: php run_all_tests.php [--unit|--integration]\n";
        echo "  --unit         仅运行单元测试\n";
        echo "  --integration  仅运行集成测试\n";
        echo "  无参数         运行所有测试\n";
        exit(1);
    }
}

echo "\n";
echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║            Like Girl 项目测试套件                             ║\n";
echo "║            自动化测试缺口分析工具                              ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

$totalTests = 0;
$totalPassed = 0;
$totalFailed = 0;
$testStartTime = microtime(true);

// ========================================
// 单元测试
// ========================================
if ($runUnit) {
    echo "┌─────────────────────────────────────────────────────────────┐\n";
    echo "│                    单元测试                                 │\n";
    echo "└─────────────────────────────────────────────────────────────┘\n\n";
    
    $unitTests = [
        'tests/FunctionTest.php',
    ];
    
    foreach ($unitTests as $testFile) {
        $testPath = __DIR__ . '/../' . $testFile;
        if (file_exists($testPath)) {
            echo "执行: {$testFile}\n";
            echo str_repeat('-', 60) . "\n";
            
            ob_start();
            require $testPath;
            $output = ob_get_clean();
            
            echo $output . "\n";
        } else {
            echo "⚠ 跳过: {$testFile} (文件不存在)\n\n";
        }
    }
}

// ========================================
// 集成测试（需要服务器）
// ========================================
if ($runIntegration) {
    echo "┌─────────────────────────────────────────────────────────────┐\n";
    echo "│                    集成测试                                 │\n";
    echo "└─────────────────────────────────────────────────────────────┘\n\n";
    
    // 检查服务器是否运行
    $serverRunning = checkServerRunning();
    
    if (!$serverRunning) {
        echo "⚠ 警告: PHP内置服务器未运行，正在启动...\n";
        $serverPid = startTestServer();
        sleep(2);
    }
    
    $integrationTests = [
        'tests/AvatarServiceTest.php',
        'tests/InteractionApiTest.php',
    ];
    
    foreach ($integrationTests as $testFile) {
        $testPath = __DIR__ . '/../' . $testFile;
        if (file_exists($testPath)) {
            echo "执行: {$testFile}\n";
            echo str_repeat('-', 60) . "\n";
            
            ob_start();
            require $testPath;
            $output = ob_get_clean();
            
            echo $output . "\n";
        } else {
            echo "⚠ 跳过: {$testFile} (文件不存在)\n\n";
        }
    }
    
    // 如果是我们启动的服务器，测试完成后关闭
    if (isset($serverPid) && $serverPid > 0) {
        stopTestServer($serverPid);
    }
}

// ========================================
// 测试总结
// ========================================
$testEndTime = microtime(true);
$duration = round($testEndTime - $testStartTime, 2);

echo "\n";
echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║                    测试执行完毕                              ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

echo "执行时间: {$duration} 秒\n\n";

// 检查服务器是否运行
function checkServerRunning(): bool
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost:8765/404.html');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode > 0;
}

// 启动测试服务器
function startTestServer(): int
{
    $documentRoot = dirname(__DIR__);
    $command = "php -S localhost:8765 -t {$documentRoot} > /dev/null 2>&1 & echo $!";
    
    $output = [];
    exec($command, $output);
    
    return intval($output[0] ?? 0);
}

// 停止测试服务器
function stopTestServer(int $pid): void
{
    if ($pid > 0) {
        exec("kill {$pid} 2>/dev/null");
    }
}