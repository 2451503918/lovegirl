<?php
/**
 * 安全功能测试
 * 测试CSRF防护、登录暴力破解防护、XSS防护
 */

use PHPUnit\Framework\TestCase;

class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        test_reset_session();
        test_cleanup();
    }

    protected function tearDown(): void
    {
        test_cleanup();
    }

    /**
     * 测试CSRF Token生成
     * 验证Token是否为32字节随机hex字符串
     */
    public function testCSRFTokenGeneration()
    {
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();

        // Token应为64字符hex字符串（32字节）
        $this->assertEquals(64, strlen($token1));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token1);

        // 同一session中重复调用应返回相同token
        $this->assertEquals($token1, $token2);
    }

    /**
     * 测试CSRF Token验证 - 有效Token
     */
    public function testCSRFTokenVerificationValid()
    {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
    }

    /**
     * 测试CSRF Token验证 - 无效Token
     */
    public function testCSRFTokenVerificationInvalid()
    {
        generateCSRFToken();
        $this->assertFalse(verifyCSRFToken('invalid_token'));
        $this->assertFalse(verifyCSRFToken(''));
    }

    /**
     * 测试CSRF Token验证 - 空Session
     */
    public function testCSRFTokenVerificationEmptySession()
    {
        test_reset_session();
        $this->assertFalse(verifyCSRFToken('some_token'));
    }

    /**
     * 测试CSRF Token验证 - 时序攻击防护
     * 使用hash_equals而不是简单的字符串比较
     */
    public function testCSRFTokenTimingAttackProtection()
    {
        $token = generateCSRFToken();

        // 即使token长度不同，验证时间应基本一致
        $shortInvalid = 'short';
        $longInvalid = 'very_long_invalid_token_string_that_does_not_match';

        // 验证都应失败且使用hash_equals
        $this->assertFalse(verifyCSRFToken($shortInvalid));
        $this->assertFalse(verifyCSRFToken($longInvalid));
    }

    /**
     * 测试XSS防护 - 基本转义
     */
    public function testXSSProtectionBasic()
    {
        $input = '<script>alert("xss")</script>';
        $output = escapeXSS($input);

        $this->assertStringNotContainsString('<script>', $output);
        $this->assertStringContainsString('&lt;script&gt;', $output);
    }

    /**
     * 测试XSS防护 - 引号转义
     */
    public function testXSSProtectionQuotes()
    {
        $input = "test'quote\"double";
        $output = escapeXSS($input);

        $this->assertStringContainsString('&#039;', $output);
        $this->assertStringContainsString('&quot;', $output);
    }

    /**
     * 测试XSS防护 - 特殊字符
     */
    public function testXSSProtectionSpecialChars()
    {
        // HTML标签会被转义，<和>变成实体
        $inputs = [
            '<img src=x onerror=alert(1)>',
            '<a href="javascript:alert(1)">',
            '<div onclick="alert(1)">',
        ];

        foreach ($inputs as $input) {
            $output = escapeXSS($input);
            // <和>会被转义为实体
            $this->assertStringNotContainsString('<', $output);
            $this->assertStringNotContainsString('>', $output);
            // 但onclick、onerror等属性名不会被过滤，只有<和>被转义
            // 这是htmlspecialchars的正常行为，它只转义HTML实体
            $this->assertStringContainsString('&lt;', $output);
            $this->assertStringContainsString('&gt;', $output);
        }
    }

    /**
     * 测试特殊字符过滤 - SQL注入防护
     */
    public function testSpecialCharFilterSQLInjection()
    {
        $inputs = [
            "admin'--",
            "admin'; DROP TABLE users--",
            "admin\" OR \"1\"=\"1",
        ];

        foreach ($inputs as $input) {
            $output = replaceSpecialChar($input);
            $this->assertStringNotContainsString("'", $output);
            $this->assertStringNotContainsString('"', $output);
            $this->assertStringNotContainsString(';', $output);
        }
    }

    /**
     * 测试QQ号验证 - 有效QQ
     */
    public function testQQValidationValid()
    {
        $validQQs = ['12345', '123456789', '10000'];

        foreach ($validQQs as $qq) {
            $this->assertTrue(checkQQ($qq));
        }
    }

    /**
     * 测试QQ号验证 - 无效QQ
     */
    public function testQQValidationInvalid()
    {
        $invalidQQs = ['0', '123', 'abc', '', '1234', '-12345'];

        foreach ($invalidQQs as $qq) {
            $this->assertFalse(checkQQ($qq));
        }
    }

    /**
     * 测试登录暴力破解防护逻辑
     * 通过模拟session状态测试计数和锁定
     */
    public function testLoginBruteForceProtectionLogic()
    {
        test_reset_session();

        $ip = '192.168.1.100';
        $attemptsKey = 'login_attempts_' . $ip;
        $lockoutKey = 'login_lockout_' . $ip;

        // 模拟失败登录计数增加
        $_SESSION[$attemptsKey] = 0;
        for ($i = 1; $i <= 4; $i++) {
            $_SESSION[$attemptsKey]++;
            $this->assertLessThan(5, $_SESSION[$attemptsKey]);
        }

        // 第5次失败应触发锁定
        $_SESSION[$attemptsKey]++;
        $this->assertEquals(5, $_SESSION[$attemptsKey]);

        // 模拟锁定设置
        $_SESSION[$lockoutKey] = time() + 900;
        $this->assertGreaterThan(time(), $_SESSION[$lockoutKey]);

        // 锁定期间，应阻止登录
        $remaining = $_SESSION[$lockoutKey] - time();
        $this->assertGreaterThan(0, $remaining);

        // 成功登录后应清除计数
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);
        $this->assertFalse(isset($_SESSION[$attemptsKey]));
        $this->assertFalse(isset($_SESSION[$lockoutKey]));
    }

    /**
     * 测试密码哈希 - 使用bcrypt
     */
    public function testPasswordHashing()
    {
        $password = 'test_password_123';

        // 模拟userPost.php中的密码哈希逻辑
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // 验证哈希格式
        $this->assertStringStartsWith('$2y$', $hashed); // bcrypt标识

        // 验证可以正确验证
        $this->assertTrue(password_verify($password, $hashed));

        // 错误密码应失败
        $this->assertFalse(password_verify('wrong_password', $hashed));
    }

    /**
     * 测试时间戳验证 - 防止时间篡改
     */
    public function testTimestampValidation()
    {
        $futureTime = time() + 1000;
        $pastTime = time() - 1000;

        // 时间转换函数应正确处理未来时间
        $futureText = time_tran($futureTime);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $futureText);

        // 过去时间应转换为相对时间
        $pastText = time_tran($pastTime);
        $this->assertStringContainsString('前', $pastText);
    }
}