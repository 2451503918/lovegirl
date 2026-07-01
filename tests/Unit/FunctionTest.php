<?php
/**
 * Function.php 核心安全函数单元测试
 * 测试目标：验证输入验证、XSS防护、CSRF保护等关键安全逻辑
 */

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        resetTestState();
    }

    /**
     * 测试 QQ 号验证函数 - 有效QQ号
     * @covers checkQQ
     */
    public function testCheckQQValid(): void
    {
        // 有效QQ号：以1-9开头，至少5位数字
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('999999999'));
        $this->assertTrue(checkQQ('1234567890'));
    }

    /**
     * 测试 QQ 号验证函数 - 无效QQ号
     * @covers checkQQ
     */
    public function testCheckQQInvalid(): void
    {
        // 以0开头 - 无效
        $this->assertFalse(checkQQ('01234'));
        
        // 少于5位 - 无效
        $this->assertFalse(checkQQ('123'));
        $this->assertFalse(checkQQ('1'));
        
        // 包含非数字字符 - 无效
        $this->assertFalse(checkQQ('abcde'));
        $this->assertFalse(checkQQ('1234a'));
        
        // 空字符串 - 无效
        $this->assertFalse(checkQQ(''));
        
        // 特殊字符 - 无效
        $this->assertFalse(checkQQ('12@45'));
    }

    /**
     * 测试特殊字符过滤（SQL注入防护）
     * @covers replaceSpecialChar
     */
    public function testReplaceSpecialCharSQLInjection(): void
    {
        // 测试常见的SQL注入字符被过滤
        $input = "test'value";
        $this->assertEquals('testvalue', replaceSpecialChar($input));
        
        $input = "test\"value";
        $this->assertEquals('testvalue', replaceSpecialChar($input));
        
        $input = "test;value";
        $this->assertEquals('testvalue', replaceSpecialChar($input));
        
        $input = "test`value";
        $this->assertEquals('testvalue', replaceSpecialChar($input));
        
        // 组合注入尝试
        $input = "'; DROP TABLE users; --";
        $this->assertEquals(' DROP TABLE users --', replaceSpecialChar($input));
    }

    /**
     * 测试特殊字符过滤 - 正常输入不受影响
     * @covers replaceSpecialChar
     */
    public function testReplaceSpecialCharNormalInput(): void
    {
        $input = '正常中文文本';
        $this->assertEquals('正常中文文本', replaceSpecialChar($input));
        
        $input = 'normal text with spaces';
        $this->assertEquals('normal text with spaces', replaceSpecialChar($input));
        
        $input = 'text-with-dashes_and_underscores';
        $this->assertEquals('text-with-dashes_and_underscores', replaceSpecialChar($input));
    }

    /**
     * 测试 XSS 防护函数
     * @covers escapeXSS
     */
    public function testEscapeXSS(): void
    {
        // HTML标签注入
        $input = '<script>alert("xss")</script>';
        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', escapeXSS($input));
        
        // 属性注入
        $input = '" onclick="alert(1)';
        $this->assertEquals('&quot; onclick=&quot;alert(1)', escapeXSS($input));
        
        // 单引号注入
        $input = "' onclick='alert(1)";
        $this->assertEquals('&#039; onclick=&#039;alert(1)', escapeXSS($input));
        
        // 正常文本不受影响
        $input = '正常文本';
        $this->assertEquals('正常文本', escapeXSS($input));
    }

    /**
     * 测试 CSRF Token 生成
     * @covers generateCSRFToken
     */
    public function testGenerateCSRFToken(): void
    {
        // 首次生成
        $token1 = generateCSRFToken();
        $this->assertNotEmpty($token1);
        $this->assertEquals(64, strlen($token1)); // 32字节 = 64十六进制字符
        $this->assertTrue(ctype_xdigit($token1)); // 确保全是十六进制字符
        
        // 再次调用应返回相同token（已存在于session中）
        $token2 = generateCSRFToken();
        $this->assertEquals($token1, $token2);
        
        // 不同session应有不同token
        $_SESSION['csrf_token'] = '';
        $token3 = generateCSRFToken();
        $this->assertNotEquals($token1, $token3);
    }

    /**
     * 测试 CSRF Token 验证 - 成功场景
     * @covers verifyCSRFToken
     */
    public function testVerifyCSRFTokenSuccess(): void
    {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
    }

    /**
     * 测试 CSRF Token 验证 - 失败场景
     * @covers verifyCSRFToken
     */
    public function testVerifyCSRFTokenFailure(): void
    {
        // 空token
        $this->assertFalse(verifyCSRFToken(''));
        
        // 错误token
        $token = generateCSRFToken();
        $this->assertFalse(verifyCSRFToken('wrong_token'));
        $this->assertFalse(verifyCSRFToken($token . 'extra'));
        
        // session中没有token
        $_SESSION['csrf_token'] = '';
        $this->assertFalse(verifyCSRFToken('any_token'));
        
        // 空session token
        unset($_SESSION['csrf_token']);
        $this->assertFalse(verifyCSRFToken('any_token'));
    }

    /**
     * 测试 CSRF Token 时序攻击防护
     * @covers verifyCSRFToken
     */
    public function testVerifyCSRFTokenTimingAttackProtection(): void
    {
        $token = generateCSRFToken();
        
        // 验证正确token
        $start = microtime(true);
        $result1 = verifyCSRFToken($token);
        $time1 = microtime(true) - $start;
        
        // 验证错误token（长度不同）
        $start = microtime(true);
        $result2 = verifyCSRFToken('short');
        $time2 = microtime(true) - $start;
        
        // 使用hash_equals确保时间相近
        $this->assertTrue($result1);
        $this->assertFalse($result2);
        
        // 时间差异不应太大（hash_equals的特性）
        // 允许一定误差，但不应有显著差异
        $this->assertLessThan(0.01, abs($time1 - $time2));
    }

    /**
     * 测试时间转换函数 - 正常时间
     * @covers time_tran
     */
    public function testTimeTran(): void
    {
        // 刚刚（小于60秒）
        $this->assertEquals('10秒前', time_tran(time() - 10));
        
        // 分钟前
        $this->assertEquals('5分钟前', time_tran(time() - 300));
        
        // 小时前
        $this->assertEquals('2小时前', time_tran(time() - 7200));
        
        // 天前
        $this->assertEquals('3天前', time_tran(time() - 259200));
        
        // 月前
        $this->assertEquals('2月前', time_tran(time() - 5184000));
        
        // 年前
        $this->assertEquals('1年前', time_tran(time() - 31536000));
    }

    /**
     * 测试时间转换函数 - 边界值
     * @covers time_tran
     */
    public function testTimeTranEdgeCases(): void
    {
        // 空时间
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));
        
        // 未来时间（负数差值）
        $futureTime = time() + 100;
        $result = time_tran($futureTime);
        $this->assertNotEmpty($result); // 应返回日期格式
    }

    /**
     * 测试 IP 归属地查询 - 本机IP
     * @covers get_ip_city_New
     */
    public function testGetIpCityNewLocalhost(): void
    {
        // 本机IP应返回"本机"
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }

    /**
     * 测试 IP 归属地查询 - 无效IP
     * @covers get_ip_city_New
     */
    public function testGetIpCityNewInvalidIp(): void
    {
        // 空IP
        $this->assertEquals('未知', get_ip_city_New(''));
        
        // 无效格式
        $this->assertEquals('未知', get_ip_city_New('invalid'));
        $this->assertEquals('未知', get_ip_city_New('999.999.999.999'));
    }

    /**
     * 测试输入验证组合场景 - 真实业务场景
     */
    public function testCombinedSecurityValidation(): void
    {
        // 模拟用户输入经过完整安全处理流程
        $rawInput = "<script>alert('xss')</script>'; DROP TABLE users; --";
        
        // 1. XSS过滤
        $escaped = escapeXSS($rawInput);
        $this->assertStringNotContainsString('<script>', $escaped);
        
        // 2. SQL特殊字符过滤
        $filtered = replaceSpecialChar($escaped);
        $this->assertStringNotContainsString("'", $filtered);
        $this->assertStringNotContainsString(";", $filtered);
        
        // 3. 验证特殊字符已被移除（DROP 关键字会保留，但无法执行SQL注入）
        $this->assertStringContainsString('DROP', $filtered); // 文本保留，但无害
        $this->assertStringNotContainsString("'", $filtered); // 关键：特殊字符已移除
    }
}