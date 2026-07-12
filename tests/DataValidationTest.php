<?php
/**
 * 数据验证测试
 * 测试边界条件、格式验证、数据完整性等
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';

class DataValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_POST = [];
    }
    
    /**
     * 测试整数验证 - 边界值
     */
    public function testIntegerValidationBoundary()
    {
        // 正常整数
        $this->assertTrue(intval('10') === 10);
        $this->assertTrue(intval('1') > 0);
        $this->assertTrue(intval('9999') > 0);
        
        // 边界值
        $this->assertEquals(0, intval('0'));
        $this->assertEquals(PHP_INT_MAX, intval(PHP_INT_MAX));
        
        // 无效值
        $this->assertEquals(0, intval(''));
        $this->assertEquals(0, intval('abc'));
        $this->assertEquals(0, intval(null));
    }
    
    /**
     * 测试字符串长度边界
     */
    public function testStringLengthBoundary()
    {
        // 空字符串
        $this->assertEquals(0, strlen(''));
        
        // 单字符
        $this->assertEquals(1, strlen('a'));
        
        // 中文字符（UTF-8）
        $chinese = '测试';
        $this->assertEquals(2, mb_strlen($chinese, 'UTF-8'));
        
        // 最大长度测试
        $maxString = str_repeat('a', 500);
        $this->assertEquals(500, strlen($maxString));
        
        // 超长字符串
        $overMaxString = str_repeat('a', 501);
        $this->assertTrue(strlen($overMaxString) > 500);
    }
    
    /**
     * 测试用户输入验证 - QQ号
     */
    public function testQQNumberValidation()
    {
        // 有效QQ号
        $validQQs = ['12345678', '10000', '12345'];
        foreach ($validQQs as $qq) {
            $this->assertTrue(checkQQ($qq));
        }
        
        // 无效QQ号 - 边界值
        $invalidQQs = [
            '0',           // 最小无效值
            '1234',        // 少于5位
            '',            // 空值
            '12 345',      // 包含空格
            'abcde',       // 包含字母
            '-12345',      // 负数
        ];
        
        foreach ($invalidQQs as $qq) {
            $this->assertFalse(checkQQ($qq));
        }
    }
    
    /**
     * 测试时间格式验证
     */
    public function testTimeFormatValidation()
    {
        // Unix时间戳
        $timestamp = time();
        $this->assertTrue(is_numeric($timestamp));
        $this->assertTrue($timestamp > 0);
        
        // 时间戳转换
        $formattedTime = gmdate("Y-m-d H:i:s", $timestamp + 8 * 3600);
        $this->assertStringContainsString('-', $formattedTime);
        $this->assertStringContainsString(':', $formattedTime);
        
        // 验证格式
        $pattern = '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/';
        $this->assertEquals(1, preg_match($pattern, $formattedTime));
    }
    
    /**
     * 测试用户名格式验证
     */
    public function testUsernameFormatValidation()
    {
        // 有效用户名
        $validNames = ['admin', 'user123', 'test'];
        foreach ($validNames as $name) {
            $this->assertEquals(1, preg_match('/^[a-zA-Z0-9]+$/', $name));
        }
        
        // 无效用户名
        $invalidNames = [
            'user-name',    // 包含特殊字符
            'user@name',    // 包含@符号
            '',             // 空值
            'user name',    // 包含空格
        ];
        
        foreach ($invalidNames as $name) {
            if ($name === '') {
                $this->assertFalse(strlen($name) > 0);
            } else {
                $this->assertEquals(0, preg_match('/^[a-zA-Z0-9]+$/', $name));
            }
        }
    }
    
    /**
     * 测试URL验证
     */
    public function testURLValidation()
    {
        // 有效URL
        $validURLs = [
            'https://example.com',
            'http://localhost',
            'https://ip9.com.cn/get?ip=127.0.0.1',
        ];
        
        foreach ($validURLs as $url) {
            $this->assertNotFalse(filter_var($url, FILTER_VALIDATE_URL));
        }
        
        // 无效URL
        $invalidURLs = [
            'invalid-url',
            '',
            'http://',
            '://example.com',
        ];
        
        foreach ($invalidURLs as $url) {
            $this->assertFalse(filter_var($url, FILTER_VALIDATE_URL));
        }
    }
    
    /**
     * 测试JSON解析验证
     */
    public function testJSONValidation()
    {
        // 有效JSON
        $validJSON = '{"ret":200,"data":{"country":"中国"}}';
        $parsed = json_decode($validJSON, true);
        
        $this->assertNotNull($parsed);
        $this->assertArrayHasKey('ret', $parsed);
        $this->assertEquals(200, $parsed['ret']);
        
        // 无效JSON
        $invalidJSON = 'invalid json';
        $parsed = json_decode($invalidJSON, true);
        $this->assertNull($parsed);
        
        // 空JSON
        $parsed = json_decode('', true);
        $this->assertNull($parsed);
    }
    
    /**
     * 测试安全码验证 - 边界情况
     */
    public function testSecurityCodeBoundary()
    {
        global $LikeGirl_Code;
        
        // 正确安全码
        $this->assertEquals('TEST_SECURITY_CODE', $LikeGirl_Code);
        
        // 错误安全码 - 各种变体
        $wrongCodes = [
            '',
            'TEST_SECURITY_CODE ',  // 包含空格
            'test_security_code',   // 小写
            'TEST_SECURITY_CODE\n', // 包含换行符
        ];
        
        foreach ($wrongCodes as $code) {
            $this->assertNotEquals($LikeGirl_Code, $code);
        }
    }
    
    /**
     * 测试文章内容验证
     */
    public function testArticleContentValidation()
    {
        // 正常内容
        $normalContent = '这是一篇正常的文章内容';
        $this->assertTrue(strlen($normalContent) > 0);
        $this->assertFalse(strlen($normalContent) > 10000); // 假设最大长度
        
        // 超长内容
        $longContent = str_repeat('文章内容', 2000);
        $this->assertTrue(strlen($longContent) > 10000);
        
        // 特殊字符内容
        $specialContent = '<p>HTML标签</p> & "引号"';
        $cleaned = htmlspecialchars($specialContent, ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString('&lt;', $cleaned);
        $this->assertStringContainsString('&quot;', $cleaned);
    }
    
    /**
     * 测试图片URL验证
     */
    public function testImageURLValidation()
    {
        // 有效图片URL
        $validImageURLs = [
            'Style/img/bgCover.png',
            'https://example.com/image.jpg',
            '/uploads/photo.png',
        ];
        
        foreach ($validImageURLs as $url) {
            // 检查是否有图片扩展名
            $hasImageExtension = preg_match('/\.(jpg|jpeg|png|gif|svg)$/i', $url);
            $this->assertEquals(1, $hasImageExtension);
        }
        
        // 无效图片URL
        $invalidImageURLs = [
            'invalid-url',
            '',
            'no-extension',
        ];
        
        foreach ($invalidImageURLs as $url) {
            $hasImageExtension = preg_match('/\.(jpg|jpeg|png|gif|svg)$/i', $url);
            $this->assertEquals(0, $hasImageExtension);
        }
    }
    
    /**
     * 测试数据库字段值验证
     */
    public function testDatabaseFieldValueValidation()
    {
        // 模拟数据库记录
        $record = [
            'id' => 1,
            'likes' => 100,
            'views' => 500,
            'title' => '测试标题',
            'content' => '测试内容',
        ];
        
        // 验证字段存在
        $this->assertArrayHasKey('id', $record);
        $this->assertArrayHasKey('likes', $record);
        $this->assertArrayHasKey('views', $record);
        
        // 验证数据类型
        $this->assertTrue(is_numeric($record['id']));
        $this->assertTrue(is_numeric($record['likes']));
        $this->assertTrue(is_numeric($record['views']));
        
        // 验证非空字符串
        $this->assertNotEmpty($record['title']);
        $this->assertNotEmpty($record['content']);
        
        // 验证数值范围
        $this->assertTrue($record['id'] > 0);
        $this->assertTrue($record['likes'] >= 0);
        $this->assertTrue($record['views'] >= 0);
    }
}