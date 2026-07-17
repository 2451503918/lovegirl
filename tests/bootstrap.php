<?php
/**
 * 测试引导文件
 * 设置测试环境和辅助函数
 */

// 设置测试环境
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 0);

// 定义测试常量（仅定义一次）
if (!defined('TEST_DIR')) {
    define('TEST_DIR', __DIR__);
}
if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__));
}

// 模拟session（仅启动一次）
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// 简单的测试框架
class TestRunner {
    private static $passed = 0;
    private static $failed = 0;
    private static $errors = [];

    public static function assertTrue($condition, $message = '') {
        if ($condition === true) {
            self::$passed++;
            return true;
        } else {
            self::$failed++;
            self::$errors[] = "Assertion failed: {$message}";
            return false;
        }
    }

    public static function assertFalse($condition, $message = '') {
        return self::assertTrue($condition === false, $message ?: 'Expected false');
    }

    public static function assertEquals($expected, $actual, $message = '') {
        $result = $expected === $actual;
        if ($result) {
            self::$passed++;
        } else {
            self::$failed++;
            $msg = $message ?: "Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true);
            self::$errors[] = $msg;
        }
        return $result;
    }

    public static function assertNotEmpty($value, $message = '') {
        return self::assertTrue(!empty($value), $message ?: 'Value should not be empty');
    }

    public static function assertEmpty($value, $message = '') {
        return self::assertTrue(empty($value), $message ?: 'Value should be empty');
    }

    public static function assertMatchesRegex($pattern, $subject, $message = '') {
        $result = preg_match($pattern, $subject) === 1;
        if ($result) {
            self::$passed++;
        } else {
            self::$failed++;
            self::$errors[] = $message ?: "String '{$subject}' does not match pattern '{$pattern}'";
        }
        return $result;
    }

    public static function getResults() {
        return [
            'passed' => self::$passed,
            'failed' => self::$failed,
            'errors' => self::$errors
        ];
    }

    public static function printResults($testName) {
        $results = self::getResults();
        echo "\n{$testName} Results:\n";
        echo "  Passed: {$results['passed']}\n";
        echo "  Failed: {$results['failed']}\n";
        
        if (!empty($results['errors'])) {
            echo "\nErrors:\n";
            foreach ($results['errors'] as $error) {
                echo "  - {$error}\n";
            }
        }
        
        return $results['failed'] === 0;
    }
}

// HTTP请求测试辅助函数
function makeHttpRequest($url, $method = 'GET', $data = [], $headers = []) {
    $ch = curl_init();
    
    $options = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HEADER => false,
    ];
    
    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = $data;
    }
    
    if (!empty($headers)) {
        $options[CURLOPT_HTTPHEADER] = $headers;
    }
    
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'body' => $response
    ];
}