<?php
/**
 * Function.php 核心工具函数单元测试
 * 测试覆盖：checkQQ, replaceSpecialChar, escapeXSS, time_tran
 */

declare(strict_types=1);

require_once __DIR__ . '/../admin/Function.php';

/**
 * 测试 checkQQ 函数 - QQ号验证
 */
class CheckQQTest
{
    public static function run(): array
    {
        $results = [];
        
        // 有效QQ号测试
        $validCases = [
            '12345' => true,      // 5位QQ号
            '12345678' => true,   // 8位QQ号
            '10000' => true,      // 最小有效QQ号（5位，以1开头）
            '9999999999' => true, // 10位QQ号
        ];
        
        foreach ($validCases as $qq => $expected) {
            $result = checkQQ($qq);
            $passed = $result === $expected;
            $results[] = [
                'test' => "checkQQ('{$qq}') 有效QQ号",
                'expected' => $expected ? 'true' : 'false',
                'actual' => $result ? 'true' : 'false',
                'passed' => $passed
            ];
        }
        
        // 无效QQ号测试
        $invalidCases = [
            '' => false,          // 空字符串
            '1234' => false,      // 4位QQ号（太短）
            '01234' => false,     // 以0开头
            'abcde' => false,     // 非数字
            '1234a' => false,     // 包含字母
            '12 34' => false,     // 包含空格
            null => false,        // null值
        ];
        
        foreach ($invalidCases as $qq => $expected) {
            $result = checkQQ($qq);
            $passed = $result === $expected;
            $qqDisplay = $qq === null ? 'null' : "'{$qq}'";
            $results[] = [
                'test' => "checkQQ({$qqDisplay}) 无效QQ号",
                'expected' => $expected ? 'true' : 'false',
                'actual' => $result ? 'true' : 'false',
                'passed' => $passed
            ];
        }
        
        return $results;
    }
}

/**
 * 测试 replaceSpecialChar 函数 - 特殊字符过滤
 */
class ReplaceSpecialCharTest
{
    public static function run(): array
    {
        $results = [];
        
        $testCases = [
            // 基本特殊字符过滤
            "test'quote" => "testquote",
            'test"double' => 'testdouble',
            'test\\backslash' => 'testbackslash',
            'test;semicolon' => 'testsemicolon',
            'test`backtick' => 'testbacktick',
            // 多个特殊字符
            "test'\"\\`;all" => 'testall',
            // 无特殊字符
            'normal text' => 'normal text',
            // 空字符串
            '' => '',
            // 中文内容
            '测试内容' => '测试内容',
            "测试'内容" => '测试内容',
        ];
        
        foreach ($testCases as $input => $expected) {
            $result = replaceSpecialChar($input);
            $passed = $result === $expected;
            $results[] = [
                'test' => "replaceSpecialChar('{$input}')",
                'expected' => $expected,
                'actual' => $result,
                'passed' => $passed
            ];
        }
        
        return $results;
    }
}

/**
 * 测试 escapeXSS 函数 - XSS防护
 */
class EscapeXSSTest
{
    public static function run(): array
    {
        $results = [];
        
        $testCases = [
            // HTML标签转义
            '<script>alert(1)</script>' => '&lt;script&gt;alert(1)&lt;/script&gt;',
            '<img src=x onerror=alert(1)>' => '&lt;img src=x onerror=alert(1)&gt;',
            // 单双引号转义
            "test'quote" => "test&#039;quote",
            'test"double' => 'test&quot;double',
            // &符号转义
            'test&test' => 'test&amp;test',
            // 正常内容
            'normal text' => 'normal text',
            // 中文内容
            '测试内容' => '测试内容',
            // 空字符串
            '' => '',
        ];
        
        foreach ($testCases as $input => $expected) {
            $result = escapeXSS($input);
            $passed = $result === $expected;
            $results[] = [
                'test' => "escapeXSS('{$input}')",
                'expected' => $expected,
                'actual' => $result,
                'passed' => $passed
            ];
        }
        
        return $results;
    }
}

/**
 * 测试 time_tran 函数 - 时间转换
 */
