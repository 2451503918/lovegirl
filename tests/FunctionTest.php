<?php

use PHPUnit\Framework\TestCase;

/**
 * 测试 admin/Function.php 中的核心工具函数
 * 重点覆盖：输入验证、XSS防护、时间格式化等关键逻辑路径
 */
class FunctionTest extends TestCase
{
    private $originalFunctions;

    protected function setUp(): void
    {
        parent::setUp();
        // 引入函数文件
        require_once __DIR__ . '/../admin/Function.php';
    }

    /**
     * 测试 checkQQ 函数 - 验证QQ号码格式
     * 风险：错误的验证可能导致非法QQ号被接受或合法QQ号被拒绝
     */
    public function testCheckQQValidNumbers(): void
    {
        // 合法QQ号：5-11位数字，首位不为0
        $this->assertTrue(checkQQ('10001'));
        $this->assertTrue(checkQQ('123456'));
        $this->assertTrue(checkQQ('1234567890'));
        $this->assertTrue(checkQQ('99999999999')); // 11位
    }

    public function testCheckQQInvalidNumbers(): void
    {
        // 非法QQ号
        $this->assertFalse(checkQQ('012345'));     // 首位为0
        $this->assertFalse(checkQQ('1234'));       // 少于5位
        // 注意：当前函数正则 /^[1-9][0-9]{4,}$/ 没有上限限制
        // 12位数字也会通过验证，这可能是潜在的业务逻辑风险
        $this->assertTrue(checkQQ('123456789012')); // 当前函数接受任意长度>=5
        $this->assertFalse(checkQQ('12345a'));      // 含字母
        $this->assertFalse(checkQQ(''));           // 空字符串
        $this->assertFalse(checkQQ('abcde'));      // 纯字母
    }

    public function testCheckQQBoundaryConditions(): void
    {
        // 边界条件：最小和最大有效值
        $this->assertTrue(checkQQ('10000'));       // 最小5位
        $this->assertFalse(checkQQ('9999'));       // 4位无效
    }

    /**
     * 测试 replaceSpecialChar 函数 - 特殊字符过滤
     * 风险：过滤不完整可能导致SQL注入或XSS风险
     */
    public function testReplaceSpecialCharRemovesDangerous(): void
    {
        // 应被移除的危险字符
        $this->assertEquals('', replaceSpecialChar("'"));
        $this->assertEquals('', replaceSpecialChar('"'));
        $this->assertEquals('', replaceSpecialChar('`'));
        $this->assertEquals('', replaceSpecialChar(';'));
        $this->assertEquals('', replaceSpecialChar("';"));
    }

    public function testReplaceSpecialCharPreservesSafe(): void
    {
        // 应保留的安全字符
        $this->assertEquals('abc123', replaceSpecialChar('abc123'));
        $this->assertEquals('hello world', replaceSpecialChar('hello world'));
        $this->assertEquals('中文测试', replaceSpecialChar('中文测试'));
        $this->assertEquals('test@example.com', replaceSpecialChar('test@example.com'));
    }

    public function testReplaceSpecialCharEdgeCases(): void
    {
        // 边界情况
        $this->assertEquals('', replaceSpecialChar(''));
        $this->assertEquals('   ', replaceSpecialChar("' \" ` ;"));
    }

    /**
     * 测试 escapeXSS 函数 - XSS防护
     * 风险：XSS防护不足可能导致存储型XSS攻击
     */
    public function testEscapeXSSEncodesHtml(): void
    {
        $this->assertEquals('&lt;script&gt;', escapeXSS('<script>'));
        $this->assertEquals('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', escapeXSS("<script>alert('xss')</script>"));
        $this->assertEquals('&amp;', escapeXSS('&'));
        $this->assertEquals('&quot;', escapeXSS('"'));
        $this->assertEquals('&#039;', escapeXSS("'"));
    }

    public function testEscapeXSSPreservesText(): void
    {
        // 普通文本应保持不变
        $this->assertEquals('hello world', escapeXSS('hello world'));
        $this->assertEquals('中文内容', escapeXSS('中文内容'));
        $this->assertEquals('123456', escapeXSS('123456'));
    }

    /**
     * 测试 time_tran 函数 - 时间格式化
     * 风险：时间计算错误可能导致负数或错误的相对时间显示
     */
    public function testTimeTranRelativeTimes(): void
    {
        $now = time();

        // 刚刚（不到1分钟）
        $this->assertEquals('0秒前', time_tran($now));

        // 30秒前
        $this->assertEquals('30秒前', time_tran($now - 30));

        // 59秒前
        $this->assertEquals('59秒前', time_tran($now - 59));

        // 1分钟前（约60秒）
        $this->assertEquals('1分钟前', time_tran($now - 60));

        // 30分钟前
        $this->assertEquals('30分钟前', time_tran($now - 1800));

        // 1小时前
        $this->assertEquals('1小时前', time_tran($now - 3600));

        // 12小时前
        $this->assertEquals('12小时前', time_tran($now - 43200));

        // 1天前
        $this->assertEquals('1天前', time_tran($now - 86400));

        // 29天前
        $this->assertEquals('29天前', time_tran($now - 2505600));

        // 1月前（约30天）
        $this->assertEquals('1月前', time_tran($now - 2592000));

        // 11月前
        $this->assertEquals('11月前', time_tran($now - 28512000));

        // 1年前
        $this->assertEquals('1年前', time_tran($now - 31536000));
    }

    public function testTimeTranEdgeCases(): void
    {
        // 零值
        $this->assertEquals('', time_tran(0));

        // 未来时间（负数差值）应显示为日期格式
        $future = time() + 100000;
        $result = time_tran($future);
        $this->assertNotEquals('', $result);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result);
    }

    /**
     * 测试 CSRF Token 函数
     * 风险：CSRF防护不足可导致跨站请求伪造攻击
     */
    public function testGenerateCSRFTokenLength(): void
    {
        // 启动session以测试token生成
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['csrf_token'] = null;
        $token = generateCSRFToken();

        // Token应为64字符的十六进制字符串（32字节的hex编码）
        $this->assertEquals(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }

    public function testVerifyCSRFTokenValid(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['csrf_token'] = 'test_token_12345';
        $this->assertTrue(verifyCSRFToken('test_token_12345'));
    }

    public function testVerifyCSRFTokenInvalid(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['csrf_token'] = 'test_token_12345';
        $this->assertFalse(verifyCSRFToken('wrong_token'));
        $this->assertFalse(verifyCSRFToken(''));
    }

    public function testVerifyCSRFTokenEmptySession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['csrf_token'] = null;
        $this->assertFalse(verifyCSRFToken('any_token'));
    }
}
