<?php
/**
 * Tests for shared utility functions in admin/Function.php.
 *
 * Function.php is the most widely consumed helper module in the project
 * (used by ~25 admin endpoints). Any regression here propagates to the
 * whole admin surface, so we test the contract directly.
 */

declare(strict_types=1);

// Load the production module under test.
// The first include will also call session_start() and define $Filter_IP.
require_once __DIR__ . '/../admin/Function.php';

// ---------------------------------------------------------------------------
// checkQQ
// ---------------------------------------------------------------------------

function testCheckQQAcceptsValidNumbers(): void
{
    assert(checkQQ('12345') === true,     '5-digit QQ should validate');
    assert(checkQQ('10000') === true,     'lower boundary should validate');
    assert(checkQQ('9999999999') === true,'long QQ should validate');
}

function testCheckQQRejectsLeadingZero(): void
{
    assert(checkQQ('01234') === false, 'leading-zero QQ is not valid');
}

function testCheckQQRejectsShortNumbers(): void
{
    assert(checkQQ('1234') === false, '4-digit number should fail');
    assert(checkQQ('1') === false,    '1-digit number should fail');
    assert(checkQQ('') === false,     'empty input should fail');
}

function testCheckQQRejectsNonDigits(): void
{
    assert(checkQQ('abc12') === false, 'letters should fail');
    assert(checkQQ('1234.5') === false, 'decimal should fail');
    assert(checkQQ('-1234') === false, 'signed number should fail');
    assert(checkQQ('12 34') === false, 'whitespace should fail');
}

// ---------------------------------------------------------------------------
// replaceSpecialChar
// ---------------------------------------------------------------------------

function testReplaceSpecialCharStripsSingleQuote(): void
{
    // The classic SQL injection vector. A regression here would expose
    // every endpoint that pipes user input into a SQL string.
    $out = replaceSpecialChar("admin' OR 1=1--");
    assert(!str_contains($out, "'"), 'single quote must be stripped');
}

function testReplaceSpecialCharStripsDoubleQuoteAndBacktick(): void
{
    $out = replaceSpecialChar("a\"b`c");
    assert(!str_contains($out, '"'), 'double quote must be stripped');
    assert(!str_contains($out, '`'), 'backtick must be stripped');
}

function testReplaceSpecialCharStripsSemicolon(): void
{
    $out = replaceSpecialChar("DROP TABLE x;--");
    assert(!str_contains($out, ';'), 'semicolon must be stripped');
    assert(str_contains($out, 'DROP'), 'other content should be preserved');
}

function testReplaceSpecialCharLeavesSafeTextAlone(): void
{
    $safe = 'Hello 网友_2026';
    assert(replaceSpecialChar($safe) === $safe, 'safe text must be untouched');
    assert(replaceSpecialChar('') === '',       'empty input stays empty');
}

// ---------------------------------------------------------------------------
// escapeXSS
// ---------------------------------------------------------------------------

function testEscapeXSSEncodesScriptTag(): void
{
    $out = escapeXSS('<script>alert(1)</script>');
    assert(str_contains($out, '&lt;script&gt;'), 'opening tag must be encoded');
    assert(str_contains($out, '&lt;/script&gt;'),'closing tag must be encoded');
    assert(!str_contains($out, '<script>'),      'raw <script> must not survive');
}

function testEscapeXSSEncodesAttributeBreaking(): void
{
    // Quotes must be encoded to keep them inside HTML attributes.
    $out = escapeXSS('" onerror="alert(1)');
    assert(str_contains($out, '&quot;'), 'double quote must be encoded');
}

function testEscapeXSSLeavesPlainTextAlone(): void
{
    assert(escapeXSS('Hello') === 'Hello', 'plain text stays plain');
    assert(escapeXSS('') === '',           'empty input stays empty');
}

// ---------------------------------------------------------------------------
// generateCSRFToken / verifyCSRFToken
// ---------------------------------------------------------------------------

function testCSRFTokenIsCachedAcrossCalls(): void
{
    // First call must populate the session and return a stable token.
    $_SESSION = [];
    $a = generateCSRFToken();
    $b = generateCSRFToken();
    assert($a === $b, 'token must be stable across calls in the same session');
    assert(strlen($a) === 64, 'token must be 32 random bytes hex-encoded (64 chars)');
    assert(ctype_xdigit($a), 'token must be hex characters');
}

function testCSRFTokenIsFreshAcrossSessions(): void
{
    // A new session must produce a different token.
    $_SESSION = [];
    $first = generateCSRFToken();
    $_SESSION = []; // simulate a new browser/session
    $second = generateCSRFToken();
    assert($first !== $second, 'fresh session must yield a new token');
}

