<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the utility functions in admin/Function.php.
 *
 * Function.php is the most widely-included helper module in the project
 * (consumed by admin panels, the message API, and most service endpoints).
 * Any regression in its input-validation routines can corrupt user data
 * or weaken XSS/CSRF protection across the entire app.
 */
#[CoversFunction('checkQQ')]
#[CoversFunction('replaceSpecialChar')]
#[CoversFunction('escapeXSS')]
#[CoversFunction('time_tran')]
#[CoversFunction('get_ip_city_New')]
#[CoversFunction('generateCSRFToken')]
#[CoversFunction('verifyCSRFToken')]
final class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        // Wipe any session state so CSRF tests start with no pre-existing
        // token. session_start() is invoked by Function.php itself.
        $_SESSION = [];
    }

    // ---------------------------------------------------------------------
    // checkQQ
    // ---------------------------------------------------------------------

    public function testCheckQQAcceptsTypicalChineseQQNumbers(): void
    {
        // The regex requires: leading digit 1-9, then 4+ more digits.
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('9999999999'));
    }

    public function testCheckQQRejectsZeroLeading(): void
    {
        // 0 is not in [1-9], and a leading zero on a 5+ digit number is
        // explicitly disallowed by the original regex.
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('01234'));
    }

    public function testCheckQQRejectsTooShort(): void
    {
        // Minimum length is 5 (1 lead + 4 more).
        $this->assertFalse(checkQQ('1'));
        $this->assertFalse(checkQQ('1234'));
    }

    public function testCheckQQRejectsNonDigits(): void
    {
        $this->assertFalse(checkQQ('1234a'));
        $this->assertFalse(checkQQ('abcde'));
        $this->assertFalse(checkQQ('12 345'));
        $this->assertFalse(checkQQ(''));
    }

    // ---------------------------------------------------------------------
    // replaceSpecialChar
    // ---------------------------------------------------------------------

    public function testReplaceSpecialCharStripsDangerousPunctuation(): void
    {
        // Single quote, double quote, backtick, and semicolon are exactly
        // the chars that allow SQL-injection / template-injection escapes
        // to be smuggled into otherwise-escaped strings.
        $this->assertSame('abc', replaceSpecialChar("a'b'c"));
        $this->assertSame('abc', replaceSpecialChar('a"b"c'));
        $this->assertSame('abc', replaceSpecialChar('a`b`c'));
        $this->assertSame('abc', replaceSpecialChar('a;b;c'));
    }

    public function testReplaceSpecialCharStripsBackslash(): void
    {
        // The regex explicitly includes \\\\, so backslashes must be removed.
        $this->assertSame('abc', replaceSpecialChar('a\\b\\c'));
    }

    public function testReplaceSpecialCharPreservesSafeCharacters(): void
    {
        $this->assertSame('hello-world_2026.cn', replaceSpecialChar('hello-world_2026.cn'));
        $this->assertSame('普通文本', replaceSpecialChar('普通文本'));
        $this->assertSame('', replaceSpecialChar(''));
    }

    public function testReplaceSpecialCharHandlesMixedInput(): void
    {
        $this->assertSame('normalword', replaceSpecialChar("normal'\"`;\\word"));
    }

    // ---------------------------------------------------------------------
    // escapeXSS
    // ---------------------------------------------------------------------

    public function testEscapeXSSEncodesScriptTag(): void
    {
        $this->assertSame(
            '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;',
            escapeXSS('<script>alert("xss")</script>')
        );
    }

    public function testEscapeXSSEncodesAmpersand(): void
    {
        // ENT_QUOTES means both single and double quotes are encoded.
        $this->assertSame('a &amp; b', escapeXSS('a & b'));
        $this->assertSame('Tom &amp; Jerry', escapeXSS('Tom & Jerry'));
    }

    public function testEscapeXSSEncodesBothQuoteStyles(): void
    {
        $this->assertSame('it&#039;s', escapeXSS("it's"));
        $this->assertSame('say &quot;hi&quot;', escapeXSS('say "hi"'));
    }

    public function testEscapeXSSLeavesPlainTextUntouched(): void
    {
        $this->assertSame('hello world', escapeXSS('hello world'));
        $this->assertSame('', escapeXSS(''));
    }

    // ---------------------------------------------------------------------
    // time_tran
    // ---------------------------------------------------------------------

    public function testTimeTranReturnsEmptyStringForFalsyInput(): void
    {
        $this->assertSame('', time_tran(0));
        $this->assertSame('', time_tran(false));
    }

    public function testTimeTranFormatsFutureTimestampAsDate(): void
    {
        // Future times fall through to a Y-m-d string (cannot use the
        // relative buckets because t would be negative).
        $future = time() + 86400 * 365;
        $this->assertSame(date('Y-m-d', $future), time_tran($future));
    }

    public function testTimeTranBuckets(): void
    {
        $now = time();

        $this->assertSame('5秒前', time_tran($now - 5));
        $this->assertSame('59秒前', time_tran($now - 59));

        $this->assertSame('1分钟前', time_tran($now - 60));
        $this->assertSame('2分钟前', time_tran($now - 120));
        $this->assertSame('59分钟前', time_tran($now - 59 * 60));

        $this->assertSame('1小时前', time_tran($now - 3600));
        $this->assertSame('23小时前', time_tran($now - 23 * 3600));

        $this->assertSame('1天前', time_tran($now - 86400));
        $this->assertSame('29天前', time_tran($now - 29 * 86400));

        $this->assertSame('1月前', time_tran($now - 31 * 86400));
        $this->assertSame('11月前', time_tran($now - 350 * 86400));

        $this->assertSame('1年前', time_tran($now - 366 * 86400));
        $this->assertSame('5年前', time_tran($now - 5 * 366 * 86400));
    }

    public function testTimeTranCoversBucketBoundaries(): void
    {
        $now = time();
        // Exact boundary at 60s flips from "秒前" to "分钟前".
        $this->assertSame('1分钟前', time_tran($now - 60));
        // Exact boundary at 3600s flips from "分钟前" to "小时前".
        $this->assertSame('1小时前', time_tran($now - 3600));
    }

    // ---------------------------------------------------------------------
    // get_ip_city_New
    // ---------------------------------------------------------------------

    public function testGetIpCityNewReturnsUnknownForEmptyIp(): void
    {
        $this->assertSame('未知', get_ip_city_New(''));
    }

    public function testGetIpCityNewReturnsUnknownForInvalidIp(): void
    {
        $this->assertSame('未知', get_ip_city_New('not-an-ip'));
        $this->assertSame('未知', get_ip_city_New('999.999.999.999'));
        $this->assertSame('未知', get_ip_city_New('1.2.3'));
    }

    public function testGetIpCityNewReturnsLocalhostForIPv4Loopback(): void
    {
        $this->assertSame('本机', get_ip_city_New('127.0.0.1'));
    }

    public function testGetIpCityNewReturnsLocalhostForIPv6Loopback(): void
    {
        $this->assertSame('本机', get_ip_city_New('::1'));
    }

    public function testGetIpCityNewDoesNotThrowOnInvalidIpWithUnicodeChars(): void
    {
        // filter_var must reject these before any curl call is made.
        $this->assertSame('未知', get_ip_city_New('1.2.3.<script>'));
    }

    // ---------------------------------------------------------------------
    // CSRF token roundtrip
    // ---------------------------------------------------------------------

    public function testGenerateCSRFTokenIsStableAcrossCalls(): void
    {
        $a = generateCSRFToken();
        $b = generateCSRFToken();
        // Once the session has a token, subsequent calls must return the
        // same value (avoids invalidating in-flight forms).
        $this->assertSame($a, $b);
        $this->assertNotEmpty($a);
        $this->assertSame(64, strlen($a), 'CSRF token must be 32 random bytes hex-encoded');
    }

    public function testVerifyCSRFTokenAcceptsMatchingToken(): void
    {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
    }

    public function testVerifyCSRFTokenRejectsDifferentToken(): void
    {
        generateCSRFToken();
        $this->assertFalse(verifyCSRFToken('a-completely-different-token'));
    }

    public function testVerifyCSRFTokenRejectsEmptyToken(): void
    {
        generateCSRFToken();
        $this->assertFalse(verifyCSRFToken(''));
    }

    public function testVerifyCSRFTokenRejectsWhenSessionHasNoToken(): void
    {
        // session has no csrf_token stored
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken('any-token'));
    }

    public function testVerifyCSRFTokenIsConstantTimeSafe(): void
    {
        // The implementation must use hash_equals to prevent timing
        // attacks. We assert on behaviour: a same-length wrong token is
        // still rejected, but no warning is raised. (This is a smoke
        // test for the comparison primitive; the timing property itself
        // is enforced by hash_equals in the source.)
        generateCSRFToken();
        $validToken = $_SESSION['csrf_token'];
        $sameLength = str_repeat('a', strlen($validToken));
        $this->assertFalse(verifyCSRFToken($sameLength));
    }
}
