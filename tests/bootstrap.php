<?php
/**
 * PHPUnit Bootstrap File
 * 设置测试环境，模拟数据库连接，定义全局测试辅助函数
 */

// 定义测试常量
define('PHPUNIT_TESTING', true);
define('PROJECT_ROOT', dirname(__DIR__));

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', '1');

// 创建测试目录结构
$testDirs = [
    PROJECT_ROOT . '/tests',
    PROJECT_ROOT . '/tests/services',
    PROJECT_ROOT . '/tests/security',
    PROJECT_ROOT . '/tests/fixtures',
];

foreach ($testDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// 模拟数据库连接（测试环境不连接真实数据库）
class MockMysqli {
    private $connected = false;
    private $testData = [];

    public function __construct() {
        $this->connected = true;
    }

    public function set_charset($charset) {
        return true;
    }

    public function prepare($sql) {
        return new MockMysqliStatement($sql, $this->testData);
    }

    public function query($sql) {
        return new MockMysqliResult($this->testData);
    }

    public function close() {
        $this->connected = false;
    }

    public function setTestData(array $data) {
        $this->testData = $data;
    }
}

class MockMysqliStatement {
    private $sql;
    private $testData;
    private $params = [];
    private $executed = false;

    public function __construct($sql, $testData) {
        $this->sql = $sql;
        $this->testData = $testData;
    }

    public function bind_param($types, ...$params) {
        $this->params = $params;
        return true;
    }

    public function execute() {
        $this->executed = true;
        return true;
    }

    public function get_result() {
        return new MockMysqliResult($this->testData);
    }

    public function close() {
        return true;
    }
}

class MockMysqliResult {
    private $data;
    private $position = 0;

    public function __construct(array $data = []) {
        $this->data = $data;
    }

    public function fetch_assoc() {
        if ($this->position < count($this->data)) {
            return $this->data[$this->position++];
        }
        return null;
    }

    public function num_rows() {
        return count($this->data);
    }
}

// 全局模拟函数
if (!function_exists('mysqli_connect')) {
    function mysqli_connect($host, $user, $pass, $db, $port = 3306, $socket = null) {
        return new MockMysqli();
    }
}

if (!function_exists('mysqli_prepare')) {
    function mysqli_prepare($link, $sql) {
        return $link->prepare($sql);
    }
}

if (!function_exists('mysqli_stmt_execute')) {
    function mysqli_stmt_execute($stmt) {
        return $stmt->execute();
    }
}

if (!function_exists('mysqli_stmt_get_result')) {
    function mysqli_stmt_get_result($stmt) {
        return $stmt->get_result();
    }
}

if (!function_exists('mysqli_fetch_assoc')) {
    function mysqli_fetch_assoc($result) {
        return $result->fetch_assoc();
    }
}

if (!function_exists('mysqli_stmt_close')) {
    function mysqli_stmt_close($stmt) {
        return $stmt->close();
    }
}

if (!function_exists('mysqli_stmt_bind_param')) {
    function mysqli_stmt_bind_param($stmt, $types, ...$params) {
        return $stmt->bind_param($types, ...$params);
    }
}

if (!function_exists('mysqli_num_rows')) {
    function mysqli_num_rows($result) {
        return $result->num_rows();
    }
}

// 模拟 get_ip_city_New 函数（如果不存在）
if (!function_exists('get_ip_city_New')) {
    function get_ip_city_New($ip) {
        // 测试环境返回固定值
        $testCities = [
            '127.0.0.1' => '本地',
            '192.168.1.1' => '内网',
            '8.8.8.8' => '美国',
            '114.114.114.114' => '南京',
        ];
        return $testCities[$ip] ?? '未知';
    }
}

// 辅助函数：测试环境标记（用于模拟header()等输出函数）
$GLOBALS['test_headers'] = [];
$GLOBALS['test_http_response_code'] = 200;
$GLOBALS['test_output_buffer'] = '';

// 注意：在PHPUnit环境中无法重定义header()等内置函数
// 测试将通过检查输出和逻辑来验证功能，不拦截header()调用

// 辅助函数：重置测试环境
function resetTestEnvironment() {
    $GLOBALS['test_headers'] = [];
    $GLOBALS['test_http_response_code'] = 200;
    $GLOBALS['test_output_buffer'] = '';
    $_GET = [];
    $_POST = [];
    $_REQUEST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $_SERVER['HTTP_ORIGIN'] = '';
    $_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test Browser';
    $_SERVER['HTTP_HOST'] = 'localhost';
}

// 辅助函数：设置 GET 参数
function setGetParams(array $params) {
    $_GET = $params;
    $_SERVER['REQUEST_METHOD'] = 'GET';
}

// 辅助函数：设置 POST 参数
function setPostParams(array $params) {
    $_POST = $params;
    $_SERVER['REQUEST_METHOD'] = 'POST';
}

// 辅助函数：获取输出内容并重置
function getOutputContent() {
    $content = ob_get_contents();
    if ($content === false) {
        $content = '';
    }
    return $content;
}

// 初始化时重置环境
resetTestEnvironment();