function testVerifyCSRFTokenAcceptsValidToken(): void
{
    $_SESSION = [];
    $token = generateCSRFToken();
    assert(verifyCSRFToken($token) === true, 'matching token must verify');
}

function testVerifyCSRFTokenRejectsWrongToken(): void
{
    $_SESSION = [];
    $token = generateCSRFToken();
    assert(verifyCSRFToken('not-the-token') === false, 'wrong token must fail');
}

function testVerifyCSRFTokenRejectsEmptyInput(): void
{
    $_SESSION = [];
    generateCSRFToken();
    assert(verifyCSRFToken('') === false,         'empty token must fail');
    assert(verifyCSRFToken(null) === false,       'null token must fail');
    assert(verifyCSRFToken('0') !== true,         'string "0" must not bypass');
}

function testVerifyCSRFTokenRejectsWhenSessionMissing(): void
{
    $_SESSION = [];
    // No token generated yet -> session has no csrf_token
    assert(verifyCSRFToken('whatever') === false, 'must fail when no session token');
}

function testVerifyCSRFTokenIsCaseSensitive(): void
{
    $_SESSION = [];
    $token = generateCSRFToken();
    $flipped = strtoupper($token) === $token
        ? strtolower($token)
        : strtoupper($token);
    assert($flipped !== $token, 'precondition: flip must differ');
    assert(verifyCSRFToken($flipped) === false, 'verification is case-sensitive');
}

// ---------------------------------------------------------------------------
// time_tran
// ---------------------------------------------------------------------------

function testTimeTranReturnsEmptyForFalsyInput(): void
{
    assert(time_tran(0) === '', '0 must produce empty string');
    assert(time_tran(null) === '', 'null must produce empty string');
    assert(time_tran(false) === '', 'false must produce empty string');
}

function testTimeTranFormatsSeconds(): void
{
    $now = time();
    assert(time_tran($now - 5)  === '5秒前',  '5 seconds ago');
    assert(time_tran($now - 59) === '59秒前', 'boundary 59s');
}

function testTimeTranFormatsMinutes(): void
{
    $now = time();
    assert(time_tran($now - 60)        === '1分钟前', 'boundary 60s -> 1 min');
    assert(time_tran($now - 60 * 5)    === '5分钟前', '5 min');
    assert(time_tran($now - 60 * 59)   === '59分钟前','59 min');
}

function testTimeTranFormatsHours(): void
{
    $now = time();
    assert(time_tran($now - 3600)        === '1小时前', '1h');
    assert(time_tran($now - 3600 * 23)   === '23小时前','23h');
}

function testTimeTranFormatsDays(): void
{
    $now = time();
    assert(time_tran($now - 86400)         === '1天前', '1 day');
    assert(time_tran($now - 86400 * 29)    === '29天前','29 days');
}

function testTimeTranFormatsMonths(): void
{
    $now = time();
    assert(time_tran($now - 86400 * 30)    === '1月前', '30 days -> 1 month');
    assert(time_tran($now - 86400 * 364)   === '12月前','12 months');
}

function testTimeTranFormatsYears(): void
{
    $now = time();
    assert(time_tran($now - 86400 * 365)   === '1年前', '1 year');
    assert(time_tran($now - 86400 * 365 * 3) === '3年前', '3 years');
}

function testTimeTranFormatsFutureAsDate(): void
{
    $future = time() + 86400 * 30;
    $out = time_tran($future);
    // For future timestamps, the function falls back to YYYY-MM-DD
    assert($out === date('Y-m-d', $future), 'future timestamps render as Y-m-d');
}

// ---------------------------------------------------------------------------
// get_ip_city_New - input validation paths
// ---------------------------------------------------------------------------

function testGetIpCityNewRejectsEmpty(): void
{
    assert(get_ip_city_New('') === '未知', 'empty IP returns 未知');
}

function testGetIpCityNewRejectsInvalidIp(): void
{
    assert(get_ip_city_New('not-an-ip') === '未知', 'garbage IP returns 未知');
    assert(get_ip_city_New('999.999.999.999') === '未知', 'out-of-range IP returns 未知');
}

function testGetIpCityNewReturnsLocalForLoopback(): void
{
    // Loopback must short-circuit and never hit the network.
    assert(get_ip_city_New('127.0.0.1') === '本机', 'IPv4 loopback returns 本机');
    assert(get_ip_city_New('::1') === '本机',        'IPv6 loopback returns 本机');
}
