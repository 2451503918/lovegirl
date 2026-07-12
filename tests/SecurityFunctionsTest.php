<?php
/**
 * 安全功能测试
 * 测试CSRF防护、XSS过滤、数据验证等关键安全机制
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';

class SecurityFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // 重置Session
        $_SESSION = [];
    }
    
    /**
     * 测试CSRF Token生成
     */
    public function testGenerateCSRFToken()
    {
        $token = generateCSRFToken();
        
        // Token应该存在且是32字节的十六进制字符串
        $this->assertNotEmpty($token);
        $this->assertEquals(64, strlen($token)); // bin2hex(random_bytes(32)) = 64 chars
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        
        // Token应该存储在Session中
        $this->assertEquals($token, $_SESSION['csrf_token']);
        
        // 多次调用应返回相同的token（直到Session重置）
        $token2 = generateCSRFToken();
        $this->assertEquals($token, $token2);
    }
    
    /**
     * 测试CSRF Token验证 - 有效token
     */
    public function testVerifyCSRFTokenValid()
    {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
    }
    
    /**
     * 测试CSRF Token验证 - 无效token
     */
    public function testVerifyCSRFTokenInvalid()
    {
        generateCSRFToken();
        $this->assertFalse(verifyCSRFToken('invalid_token'));
        $this->assertFalse(verifyCSRFToken(''));
        $this->assertFalse(verifyCSRFToken(null));
    }
    
    /**
     * 测试CSRF Token验证 - 空Session
     */
    public function testVerifyCSRFTokenEmptySession()
    {
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken('any_token'));
    }
    
    /**
     * 测试XSS防护 - htmlspecialchars
     */
    public function testEscapeXSS()
    {
        // 测试XSS脚本被转义
        $malicious = '<script>alert("xss")</script>';
        $cleaned = escapeXSS($malicious);
        $this->assertStringContainsString('&lt;', $cleaned);
        $this->assertStringContainsString('&gt;', $cleaned);
        $this->assertStringContainsString('&quot;', $cleaned);
        
        // 测试引号转义
        $quoteTest = '"onmouseover="alert(1)';
        $cleaned = escapeXSS($quoteTest);
        $this->assertStringContainsString('&quot;', $cleaned);
        
        // 测试单引号转义
        $singleQuote = "'onclick='alert(1)";
        $cleaned = escapeXSS($singleQuote);
        $this->assertStringContainsString('&#039;', $cleaned);
        
        // 测试普通文本不被改变
        $normalText = 'normal text';
        $cleaned = escapeXSS($normalText);
        $this->assertEquals($normalText, $cleaned);
    }
    
    /**
     * 测试特殊字符替换 - SQL注入防护
     */
    public function testReplaceSpecialChar()
    {
        // 测试单引号被移除
        $sql1 = "test'; DROP TABLE users;--";
        $cleaned = replaceSpecialChar($sql1);
        $this->assertStringNotContainsString("'", $cleaned);
        $this->assertStringContainsString('test', $cleaned);
        
        // 测试双引号被移除
        $sql2 = 'admin" OR "1"="1';
        $cleaned = replaceSpecialChar($sql2);
        $this->assertStringNotContainsString('"', $cleaned);
        
        // 测试反引号和分号被移除
        $sql3 = "user`admin`";
        $cleaned = replaceSpecialChar($sql3);
        $this->assertStringNotContainsString('`', $cleaned);
        
        // 测试普通文本不受影响
        $normal = "normal_text";
        $cleaned = replaceSpecialChar($normal);
        $this->assertEquals($normal, $cleaned);
    }
    
    /**
     * 测试QQ号验证
     */
    public function testCheckQQ()
    {
        // 有效QQ号
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('1234567890'));
        $this->assertTrue(checkQQ('10000'));
        
        // 无效QQ号
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('1234')); // 少于5位
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('abcde'));
        $this->assertFalse(checkQQ('12 345')); // 包含空格
    }
    
    /**
     * 测试时间转换函数 - 各种时间差
     */
    public function testTimeTran()
    {
        $now = time();
        
        // 测试空时间
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));
        
        // 测试未来时间
        $this->assertEquals(date('Y-m-d', $now + 100), time_tran($now + 100));
        
        // 测试秒级
        $this->assertEquals('30秒前', time_tran($now - 30));
        $this->assertEquals('59秒前', time_tran($now - 59));
        
        // 测试分钟级
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('30分钟前', time_tran($now - 1800));
        
        // 测试小时级
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 82800));
        
        // 测试天级
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('29天前', time_tran($now - 2505600));
        
        // 测试月级
        $this->assertEquals('1月前', time_tran($now - 2592000));
        
        // 测试年级
        $this->assertEquals('1年前', time_tran($now - 31536000));
        
        // 测试多年级
        $this->assertStringContainsString('年前', time_tran($now - 157680000));
    }
    
    /**
     * 测试IP地址验证
     */
    public function testIPValidation()
    {
        // 有效IP - filter_var返回IP字符串或false
        $this->assertNotFalse(filter_var('127.0.0.1', FILTER_VALIDATE_IP));
        $this->assertNotFalse(filter_var('192.168.1.1', FILTER_VALIDATE_IP));
        $this->assertNotFalse(filter_var('8.8.8.8', FILTER_VALIDATE_IP));
        
        // 无效IP
        $this->assertFalse(filter_var('256.1.1.1', FILTER_VALIDATE_IP));
        $this->assertFalse(filter_var('', FILTER_VALIDATE_IP));
        $this->assertFalse(filter_var('invalid', FILTER_VALIDATE_IP));
    }
    
    /**
     * 测试IP归属地查询 - 本机地址
     */
    public function testGetIPCityLocal()
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }
    
    /**
     * 测试IP归属地查询 - 空或无效IP
     */
    public function testGetIPCityInvalid()
    {
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid'));
        $this->assertEquals('未知', get_ip_city_New('999.999.999.999'));
    }
}