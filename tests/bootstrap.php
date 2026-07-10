<?php
/**
 * PHPUnit Bootstrap
 * 设置测试环境和必要的模拟
 */

// 定义测试常量
define('TESTING', true);

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', '1');

// 模拟session
if (!isset($_SESSION)) {
    $_SESSION = [];
}

// 模拟基本环境变量
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test Browser';

// 加载Function.php中的函数（用于测试）
require_once __DIR__ . '/../admin/Function.php';