<?php
/**
 * PHPUnit 测试引导文件
 * 初始化测试环境，模拟必要的全局变量和函数
 */

// 定义测试环境常量
define('TESTING', true);

// 模拟 session
if (!isset($_SESSION)) {
    $_SESSION = [];
}

// 模拟基本服务器变量
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test Agent';

// 模拟 session_start 函数（如果尚未启动）
if (!function_exists('session_start')) {
    function session_start() {
        // 在测试环境中，我们已经在 bootstrap 中初始化了 $_SESSION
        return true;
    }
}

// 加载被测试的函数文件
require_once __DIR__ . '/../admin/Function.php';

// 辅助函数：重置测试状态
function resetTestState() {
    $_SESSION = [];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}