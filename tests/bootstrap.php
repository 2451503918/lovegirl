<?php
/**
 * PHPUnit测试引导文件
 * 初始化测试环境和模拟依赖
 */

// 设置测试环境
define('TESTING', true);

// 启用错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 模拟session_start（如果session未启动）
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 设置测试时区
date_default_timezone_set('Asia/Shanghai');

// 模拟$_SERVER变量
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test';
$_SERVER['REQUEST_METHOD'] = 'GET';

// 加载核心函数文件（模拟依赖）
$functionFile = __DIR__ . '/../admin/Function.php';
if (file_exists($functionFile)) {
    require_once $functionFile;
}

/**
 * 模拟mysqli连接
 */
class MockMysqli {
    public $connect_error = null;
    
    public function set_charset($charset) {
        return true;
    }
    
    public function prepare($sql) {
        return new MockStmt();
    }
}

/**
 * 模拟mysqli_stmt
 */
class MockStmt {
    public $affected_rows = 1;
    private $boundParams = [];
    private $boundResults = [];
    
    public function bind_param($types, ...$vars) {
        $this->boundParams = $vars;
        return true;
    }
    
    public function bind_result(...$vars) {
        $this->boundResults = $vars;
        return true;
    }
    
    public function execute() {
        return true;
    }
    
    public function fetch() {
        return false;
    }
    
    public function close() {
        return true;
    }
    
    public function get_result() {
        return new MockResult();
    }
}

/**
 * 模拟mysqli_result
 */
class MockResult {
    public function fetch_assoc() {
        return null;
    }
    
    public function num_rows() {
        return 0;
    }
}

/**
 * 辅助函数：创建模拟POST请求
 */
function createMockPostRequest($data) {
    $_POST = $data;
    $_SERVER['REQUEST_METHOD'] = 'POST';
}

/**
 * 辅助函数：重置超级全局变量
 */
function resetGlobals() {
    $_POST = [];
    $_GET = [];
    $_REQUEST = [];
    $_SESSION = [];
}

/**
 * 辅助函数：设置CSRF token
 */
function setCSRFToken($token = 'test_token_12345') {
    $_SESSION['csrf_token'] = $token;
}