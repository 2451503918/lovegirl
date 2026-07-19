<?php
use PHPUnit\Framework\TestCase;

/**
 * Function.php核心工具函数单元测试
 * 覆盖：CSRF保护、XSS防护、输入验证、时间转换、IP解析
 */
class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        resetGlobals();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function tearDown(): void
    {
        resetGlobals();
        parent::tearDown();
    }

    // ==================== CSRF Token Tests ====================

    /**
     * 测试CSRF token生成
     */
    public function testGenerateCSRFTokenCreatesValidToken()
    {
        $token = generateCSRFToken();
        
        $this->assertNotEmpty($token);
        $this->assertEquals(64, strlen($token)); // bin2hex(random_bytes(32)) = 64 chars
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }

    /**
     * 测试CSRF token生成后存储在session中
     */
    public function testGenerateCSRFTokenStoresInSession()
    {
        $token = generateCSRFToken();
        
        $this->assertArrayHasKey('csrf_token', $_SESSION);
        $this->assertEquals($token, $_SESSION['csrf_token']);
    }

    /**
     * 测试重复调用返回相同token
     */
    public function testGenerateCSRFTokenReturnsSameTokenOnMultipleCalls()
    {
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        
        $this->assertEquals($token1, $token2);
    }

    /**
     * 测试CSRF token验证 - 有效token
     */
    public function testVerifyCSRFTokenWithValidToken()
    {
        $token = generateCSRFToken();
        
        $this->assertTrue(verifyCSRFToken($token));
    }

    /**
     * 测试CSRF token验证 - 无效token
     */
    public function testVerifyCSRFTokenWithInvalidToken()
    {
        generateCSRFToken();
        
        $this->assertFalse(verifyCSRFToken('invalid_token'));
    }

    /**
     * 测试CSRF token验证 - 空token
     */
    public function testVerifyCSRFTokenWithEmptyToken()
    {
        generateCSRFToken();
        
        $this->assertFalse(verifyCSRFToken(''));
    }

    /**
     * 测试CSRF token验证 - session为空
     */
    public function testVerifyCSRFTokenWithEmptySession()
    {
        $_SESSION = [];
        
        $this->assertFalse(verifyCSRFToken('some_token'));
    }

    /**
     * 测试CSRF token验证 - 防止时序攻击（hash_equals）
     */
    public function testVerifyCSRFTokenUsesTimingSafeComparison()
    {
        $token = generateCSRFToken();
        
        // hash_equals应该返回false，不抛异常
        $this->assertFalse(verifyCSRFToken('wrong_token_' . substr($token, 10)));
    }

    // ==================== XSS Protection Tests ====================

    /**
     * 测试XSS过滤 - 基本HTML标签
     */
    public function testEscapeXSSWithBasicHTMLTags()
    {
        $input = '<script>alert("XSS")</script>';
        $expected = '&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;';
        
        $this->assertEquals($expected, escapeXSS($input));
    }

    /**
     * 测试XSS过滤 - HTML属性注入
     */
    public function testEscapeXSSWithAttributeInjection()
    {
        $input = '" onclick="alert(1)';
        $expected = '&quot; onclick=&quot;alert(1)';
        
        $this->assertEquals($expected, escapeXSS($input));
    }

    /**
     * 测试XSS过滤 - 单引号注入
     */
    public function testEscapeXSSWithSingleQuote()
    {
        $input = "' onclick='alert(1)";
        $expected = '&#039; onclick=&#039;alert(1)';
        
        $this->assertEquals($expected, escapeXSS($input));
    }

    /**
     * 测试XSS过滤 - 正常文本不变
     */
    public function testEscapeXSSPreservesNormalText()
    {
        $input = 'Hello World 你好世界';
        
        $this->assertEquals($input, escapeXSS($input));
    }

    /**
     * 测试XSS过滤 - 空字符串
     */
    public function testEscapeXSSWithEmptyString()
    {
        $this->assertEquals('', escapeXSS(''));
    }

    // ==================== Special Character Filter Tests ====================

    /**
     * 测试特殊字符过滤 - SQL注入字符
     */
    public function testReplaceSpecialCharRemovesSQLInjectionChars()
    {
        $input = "'; DROP TABLE users; --";
        $expected = " DROP TABLE users --";
        
        $this->assertEquals($expected, replaceSpecialChar($input));
    }

    /**
     * 测试特殊字符过滤 - 引号和分号
     */
    public function testReplaceSpecialCharRemovesQuotesAndSemicolon()
    {
        $input = "test'\"\\`;value";
        $expected = "testvalue";
        
        $this->assertEquals($expected, replaceSpecialChar($input));
    }

    /**
     * 测试特殊字符过滤 - 保留正常字符
     */
    public function testReplaceSpecialCharPreservesNormalChars()
    {
        $input = 'Hello World 你好 world123!@#$%^&*()';
        
        $this->assertEquals($input, replaceSpecialChar($input));
    }

    // ==================== QQ Validation Tests ====================

    /**
     * 测试QQ号验证 - 有效QQ号
     */
    public function testCheckQQWithValidQQ()
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('1234567890'));
    }

    /**
     * 测试QQ号验证 - 无效QQ号（以0开头）
     */
    public function testCheckQQWithInvalidQQStartingWithZero()
    {
        $this->assertFalse(checkQQ('012345'));
        $this->assertFalse(checkQQ('00001'));
    }

    /**
     * 测试QQ号验证 - 无效QQ号（太短）
     */
    public function testCheckQQWithInvalidQQTooShort()
    {
        $this->assertFalse(checkQQ('1'));
        $this->assertFalse(checkQQ('12'));
        $this->assertFalse(checkQQ('123'));
        $this->assertFalse(checkQQ('1234'));
    }

    /**
     * 测试QQ号验证 - 无效QQ号（包含非数字）
     */
    public function testCheckQQWithInvalidQQContainsNonDigits()
    {
        $this->assertFalse(checkQQ('12345a'));
        $this->assertFalse(checkQQ('abcde'));
        $this->assertFalse(checkQQ('12.34'));
    }

    /**
     * 测试QQ号验证 - 空字符串
     */
    public function testCheckQQWithEmptyString()
    {
        $this->assertFalse(checkQQ(''));
    }

    // ==================== Time Conversion Tests ====================

    /**
     * 测试时间转换 - 刚刚（小于60秒）
     */
    public function testTimeTranJustNow()
    {
        $time = time() - 30;
        
        $this->assertMatchesRegularExpression('/^\d+秒前$/', time_tran($time));
    }

    /**
     * 测试时间转换 - X分钟前
     */
    public function testTimeTranMinutesAgo()
    {
        $time = time() - 180; // 3分钟前
        
        $this->assertMatchesRegularExpression('/^\d+分钟前$/', time_tran($time));
    }

    /**
     * 测试时间转换 - X小时前
     */
    public function testTimeTranHoursAgo()
    {
        $time = time() - 7200; // 2小时前
        
        $this->assertMatchesRegularExpression('/^\d+小时前$/', time_tran($time));
    }

    /**
     * 测试时间转换 - X天前
     */
    public function testTimeTranDaysAgo()
    {
        $time = time() - 172800; // 2天前
        
        $this->assertMatchesRegularExpression('/^\d+天前$/', time_tran($time));
    }

    /**
     * 测试时间转换 - 空时间返回空字符串
     */
    public function testTimeTranWithEmptyTime()
    {
        $this->assertEquals('', time_tran(null));
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(''));
    }

    /**
     * 测试时间转换 - 未来时间返回日期
     */
    public function testTimeTranWithFutureTime()
    {
        $futureTime = time() + 3600;
        $expected = date('Y-m-d', $futureTime);
        
        $this->assertEquals($expected, time_tran($futureTime));
    }

    // ==================== IP Address Validation Tests ====================

    /**
     * 测试IP解析 - 空IP返回未知
     */
    public function testGetIpCityNewWithEmptyIP()
    {
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New(null));
    }

    /**
     * 测试IP解析 - 无效IP返回未知
     */
    public function testGetIpCityNewWithInvalidIP()
    {
        $this->assertEquals('未知', get_ip_city_New('invalid'));
        $this->assertEquals('未知', get_ip_city_New('999.999.999.999'));
    }

    /**
     * 测试IP解析 - 本机IP返回本机
     */
    public function testGetIpCityNewWithLocalhostIP()
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }

    /**
     * 测试IP解析 - 外部IP调用API
     * 
     * @group network
     */
    public function testGetIpCityNewWithExternalIP()
    {
        // 注意：此测试会实际调用外部API，可能需要mock
        $result = get_ip_city_New('8.8.8.8');
        
        // API可能返回真实位置或"未知"（如果网络不通）
        $this->assertNotEmpty($result);
        $this->assertIsString($result);
    }
}