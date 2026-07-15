<?php
/**
 * Tests for shared utility functions in admin/Function.php.
 *
 * These functions are used widely downstream (services/message.php,
 * services/photo-list.php, services/chat-data.php, services/interaction.php,
 * etc.). A regression here would silently corrupt user input handling,
 * XSS protection and Chinese-character time formatting across the site.
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/FunctionTestBootstrap.php';

final class FunctionTest extends TestCase
{
    protected function execute(): void
    {
        /* ---------- checkQQ() ---------- */
        // Valid: starts with non-zero digit and is at least 5 digits.
        $this->assertTrue(checkQQ('12345'), '5-digit QQ is valid');
        $this->assertTrue(checkQQ('10000'), 'minimum length 5 starts at 10000');
        $this->assertTrue(checkQQ('9999999999'), 'long numeric QQ is valid');

        // Invalid: leading zero, non-numeric, too short, empty.
        $this->assertFalse(checkQQ('01234'), 'leading zero is invalid');
        $this->assertFalse(checkQQ('1234'), 'four-digit number is invalid');
        $this->assertFalse(checkQQ('abcde'), 'alphabetic is invalid');
        $this->assertFalse(checkQQ(''), 'empty string is invalid');
        $this->assertFalse(checkQQ('1234a'), 'mixed alphanumeric is invalid');
        $this->assertFalse(checkQQ(' 12345'), 'leading whitespace is invalid');

        /* ---------- replaceSpecialChar() ---------- */
        $this->assertEquals('hello world', replaceSpecialChar("hello world"), 'plain text passes through');
        $this->assertEquals('hello world', replaceSpecialChar("hello' world"), 'single quote stripped');
        $this->assertEquals('hello world', replaceSpecialChar('hello" world'), 'double quote stripped');
        $this->assertEquals('drop semicolon', replaceSpecialChar('drop; semicolon'), 'semicolon stripped');
        $this->assertEquals('drop  backtick', replaceSpecialChar('drop ` backtick'), 'backtick stripped');
        $this->assertEquals('ab', replaceSpecialChar("a'b"), 'single quote stripped');
        $this->assertEquals('ab', replaceSpecialChar('a"b'), 'double quote stripped');
        $this->assertEquals('ab', replaceSpecialChar('a;b'), 'semicolon stripped');
        $this->assertEquals('ab', replaceSpecialChar('a\\b'), 'backslash stripped');
        $this->assertEquals('ab', replaceSpecialChar('a`b'), 'backtick stripped');
        $this->assertEquals('', replaceSpecialChar("'\"`;\\"), 'all five dangerous chars stripped in one pass');
        // Other special chars are preserved.
        $this->assertEquals('a<b>c', replaceSpecialChar('a<b>c'), 'angle brackets preserved');
        $this->assertEquals('a/b', replaceSpecialChar('a/b'), 'slash preserved');
        $this->assertEquals('safe text 123', replaceSpecialChar('safe text 123'), 'safe text unchanged');

        /* ---------- escapeXSS() ---------- */
        $this->assertEquals('&lt;script&gt;', escapeXSS('<script>'), 'angle brackets escaped');
        $this->assertEquals('&quot;hi&quot;', escapeXSS('"hi"'), 'double quotes escaped');
        $this->assertEquals('&#039;hi&#039;', escapeXSS("'hi'"), 'single quotes escaped (ENT_QUOTES)');
        $this->assertEquals('a &amp; b', escapeXSS('a & b'), 'ampersand escaped');
        $this->assertEquals('safe', escapeXSS('safe'), 'no change for safe text');
        $this->assertEquals(
            '&lt;img src=x onerror=&quot;alert(1)&quot;&gt;',
            escapeXSS('<img src=x onerror="alert(1)">'),
            'XSS payload is neutralised'
        );

        /* ---------- time_tran() ---------- */
        $now = time();
        $this->assertEquals('', time_tran(0), 'falsy timestamp returns empty string');
        $this->assertEquals('30秒前', time_tran($now - 30), '30 seconds ago');
        $this->assertEquals('1分钟前', time_tran($now - 60), 'exactly 60s is 1 minute');
        $this->assertEquals('2分钟前', time_tran($now - 120), '2 minutes ago');
        $this->assertEquals('1小时前', time_tran($now - 3600), 'exactly 1h');
        $this->assertEquals('3小时前', time_tran($now - 10800), '3 hours ago');
        $this->assertEquals('1天前', time_tran($now - 86400), 'exactly 1d');
        $this->assertEquals('5天前', time_tran($now - 5 * 86400), '5 days ago');
        $this->assertEquals('1月前', time_tran($now - 30 * 86400), '1 month ago');
        $this->assertEquals('1年前', time_tran($now - 365 * 86400), '1 year ago');
        // Future timestamps fall back to a Y-m-d date format.
        $future = $now + 3600;
        $this->assertEquals(date('Y-m-d', $future), time_tran($future), 'future timestamp returns date string');

        /* ---------- CSRF token round-trip ---------- */
        $token = generateCSRFToken();
        $this->assertNotNull($token, 'token is generated');
        $this->assertSame(64, strlen($token), 'token is 64 hex chars (32 bytes)');
        $this->assertTrue(verifyCSRFToken($token), 'valid token is accepted');
        $this->assertFalse(verifyCSRFToken('not-the-token'), 'invalid token is rejected');
        $this->assertFalse(verifyCSRFToken(''), 'empty token is rejected');
        $token2 = generateCSRFToken();
        $this->assertSame($token, $token2, 'subsequent calls reuse the same token (session-stored)');
    }
}