class TimeTranTest
{
    public static function run(): array
    {
        $results = [];
        
        $now = time();
        
        // 测试各时间区间
        $testCases = [
            // 刚刚（<60秒）
            [$now - 30, '30秒前'],
            [$now - 1, '1秒前'],
            // 分钟级（<3600秒）
            [$now - 120, '2分钟前'],
            [$now - 3599, '59分钟前'],
            // 小时级（<86400秒）
            [$now - 3600, '1小时前'],
            [$now - 7200, '2小时前'],
            [$now - 86399, '23小时前'],
            // 天级（<2592000秒）
            [$now - 86400, '1天前'],
            [$now - 172800, '2天前'],
        ];
        
        foreach ($testCases as $case) {
            $input = $case[0];
            $expectedPattern = $case[1];
            $result = time_tran($input);
            $passed = $result === $expectedPattern;
            $results[] = [
                'test' => "time_tran(time() - " . ($now - $input) . ")",
                'expected' => $expectedPattern,
                'actual' => $result,
                'passed' => $passed
            ];
        }
        
        // 边界测试
        $edgeCases = [
            // 0或null值
            [0, ''],
            [null, ''],
            // 未来时间
            [$now + 3600, date('Y-m-d', $now + 3600)],
        ];
        
        foreach ($edgeCases as $case) {
            $input = $case[0];
            $expected = $case[1];
            $result = time_tran($input);
            $passed = $result === $expected;
            $inputDisplay = $input === null ? 'null' : $input;
            $results[] = [
                'test' => "time_tran({$inputDisplay}) 边界测试",
                'expected' => $expected,
                'actual' => $result,
                'passed' => $passed
            ];
        }
        
        return $results;
    }
}

/**
 * 测试 CSRF Token 生成和验证
 */
class CSRFTokenTest
{
    public static function run(): array
    {
        $results = [];
        
        // 清空session中的csrf_token
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['csrf_token']);
        
        // 测试1: 生成token
        $token1 = generateCSRFToken();
        $passed = !empty($token1) && strlen($token1) === 64; // 32字节的hex
        $results[] = [
            'test' => 'generateCSRFToken() 生成64字符token',
            'expected' => '64字符hex字符串',
            'actual' => strlen($token1) . '字符: ' . substr($token1, 0, 16) . '...',
            'passed' => $passed
        ];
        
        // 测试2: 验证正确的token
        $verified = verifyCSRFToken($token1);
        $results[] = [
            'test' => 'verifyCSRFToken(正确token)',
            'expected' => 'true',
            'actual' => $verified ? 'true' : 'false',
            'passed' => $verified === true
        ];
        
        // 测试3: 验证错误的token
        $verified = verifyCSRFToken('invalid_token_123456');
        $results[] = [
            'test' => 'verifyCSRFToken(错误token)',
            'expected' => 'false',
            'actual' => $verified ? 'true' : 'false',
            'passed' => $verified === false
        ];
        
        // 测试4: 验证空token
        $verified = verifyCSRFToken('');
        $results[] = [
            'test' => 'verifyCSRFToken(空token)',
            'expected' => 'false',
            'actual' => $verified ? 'true' : 'false',
            'passed' => $verified === false
        ];
        
        // 测试5: 多次生成token应返回相同值（同一个session）
        $token2 = generateCSRFToken();
        $results[] = [
            'test' => 'generateCSRFToken() 多次生成返回相同token',
            'expected' => $token1,
            'actual' => $token2,
            'passed' => $token1 === $token2
        ];
        
        return $results;
    }
}

/**
 * 运行所有测试
 */
function runAllTests(): array
{
    $allResults = [];
    
    echo "=== Function.php 单元测试 ===\n\n";
    
    $testClasses = [
        'CheckQQTest' => 'QQ号验证',
        'ReplaceSpecialCharTest' => '特殊字符过滤',
        'EscapeXSSTest' => 'XSS防护',
        'TimeTranTest' => '时间转换',
        'CSRFTokenTest' => 'CSRF Token',
    ];
    
    foreach ($testClasses as $className => $description) {
        echo "--- {$description} ---\n";
        $results = $className::run();
        
        foreach ($results as $result) {
            $status = $result['passed'] ? '✓ PASS' : '✗ FAIL';
            echo "  {$status}: {$result['test']}\n";
            if (!$result['passed']) {
                echo "         Expected: {$result['expected']}\n";
                echo "         Actual:   {$result['actual']}\n";
            }
            $allResults[] = $result;
        }
        echo "\n";
    }
    
    // 统计
    $total = count($allResults);
    $passed = count(array_filter($allResults, fn($r) => $r['passed']));
    $failed = $total - $passed;
    
    echo "=== 测试统计 ===\n";
    echo "总计: {$total} 个测试\n";
    echo "通过: {$passed} 个\n";
    echo "失败: {$failed} 个\n";
    echo "通过率: " . round($passed / $total * 100, 2) . "%\n";
    
    return [
        'total' => $total,
        'passed' => $passed,
        'failed' => $failed,
        'results' => $allResults
    ];
}

// 执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'] ?? '')) {
    runAllTests();
}