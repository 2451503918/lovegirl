<?php
/**
 * Core utility function tests for admin/Function.php
 * Covers security-critical paths: input validation, XSS filtering, CSRF, time formatting.
 */

// Ensure session is available for CSRF token tests
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/../admin/Function.php';

use PHPUnit\Framework\TestCase;

final class FunctionTest extends TestCase
{
    // ==================== checkQQ ====================

    public function testCheckQQAcceptsValidFiveDigitQQ(): void
    {
        $this->assertTrue(checkQQ('12345'));
    }

    public function testCheckQQAcceptsValidLongQQ(): void
    {
        $this->assertTrue(checkQQ('10000000000'));
    }

    public function testCheckQQRejectsFourDigits(): void
    {
        $this->assertFalse(checkQQ('1234'));
    }

    public function testCheckQQRejectsEmptyString(): void
    {
        $this->assertFalse(checkQQ(''));
    }

    public function testCheckQQRejectsNonNumeric(): void
    {
        $this->assertFalse(checkQQ('12a45'));
    }

    public function testCheckQQRejectsLeadingZero(): void
    {
        $this->assertFalse(checkQQ('012345'));
    }

    // ==================== replaceSpecialChar ====================

    public function testReplaceSpecialCharRemovesQuotes(): void
    {
        $this->assertSame('hello world', replaceSpecialChar("hello 'world'"));
    }

    public function testReplaceSpecialCharRemovesBacktickAndSemicolon(): void
    {
        $this->assertSame('drop table users', replaceSpecialChar('`drop table users;`'));
    }

    public function testReplaceSpecialCharRemovesBackslash(): void
    {
        $this->assertSame('path to file', replaceSpecialChar('path\\ to file'));
    }

    public function testReplaceSpecialCharLeavesSafeCharacters(): void
    {
        $input = 'Hello, 世界! @#$%^&*()_+-=[]{}|;:,.<>?/~`测试';
        // Only \'"\`; are removed
        $expected = 'Hello, 世界! @#$%^&*()_+-=[]{}|:,.<>?/~测试';
        $this->assertSame($expected, replaceSpecialChar($input));
    }

    // ==================== escapeXSS ====================

    public function testEscapeXSSEscapesScriptTag(): void
    {
        $input = '<script>alert(1)</script>';
        $expected = '&lt;script&gt;alert(1)&lt;/script&gt;';
        $this->assertSame($expected, escapeXSS($input));
    }

    public function testEscapeXSSEscapesQuotes(): void
    {
        $input = '"onclick="evil()';
        $expected = '&quot;onclick=&quot;evil()';
        $this->assertSame($expected, escapeXSS($input));
    }

    public function testEscapeXSSLeavesPlainText(): void
    {
        $input = 'Hello, 世界!';
        $this->assertSame($input, escapeXSS($input));
    }

    // ==================== CSRF Token ====================

    public function testGenerateCSRFTokenCreatesToken(): void
    {
        $_SESSION = [];
        $token = generateCSRFToken();
        $this->assertNotEmpty($token);
        $this->assertSame(64, strlen($token)); // 32 bytes = 64 hex chars
        $this->assertSame($token, $_SESSION['csrf_token']);
    }

    public function testGenerateCSRFTokenReturnsExistingToken(): void
    {
        $_SESSION = ['csrf_token' => 'existing_token_12345'];
        $token = generateCSRFToken();
        $this->assertSame('existing_token_12345', $token);
    }

    public function testVerifyCSRFTokenValid(): void
    {
        $_SESSION = ['csrf_token' => 'abc123'];
        $this->assertTrue(verifyCSRFToken('abc123'));
    }

    public function testVerifyCSRFTokenInvalid(): void
    {
        $_SESSION = ['csrf_token' => 'abc123'];
        $this->assertFalse(verifyCSRFToken('wrong_token'));
    }

    public function testVerifyCSRFTokenEmptySession(): void
    {
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken('abc123'));
    }

    public function testVerifyCSRFTokenEmptyToken(): void
    {
        $_SESSION = ['csrf_token' => 'abc123'];
        $this->assertFalse(verifyCSRFToken(''));
    }

    // ==================== time_tran ====================

    public function testTimeTranReturnsEmptyForZero(): void
    {
        $this->assertSame('', time_tran(0));
    }

    public function testTimeTranReturnsEmptyForFalse(): void
    {
        $this->assertSame('', time_tran(false));
    }

    public function testTimeTranFutureReturnsDate(): void
    {
        $future = time() + 86400;
        $result = time_tran($future);
        $this->assertSame(date('Y-m-d', $future), $result);
    }

    public function testTimeTranSecondsAgo(): void
    {
        $past = time() - 30;
        $result = time_tran($past);
        $this->assertStringEndsWith('秒前', $result);
        $this->assertStringStartsWith('30', $result);
    }

    public function testTimeTranMinutesAgo(): void
    {
        $past = time() - 120;
        $result = time_tran($past);
        $this->assertStringEndsWith('分钟前', $result);
        $this->assertStringStartsWith('2', $result);
    }

    public function testTimeTranHoursAgo(): void
    {
        $past = time() - 7200;
        $result = time_tran($past);
        $this->assertStringEndsWith('小时前', $result);
        $this->assertStringStartsWith('2', $result);
    }

    public function testTimeTranDaysAgo(): void
    {
        $past = time() - 172800; // 2 days
        $result = time_tran($past);
        $this->assertStringEndsWith('天前', $result);
        $this->assertStringStartsWith('2', $result);
    }

    public function testTimeTranMonthsAgo(): void
    {
        $past = time() - 5184000; // ~60 days
        $result = time_tran($past);
        $this->assertStringEndsWith('月前', $result);
    }

    public function testTimeTranYearsAgo(): void
    {
        $past = time() - 31622400; // ~366 days
        $result = time_tran($past);
        $this->assertStringEndsWith('年前', $result);
    }
}
