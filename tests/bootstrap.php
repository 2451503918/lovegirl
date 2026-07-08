<?php
/**
 * PHPUnit测试引导文件
 * 设置测试环境和必要的模拟
 */

// 设置测试环境
define('TESTING', true);
define('ROOT_PATH', dirname(__DIR__));

// 启动session（用于CSRF测试）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 模拟服务器变量
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test Browser';
$_SERVER['REQUEST_METHOD'] = 'GET';

// 加载函数文件
require_once ROOT_PATH . '/admin/Function.php';

// 定义测试辅助函数
function test_reset_session() {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function test_mock_post($data) {
    $_POST = $data;
    $_SERVER['REQUEST_METHOD'] = 'POST';
}

function test_mock_get($data) {
    $_GET = $data;
    $_SERVER['REQUEST_METHOD'] = 'GET';
}

function test_cleanup() {
    $_POST = [];
    $_GET = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
}