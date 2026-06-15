<?php
/**
 * Regression tests for admin/Function.php
 *
 * Covers the four pure functions that the rest of the application depends on
 * for input validation, XSS protection, and time-ago formatting.  These are
 * exercised on nearly every page render, so a silent regression here breaks
 * the entire site.
 *
 * Run:  php tests/php/FunctionTest.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

// Stub the session for CSRF helpers (admin/Function.php calls session_start()
// indirectly via $_SESSION).  We bootstrap $_SESSION before requiring the
// source file so that no headers are sent.
$_SESSION = [];

// admin/Function.php assigns $Filter_IP at file scope, which is harmless.
require_once __DIR__ . '/../../admin/Function.php';

// ---------------------------------------------------------------------------
// checkQQ()
// ---------------------------------------------------------------------------
it('checkQQ accepts a valid QQ number (>=5 digits, not starting with 0)', function () {
    assertTrue(checkQQ('10000'), '10000 should be valid');
    assertTrue(checkQQ('123456789'), '9-digit should be valid');
});

it('checkQQ rejects numbers that are too short', function () {
    assertFalse(checkQQ('9999'), '4-digit should be invalid');
    assertFalse(checkQQ('1'), '1-digit should be invalid');
});

it('checkQQ rejects numbers starting with 0', function () {
    assertFalse(checkQQ('01234'), 'leading zero is not a valid QQ');
});

it('checkQQ rejects non-numeric or empty input', function () {
    assertFalse(checkQQ(''));
    assertFalse(checkQQ('12345abc'));
    assertFalse(checkQQ('abc'));
    assertFalse(checkQQ('1234 5'));
});

// ---------------------------------------------------------------------------
// replaceSpecialChar()
// ---------------------------------------------------------------------------
it('replaceSpecialChar strips SQL/script-meta single chars', function () {
    assertEquals('abcdef', replaceSpecialChar("a'b\"c\`d;e\\f"), 'all four metas should be removed');
});

it('replaceSpecialChar preserves safe characters', function () {
    assertEquals('hello world 123', replaceSpecialChar('hello world 123'));
    assertEquals('', replaceSpecialChar(''));
});

// ---------------------------------------------------------------------------
// escapeXSS()
// ---------------------------------------------------------------------------
it('escapeXSS encodes script tags and quote characters', function () {
    assertEquals('&lt;script&gt;alert(1)&lt;/script&gt;', escapeXSS('<script>alert(1)</script>'));
    assertEquals('a&quot;b&#039;c', escapeXSS('a"b\'c'), 'both single and double quotes must be encoded');
});

it('escapeXSS is a no-op for plain text', function () {
    assertEquals('hello', escapeXSS('hello'));
});

// ---------------------------------------------------------------------------
// time_tran() — many branches, including boundary values
// ---------------------------------------------------------------------------
it('time_tran returns empty string for falsy time', function () {
    assertEquals('', time_tran(0));
    assertEquals('', time_tran(null));
    assertEquals('', time_tran(''));
});

it('time_tran uses date() for future timestamps', function () {
    $now = time();
    $future = $now + 86400; // 1 day from now
    assertEquals(date('Y-m-d', $future), time_tran($future));
});

it('time_tran returns N seconds for < 60s', function () {
    $now = time();
    assertEquals('5秒前', time_tran($now - 5));
    assertEquals('59秒前', time_tran($now - 59));
});

it('time_tran uses minute boundary correctly', function () {
    $now = time();
    // 60s exactly => 1分钟前
    assertEquals('1分钟前', time_tran($now - 60));
    // 3599s => 59分钟前
    assertEquals('59分钟前', time_tran($now - 3599));
});

it('time_tran uses hour boundary correctly', function () {
    $now = time();
    assertEquals('1小时前', time_tran($now - 3600));
    assertEquals('23小时前', time_tran($now - (3600 * 23 + 3599)));
});

it('time_tran uses day boundary correctly', function () {
    $now = time();
    assertEquals('1天前', time_tran($now - 86400));
    assertEquals('29天前', time_tran($now - (86400 * 29 + 86399)));
});

it('time_tran uses month boundary correctly', function () {
    $now = time();
    assertEquals('1月前', time_tran($now - 2592000));
    assertEquals('11月前', time_tran($now - (2592000 * 11 + 2591999)));
});

it('time_tran uses year boundary for >= 1 year', function () {
    $now = time();
    assertEquals('1年前', time_tran($now - 31536000));
    assertEquals('3年前', time_tran($now - (31536000 * 3)));
});

// ---------------------------------------------------------------------------
// CSRF helpers
// ---------------------------------------------------------------------------
it('generateCSRFToken returns a non-empty 64-char hex string', function () {
    $_SESSION = [];
    $token = generateCSRFToken();
    assertTrue(is_string($token), 'token must be a string');
    assertEquals(64, strlen($token), 'bin2hex(random_bytes(32)) is 64 chars');
    assertTrue(ctype_xdigit($token), 'token must be hex');
});

it('generateCSRFToken is stable across calls within a session', function () {
    $_SESSION = [];
    $a = generateCSRFToken();
    $b = generateCSRFToken();
    assertEquals($a, $b, 'token must persist in session');
});

it('verifyCSRFToken accepts a matching token and rejects others', function () {
    $_SESSION = [];
    $token = generateCSRFToken();
    assertTrue(verifyCSRFToken($token), 'matching token should verify');
    assertFalse(verifyCSRFToken($token . 'x'), 'tampered token should fail');
    assertFalse(verifyCSRFToken(''), 'empty token should fail');
});

it('verifyCSRFToken rejects when no session token exists', function () {
    $_SESSION = ['csrf_token' => null];
    assertFalse(verifyCSRFToken('anything'));
});

runTests();
