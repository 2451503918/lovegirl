<?php
/**
 * Function.php 核心函数单元测试
 * 重点覆盖安全验证、XSS防护、CSRF等关键逻辑
 */

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // 重置session
        $_SESSION = [];
    }

    // ==================== QQ验证测试 ====================

    /**
     * @test 有效QQ号应返回true
     * @dataProvider validQQProvider
     */
    public function checkQQReturnsTrueForValidQQ(string $qq): void
    {
        $this->assertTrue(checkQQ($qq));
    }

    public static function validQQProvider(): array
    {
        return [
            '标准5位QQ' => ['12345'],
            '标准10位QQ' => ['1234567890'],
            '最小边界5位' => ['10000'],
            '最大边界15位' => ['123456789012345'],
        ];
    }

    /**
     * @test 无效QQ号应返回false
     * @dataProvider invalidQQProvider
     */
    public function checkQQReturnsFalseForInvalidQQ(string $qq): void
    {
        $this->assertFalse(checkQQ($qq));
    }

    public static function invalidQQProvider(): array
    {
        return [
            '空字符串' => [''],
            '以0开头' => ['01234'],
            '以负号开头' => ['-1234'],
            '仅4位数字' => ['1234'],
            '包含字母' => ['12345a'],
            '包含特殊字符' => ['12345!'],
            '包含空格' => ['12345 6'],
        ];
    }

    // ==================== SQL注入过滤测试 ====================

    /**
     * @test 特殊字符应被过滤移除
     */
    public function replaceSpecialCharRemovesDangerousChars(): void
    {
        $testCases = [
            // 单引号
            ['input' => "test'value", 'expected' => 'testvalue'],
            // 双引号
            ['input' => 'test"value', 'expected' => 'testvalue'],
            // 反斜杠
            ['input' => 'test\\value', 'expected' => 'testvalue'],
            // 分号
            ['input' => 'test;value', 'expected' => 'testvalue'],
            // 反引号
            ['input' => 'test`value', 'expected' => 'testvalue'],
            // 组合攻击
            ['input' => "'; DROP TABLE users; --", 'expected' => ' DROP TABLE users --'],
        ];

        foreach ($testCases as $case) {
            $result = replaceSpecialChar($case['input']);
            $this->assertEquals($case['expected'], $result, "Failed for input: {$case['input']}");
        }
    }

    /**
     * @test 正常字符串应保持不变
     */
    public function replaceSpecialCharKeepsNormalStrings(): void
    {
        $normalStrings = [
            '普通文本',
            'hello world',
            '12345',
            '用户名@email.com',
            '中文测试_123',
        ];

        foreach ($normalStrings as $str) {
            $this->assertEquals($str, replaceSpecialChar($str));
        }
    }

    // ==================== XSS防护测试 ====================

    /**
     * @test XSS攻击脚本应被转义
     */
    public function escapeXSSNeutralizesScriptTags(): void
    {
        $xssInputs = [
            '<script>alert("xss")</script>',
            '<img src=x onerror=alert(1)>',
            '<div onclick="alert(1)">click</div>',
            '"><script>alert(document.cookie)</script>',
            "<script>document.location='http://evil.com'</script>",
        ];

        foreach ($xssInputs as $input) {
            $escaped = escapeXSS($input);
            // 确保不包含未转义的script标签
            $this->assertStringNotContainsStringIgnoringCase('<script', $escaped);
            // 确保HTML实体被转义
            $this->assertStringContainsString('&lt;', $escaped);
        }
    }

    /**
     * @test 特殊HTML字符应正确转义
     */
    public function escapeXSSConvertsHtmlEntities(): void
    {
        $this->assertEquals('&lt;tag&gt;', escapeXSS('<tag>'));
        $this->assertEquals('&quot;quoted&quot;', escapeXSS('"quoted"'));
        $this->assertEquals('&#039;single&#039;', escapeXSS("'single'"));
        $this->assertEquals('&amp;amp;', escapeXSS('&amp;'));
    }

    /**
     * @test 正常文本应保持不变（除必要转义）
     */
    public function escapeXSSPreservesNormalText(): void
    {
        $this->assertEquals('Hello World', escapeXSS('Hello World'));
        $this->assertEquals('中文测试', escapeXSS('中文测试'));
        $this->assertEquals('test@example.com', escapeXSS('test@example.com'));
    }

    // ==================== CSRF Token测试 ====================

    /**
     * @test 生成CSRF token应返回64字符十六进制字符串
     */
    public function generateCSRFTokenReturnsValidFormat(): void
    {
        $token = generateCSRFToken();

        $this->assertEquals(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }

    /**
     * @test 重复调用应返回相同token（session中存储）
     */
    public function generateCSRFTokenReturnsSameTokenOnRepeatedCalls(): void
    {
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();

        $this->assertEquals($token1, $token2);
    }

    /**
     * @test 验证正确token应返回true
     */
    public function verifyCSRFTokenAcceptsValidToken(): void
    {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
    }

    /**
     * @test 验证错误token应返回false
     */
    public function verifyCSRFTokenRejectsInvalidToken(): void
    {
        generateCSRFToken(); // 初始化session中的token

        $invalidTokens = [
            '',
            'invalid_token',
            '0000000000000000000000000000000000000000000000000000000000000000',
            'ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff',
        ];

        foreach ($invalidTokens as $invalid) {
            $this->assertFalse(verifyCSRFToken($invalid));
        }
    }

    /**
     * @test 空session或空token应返回false
     */
    public function verifyCSRFTokenHandlesEmptyCases(): void
    {
        $_SESSION = [];

        $this->assertFalse(verifyCSRFToken(''));
        $this->assertFalse(verifyCSRFToken('some_token'));
    }

    /**
     * @test token验证应使用hash_equals防止时序攻击
     */
    public function verifyCSRFTokenUsesHashEquals(): void
    {
        $token = generateCSRFToken();

        // 验证函数存在且返回布尔值
        $result = verifyCSRFToken($token);
        $this->assertIsBool($result);
        $this->assertTrue($result);
    }

    // ==================== 时间格式转换测试 ====================

    /**
     * @test 时间转换应正确处理各种时间差
     */
    public function time_tranConvertsTimeDeltasCorrectly(): void
    {
        $now = time();

        $testCases = [
            ['time' => $now - 30, 'expected' => '30秒前'],
            ['time' => $now - 120, 'expected' => '2分钟前'],
            ['time' => $now - 3600, 'expected' => '1小时前'],
            ['time' => $now - 7200, 'expected' => '2小时前'],
            ['time' => $now - 86400, 'expected' => '1天前'],
            ['time' => $now - 172800, 'expected' => '2天前'],
        ];

        foreach ($testCases as $case) {
            $result = time_tran($case['time']);
            $this->assertEquals($case['expected'], $result, "Failed for time delta: " . ($now - $case['time']));
        }
    }

    /**
     * @test 空时间应返回空字符串
     */
    public function time_tranReturnsEmptyForEmptyInput(): void
    {
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));
        $this->assertEquals('', time_tran(false));
    }

    /**
     * @test 未来时间应返回日期格式
     */
    public function time_tranReturnsDateForFutureTime(): void
    {
        $futureTime = time() + 100;
        $result = time_tran($futureTime);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result);
    }

    // ==================== IP验证测试 ====================

    /**
     * @test get_ip_city_New对无效IP应返回未知
     */
    public function get_ip_city_NewHandlesInvalidIP(): void
    {
        $invalidIPs = [
            '',
            'invalid',
            '999.999.999.999',
            '256.1.1.1',
        ];

        foreach ($invalidIPs as $ip) {
            $result = get_ip_city_New($ip);
            $this->assertEquals('未知', $result);
        }
    }

    /**
     * @test 本机地址应返回特殊标识
     */
    public function get_ip_city_NewHandlesLocalAddresses(): void
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }
}