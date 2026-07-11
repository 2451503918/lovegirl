<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class FunctionUtilityTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        require_once __DIR__ . '/../../admin/Function.php';
    }

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testCheckQQValidNumbers(): void
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('999999999'));
        $this->assertTrue(checkQQ('123456789012345'));
    }

    public function testCheckQQInvalidNumbers(): void
    {
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('01234'));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ('abc'));
        $this->assertFalse(checkQQ('12a34'));
        $this->assertFalse(checkQQ(' 12345'));
        $this->assertFalse(checkQQ('12345 '));
        $this->assertFalse(checkQQ('-12345'));
        $this->assertFalse(checkQQ('12.345'));
    }

    public function testReplaceSpecialCharRemovesDangerousChars(): void
    {
        $this->assertEquals('', replaceSpecialChar("'"));
        $this->assertEquals('', replaceSpecialChar('"'));
        $this->assertEquals('', replaceSpecialChar('\\'));
        $this->assertEquals('', replaceSpecialChar('`'));
        $this->assertEquals('', replaceSpecialChar(';'));
        $this->assertEquals('abc', replaceSpecialChar("a'b\"c"));
        $this->assertEquals('normal text', replaceSpecialChar('normal text'));
        $this->assertEquals('123', replaceSpecialChar("1'2\"3"));
    }

    public function testReplaceSpecialCharSqlInjectionPatterns(): void
    {
        $this->assertEquals(' OR 1=1 --', replaceSpecialChar("' OR '1'='1' --"));
        $this->assertEquals('admin --', replaceSpecialChar("admin'; --"));
        $this->assertEquals('SELECT * FROM users', replaceSpecialChar("SELECT * FROM `users`"));
    }

    public function testEscapeXSSBasic(): void
    {
        $this->assertEquals('&lt;script&gt;', escapeXSS('<script>'));
        $this->assertEquals('&lt;/script&gt;', escapeXSS('</script>'));
        $this->assertEquals('&quot;', escapeXSS('"'));
        $this->assertEquals('&#039;', escapeXSS("'"));
        $this->assertEquals('&amp;', escapeXSS('&'));
    }

    public function testEscapeXSSCommonAttackVectors(): void
    {
        $input = '<script>alert("xss")</script>';
        $output = escapeXSS($input);
        $this->assertStringNotContainsString('<script>', $output);
        $this->assertStringContainsString('&lt;script&gt;', $output);

        $input = '<img src=x onerror=alert(1)>';
        $output = escapeXSS($input);
        $this->assertStringNotContainsString('<img', $output);
        $this->assertStringContainsString('&lt;img', $output);

        $input = "javascript:alert('xss')";
        $output = escapeXSS($input);
        $this->assertStringNotContainsString("'xss'", $output);
    }

    public function testEscapeXSSEncodedUTF8(): void
    {
        $input = '<div>你好世界</div>';
        $output = escapeXSS($input);
        $this->assertStringContainsString('你好世界', $output);
        $this->assertStringContainsString('&lt;div&gt;', $output);
    }

    public function testGenerateCSRFTokenCreatesToken(): void
    {
        $token = generateCSRFToken();
        $this->assertNotEmpty($token);
        $this->assertEquals(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]+$/', $token);
    }

    public function testGenerateCSRFTokenConsistentPerSession(): void
    {
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        $this->assertEquals($token1, $token2);
        $this->assertEquals($_SESSION['csrf_token'], $token1);
    }

    public function testVerifyCSRFTokenValidToken(): void
    {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
    }

    public function testVerifyCSRFTokenInvalidToken(): void
    {
        generateCSRFToken();
        $this->assertFalse(verifyCSRFToken('invalid_token_here'));
        $this->assertFalse(verifyCSRFToken(''));
        $this->assertFalse(verifyCSRFToken(null));
    }

    public function testVerifyCSRFTokenNoSessionToken(): void
    {
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken('some_token'));
    }

    public function testTimeTranJustNow(): void
    {
        $now = time();
        $result = time_tran($now);
        $this->assertMatchesRegularExpression('/\d+秒前/', $result);
    }

    public function testTimeTranMinutesAgo(): void
    {
        $time = time() - 180;
        $result = time_tran($time);
        $this->assertEquals('3分钟前', $result);
    }

    public function testTimeTranHoursAgo(): void
    {
        $time = time() - 7200;
        $result = time_tran($time);
        $this->assertEquals('2小时前', $result);
    }

    public function testTimeTranDaysAgo(): void
    {
        $time = time() - 86400 * 3;
        $result = time_tran($time);
        $this->assertEquals('3天前', $result);
    }

    public function testTimeTranMonthsAgo(): void
    {
        $time = time() - 2592000 * 2;
        $result = time_tran($time);
        $this->assertEquals('2月前', $result);
    }

    public function testTimeTranYearsAgo(): void
    {
        $time = time() - 31536000 * 3;
        $result = time_tran($time);
        $this->assertEquals('3年前', $result);
    }

    public function testTimeTranFutureTime(): void
    {
        $future = time() + 86400;
        $result = time_tran($future);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result);
    }

    public function testTimeTranEmptyInput(): void
    {
        $this->assertEquals('', time_tran(null));
        $this->assertEquals('', time_tran(false));
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(''));
    }

    public function testTimeTranBoundary59Seconds(): void
    {
        $time = time() - 59;
        $result = time_tran($time);
        $this->assertMatchesRegularExpression('/\d+秒前/', $result);
    }

    public function testTimeTranBoundary60Seconds(): void
    {
        $time = time() - 60;
        $result = time_tran($time);
        $this->assertEquals('1分钟前', $result);
    }

    public function testTimeTranBoundary59Minutes(): void
    {
        $time = time() - 3540;
        $result = time_tran($time);
        $this->assertEquals('59分钟前', $result);
    }

    public function testTimeTranBoundary60Minutes(): void
    {
        $time = time() - 3600;
        $result = time_tran($time);
        $this->assertEquals('1小时前', $result);
    }

    public function testTimeTranBoundary23Hours(): void
    {
        $time = time() - 82800;
        $result = time_tran($time);
        $this->assertEquals('23小时前', $result);
    }

    public function testTimeTranBoundary24Hours(): void
    {
        $time = time() - 86400;
        $result = time_tran($time);
        $this->assertEquals('1天前', $result);
    }

    public function testGetIpCityNewInvalidIP(): void
    {
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid_ip'));
        $this->assertEquals('未知', get_ip_city_New('999.999.999.999'));
        $this->assertEquals('未知', get_ip_city_New(null));
    }

    public function testGetIpCityNewReservedAddress(): void
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }
}
