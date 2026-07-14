<?php
/**
 * Tests for core utility functions in admin/Function.php
 *
 * Functions tested:
 *   - checkQQ()           - QQ号格式验证
 *   - replaceSpecialChar() - 特殊字符过滤
 *   - escapeXSS()         - XSS转义
 *   - generateCSRFToken()  - CSRF token生成
 *   - verifyCSRFToken()    - CSRF token验证
 *   - time_tran()         - 时间格式化（相对时间）
 */

require_once __DIR__ . '/TestRunner.php';

class FunctionTest
{
    public function setUp(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $_SESSION = [];
        require_once __DIR__ . '/../admin/Function.php';
    }

    public function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $_SESSION = [];
    }

    // ===== checkQQ() tests =====

    public function testCheckQQValid5DigitNumber(): void
    {
        assertTrue(checkQQ('10000'), '5位数字QQ号应有效');
    }

    public function testCheckQQValidLongNumber(): void
    {
        assertTrue(checkQQ('1234567890'), '10位数字QQ号应有效');
    }

    public function testCheckQQStartsWithZero(): void
    {
        assertFalse(checkQQ('012345'), '以0开头的QQ号应无效');
    }

    public function testCheckQQTooShort(): void
    {
        assertFalse(checkQQ('123'), '少于5位的QQ号应无效');
    }

    public function testCheckQQExactly4Digits(): void
    {
        assertFalse(checkQQ('1234'), '4位数字QQ号应无效');
    }

    public function testCheckQQEmptyString(): void
    {
        assertFalse(checkQQ(''), '空字符串应无效');
    }

    public function testCheckQQContainsLetters(): void
    {
        assertFalse(checkQQ('12345abc'), '包含字母的QQ号应无效');
    }

    public function testCheckQQContainsSpaces(): void
    {
        assertFalse(checkQQ('12345 678'), '包含空格的QQ号应无效');
    }

    public function testCheckQQContainsSpecialChars(): void
    {
        assertFalse(checkQQ('12345!'), '包含特殊字符的QQ号应无效');
    }

    public function testCheckQQNull(): void
    {
        assertFalse(checkQQ(null), 'null应无效');
    }

    // ===== replaceSpecialChar() tests =====

    public function testReplaceSpecialCharRemovesSingleQuote(): void
    {
        assertEquals("hello world", replaceSpecialChar("hello 'world"));
    }

    public function testReplaceSpecialCharRemovesDoubleQuote(): void
    {
        assertEquals("hello world", replaceSpecialChar('hello "world'));
    }

    public function testReplaceSpecialCharRemovesBackslash(): void
    {
        assertEquals("hello world", replaceSpecialChar("hello \\world"));
    }

    public function testReplaceSpecialCharRemovesBacktick(): void
    {
        assertEquals("hello world", replaceSpecialChar("hello `world"));
    }

    public function testReplaceSpecialCharRemovesSemicolon(): void
    {
        assertEquals("hello world", replaceSpecialChar("hello ;world"));
    }

    public function testReplaceSpecialCharMultipleChars(): void
    {
        assertEquals("hello world", replaceSpecialChar("h'e\"l\\l`o; world"));
    }

    public function testReplaceSpecialCharCleanStringUnchanged(): void
    {
        assertEquals("hello world", replaceSpecialChar("hello world"));
    }

    public function testReplaceSpecialCharEmptyString(): void
    {
        assertEquals("", replaceSpecialChar(""));
    }

    public function testReplaceSpecialCharOnlySpecialChars(): void
    {
        assertEquals("", replaceSpecialChar("'\"\\`;"));
    }

    public function testReplaceSpecialCharSqlInjectionAttempt(): void
    {
        $input = "1' OR '1'='1";
        $result = replaceSpecialChar($input);
        assertFalse(strpos($result, "'") !== false, '应移除单引号防止SQL注入');
    }

    // ===== escapeXSS() tests =====

    public function testEscapeXSSEscapesScriptTag(): void
    {
        $input = '<script>alert("xss")</script>';
        $result = escapeXSS($input);
        assertStringContainsString('&lt;script&gt;', $result);
    }

    public function testEscapeXSSEscapesDoubleQuotes(): void
    {
        $input = 'hello "world"';
        $result = escapeXSS($input);
        assertStringContainsString('&quot;', $result);
    }

    public function testEscapeXSSEscapesSingleQuotes(): void
    {
        $input = "hello 'world'";
        $result = escapeXSS($input);
        assertStringContainsString('&#039;', $result);
    }

    public function testEscapeXSSEscapesAmpersand(): void
    {
        $input = 'hello & world';
        $result = escapeXSS($input);
        assertStringContainsString('&amp;', $result);
    }

    public function testEscapeXSSEscapesOnErrorAttribute(): void
    {
        $input = '<img src=x onerror="alert(1)">';
        $result = escapeXSS($input);
        assertStringContainsString('&lt;img', $result, 'img标签应被转义为纯文本');
        assertStringContainsString('&quot;', $result, '属性值中的引号应被转义');
    }

    public function testEscapeXSSCleanStringUnchanged(): void
    {
        $input = 'Hello, World! 你好世界';
        $result = escapeXSS($input);
        assertEquals($input, $result);
    }

    public function testEscapeXSSEmptyString(): void
    {
        assertEquals('', escapeXSS(''));
    }

    public function testEscapeXSSUtf8Multibyte(): void
    {
        $input = '中文测试<script>alert(1)</script>';
        $result = escapeXSS($input);
        assertStringContainsString('中文测试', $result);
        assertStringContainsString('&lt;script&gt;', $result);
    }

    // ===== generateCSRFToken() / verifyCSRFToken() tests =====

    public function testGenerateCSRFTokenReturnsString(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token = generateCSRFToken();
        assertNotEmpty($token);
        assertTrue(is_string($token));
    }

    public function testGenerateCSRFTokenIsHexString(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token = generateCSRFToken();
        assertMatchesRegularExpression('/^[a-f0-9]+$/', $token);
    }

    public function testGenerateCSRFTokenHasEntropy(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token = generateCSRFToken();
        assertGreaterThan(32, strlen($token));
    }

    public function testGenerateCSRFTokenConsistent(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        assertEquals($token1, $token2, '同一会话内两次生成应返回相同token');
    }

    public function testVerifyCSRFTokenValid(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token = generateCSRFToken();
        assertTrue(verifyCSRFToken($token), '正确的token应验证通过');
    }

    public function testVerifyCSRFTokenInvalid(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        generateCSRFToken();
        assertFalse(verifyCSRFToken('invalid_token'), '错误的token应验证失败');
    }

    public function testVerifyCSRFTokenEmpty(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        generateCSRFToken();
        assertFalse(verifyCSRFToken(''), '空token应验证失败');
    }

    public function testVerifyCSRFTokenNoSessionToken(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        assertFalse(verifyCSRFToken('some_token'), '无会话token时应验证失败');
    }

    public function testVerifyCSRFTokenTimingSafe(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token = generateCSRFToken();
        assertTrue(verifyCSRFToken($token));
        $similar = substr($token, 0, -1) . 'z';
        if ($similar !== $token) {
            assertFalse(verifyCSRFToken($similar), '相似但不同的token应验证失败');
        }
    }

    // ===== time_tran() tests =====

    public function testTimeTranEmptyTime(): void
    {
        assertEquals('', time_tran(0));
    }

    public function testTimeTranFalseTime(): void
    {
        assertEquals('', time_tran(false));
    }

    public function testTimeTranJustNowSeconds(): void
    {
        $result = time_tran(time() - 30);
        assertStringContainsString('秒前', $result);
    }

    public function testTimeTranOneMinuteAgo(): void
    {
        $result = time_tran(time() - 120);
        assertStringContainsString('分钟前', $result);
    }

    public function testTimeTranOneHourAgo(): void
    {
        $result = time_tran(time() - 7200);
        assertStringContainsString('小时前', $result);
    }

    public function testTimeTranOneDayAgo(): void
    {
        $result = time_tran(time() - 86400 * 2);
        assertStringContainsString('天前', $result);
    }

    public function testTimeTranOneMonthAgo(): void
    {
        $result = time_tran(time() - 86400 * 40);
        assertStringContainsString('月前', $result);
    }

    public function testTimeTranOneYearAgo(): void
    {
        $result = time_tran(time() - 86400 * 400);
        assertStringContainsString('年前', $result);
    }

    public function testTimeTranFutureTime(): void
    {
        $result = time_tran(time() + 86400);
        assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2}/', $result);
    }

    public function testTimeTranBoundary59Seconds(): void
    {
        $result = time_tran(time() - 59);
        assertStringContainsString('秒前', $result);
    }

    public function testTimeTranBoundary60Seconds(): void
    {
        $result = time_tran(time() - 60);
        assertStringContainsString('分钟前', $result);
    }

    public function testTimeTranBoundary59Minutes(): void
    {
        $result = time_tran(time() - 59 * 60);
        assertStringContainsString('分钟前', $result);
    }

    public function testTimeTranBoundary60Minutes(): void
    {
        $result = time_tran(time() - 60 * 60);
        assertStringContainsString('小时前', $result);
    }

    public function testTimeTranBoundary23Hours(): void
    {
        $result = time_tran(time() - 23 * 3600);
        assertStringContainsString('小时前', $result);
    }

    public function testTimeTranBoundary24Hours(): void
    {
        $result = time_tran(time() - 86400);
        assertStringContainsString('天前', $result);
    }

    public function testTimeTranNumericString(): void
    {
        $result = time_tran((string)(time() - 3600));
        assertStringContainsString('小时前', $result);
    }
}
