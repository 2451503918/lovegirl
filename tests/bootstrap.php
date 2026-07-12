<?php
/**
 * 测试环境初始化文件
 * 设置测试环境和必要的基础设施
 */

// 定义测试环境常量
define('TEST_ENVIRONMENT', true);

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 0);

// 模拟Session（PHPUnit中Session可能不工作）
if (!isset($_SESSION)) {
    $_SESSION = [];
}

// 模拟服务器变量
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test Agent';
$_SERVER['REQUEST_METHOD'] = 'POST';

// 模拟数据库连接（用于测试）
class MockDatabase {
    private $data = [];
    private $lastQuery = '';
    
    public function prepare($sql) {
        $this->lastQuery = $sql;
        return new MockStatement($this);
    }
    
    public function execute() {
        return true;
    }
    
    public function getLastError() {
        return '';
    }
    
    public function insertData($table, $data) {
        $this->data[$table][] = $data;
        return true;
    }
    
    public function getData($table) {
        return $this->data[$table] ?? [];
    }
    
    public function getLastQuery() {
        return $this->lastQuery;
    }
}

class MockStatement {
    private $db;
    private $boundParams = [];
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function bind_param($types, ...$params) {
        $this->boundParams = $params;
        return true;
    }
    
    public function execute() {
        return true;
    }
    
    public function get_result() {
        return new MockResult();
    }
    
    public function fetch() {
        return ['id' => 1, 'user' => 'admin', 'pw' => password_hash('test123', PASSWORD_DEFAULT)];
    }
    
    public function close() {
        return true;
    }
    
    public function affected_rows() {
        return 1;
    }
}

class MockResult {
    public function fetch_assoc() {
        return ['likes' => 0, 'views' => 0];
    }
    
    public function num_rows() {
        return 0;
    }
}

// 创建模拟连接
$connect = new MockDatabase();
$conn = $connect;

// 模拟配置
$LikeGirl_Code = 'TEST_SECURITY_CODE';
$Like_Code = $LikeGirl_Code;

// 加载函数文件（用于测试）
require_once __DIR__ . '/../admin/Function.php';