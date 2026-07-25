<?php
/**
 * Tests for admin/Function.php - shared core utility functions
 * Priority: HIGH - widely used across the codebase
 * Covers: QQ validation, XSS escaping, CSRF tokens, time formatting, special char filtering
 */

require_once __DIR__ . '/TestCase.php';

class FunctionTest extends TestCase {

    private $functionFile;

    protected function setUp(): void {
        $this->functionFile = __DIR__ . '/../admin/Function.php';
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
        if (file_exists($this->functionFile)) {
            require_once $this->functionFile;
        }
    }

    protected function tearDown(): void {
        $_SESSION = [];
    }

    // ==================== checkQQ() tests ====================

    public function testCheckQQ_validFormat() {
        $this->assertTrue(function_exists('checkQQ'), 'checkQQ function should exist');
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('999999999'));
        $this->assertTrue(checkQQ('1234567890123'));
    }

    public function testCheckQQ_invalidStartsWithZero() {
        $this->assertFalse(checkQQ('012345'), 'QQ cannot start with 0');
        $this->assertFalse(checkQQ('00001'));
    }

    public function testCheckQQ_invalidTooShort() {
        $this->assertFalse(checkQQ('1234'), 'QQ must be at least 5 digits');
        $this->assertFalse(checkQQ('123'));
        $this->assertFalse(checkQQ('12'));
        $this->assertFalse(checkQQ('1'));
    }

    public function testCheckQQ_invalidContainsLetters() {
        $this->assertFalse(checkQQ('12345a'));
        $this->assertFalse(checkQQ('abcde'));
        $this->assertFalse(checkQQ('12a45'));
    }

    public function testCheckQQ_invalidContainsSpecialChars() {
        $this->assertFalse(checkQQ('12.456'));
        $this->assertFalse(checkQQ('12-456'));
        $this->assertFalse(checkQQ('12 456'));
        $this->assertFalse(checkQQ('12@456'));
    }

    public function testCheckQQ_invalidEmptyOrNull() {
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ(null));
    }

    // ==================== replaceSpecialChar() tests ====================

    public function testReplaceSpecialChar_removesSingleQuote() {
        $this->assertEqual('test', replaceSpecialChar("te'st"));
        $this->assertEqual('test', replaceSpecialChar("'test'"));
        $this->assertEqual('', replaceSpecialChar("'''"));
    }

    public function testReplaceSpecialChar_removesDoubleQuote() {
        $this->assertEqual('test', replaceSpecialChar('te"st'));
        $this->assertEqual('test', replaceSpecialChar('"test"'));
    }

    public function testReplaceSpecialChar_removesBackslash() {
        $this->assertEqual('test', replaceSpecialChar('te\\st'));
        $this->assertEqual('test', replaceSpecialChar('\\\\test\\\\'));
    }

    public function testReplaceSpecialChar_removesBacktick() {
        $this->assertEqual('test', replaceSpecialChar('te`st'));
        $this->assertEqual('test', replaceSpecialChar('`test`'));
    }

    public function testReplaceSpecialChar_removesSemicolon() {
        $this->assertEqual('test', replaceSpecialChar('te;st'));
        $this->assertEqual('SELECT * FROM users WHERE id=1',
            replaceSpecialChar('SELECT * FROM users; WHERE id=1;'));
    }

    public function testReplaceSpecialChar_sqlInjectionAttempt() {
        $input = "1' OR '1'='1; DROP TABLE users;--";
        $result = replaceSpecialChar($input);
        $this->assertNotContains(';', $result);
        $this->assertNotContains("'", $result);
    }

    public function testReplaceSpecialChar_preservesNormalText() {
        $this->assertEqual('Hello World 123', replaceSpecialChar('Hello World 123'));
        $this->assertEqual('你好世界', replaceSpecialChar('你好世界'));
        $this->assertEqual('<script>alert(1)</script>',
            replaceSpecialChar('<script>alert(1)</script>'));
    }

    public function testReplaceSpecialChar_mixedDangerousChars() {
        $input = "a'b\"c\\d`e;f";
        $result = replaceSpecialChar($input);
        $this->assertEqual('abcdef', $result);
    }

    // ==================== escapeXSS() tests ====================

    public function testEscapeXSS_escapesScriptTag() {
        $input = '<script>alert("XSS")</script>';
        $result = escapeXSS($input);
        $this->assertNotContains('<script>', $result);
        $this->assertNotContains('</script>', $result);
        $this->assertContains('&lt;script&gt;', $result);
    }

    public function testEscapeXSS_escapesQuotes() {
        $input = "He said 'hello' and \"world\"";
        $result = escapeXSS($input);
        $this->assertNotContains("'", $result);
        $this->assertNotContains('"', $result);
        $this->assertContains('&#039;', $result);
        $this->assertContains('&quot;', $result);
    }

    public function testEscapeXSS_eventHandlerInjection() {
        $input = '<img src=x onerror="alert(1)">';
        $result = escapeXSS($input);
        $this->assertNotContains('<img', $result);
        $this->assertNotContains('<', $result);
        $this->assertContains('&lt;img', $result);
    }

    public function testEscapeXSS_javascriptProtocol() {
        $input = '<a href="javascript:alert(1)">click</a>';
        $result = escapeXSS($input);
        $this->assertNotContains('<a', $result);
        $this->assertNotContains('<', $result);
        $this->assertContains('&quot;', $result, 'Quotes in attribute should be escaped');
    }

    public function testEscapeXSS_preservesNormalText() {
        $this->assertEqual('Hello World', escapeXSS('Hello World'));
        $this->assertEqual('123', escapeXSS('123'));
    }

    public function testEscapeXSS_unicodeCharacters() {
        $input = '<script>你好</script>';
        $result = escapeXSS($input);
        $this->assertContains('你好', $result, 'Chinese chars should be preserved');
        $this->assertNotContains('<script>', $result);
    }

    // ==================== generateCSRFToken() / verifyCSRFToken() tests ====================

    public function testGenerateCSRFToken_createsToken() {
        $_SESSION = [];
        $token = generateCSRFToken();
        $this->assertNotEmpty($token);
        $this->assertIsString($token);
        $this->assertMatches('/^[a-f0-9]{64}$/', $token, 'Token should be 64 hex chars (32 bytes)');
    }

    public function testGenerateCSRFToken_consistentWithinSession() {
        $_SESSION = [];
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        $this->assertEqual($token1, $token2, 'Same session should return same token');
    }

    public function testGenerateCSRFToken_storedInSession() {
        $_SESSION = [];
        $token = generateCSRFToken();
        $this->assertEqual($token, $_SESSION['csrf_token']);
    }

    public function testVerifyCSRFToken_validToken() {
        $_SESSION = [];
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
    }

    public function testVerifyCSRFToken_invalidToken() {
        $_SESSION = [];
        generateCSRFToken();
        $this->assertFalse(verifyCSRFToken('wrong_token_here'));
        $this->assertFalse(verifyCSRFToken(''));
        $this->assertFalse(verifyCSRFToken(null));
    }

    public function testVerifyCSRFToken_noSessionToken() {
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken('any_token'), 'Should fail if no session token exists');
    }

    public function testVerifyCSRFToken_emptyToken() {
        $_SESSION = [];
        generateCSRFToken();
        $this->assertFalse(verifyCSRFToken(''));
    }

    public function testVerifyCSRFToken_timingAttackResistant() {
        $_SESSION = [];
        $token = generateCSRFToken();
        $almostRight = substr($token, 0, -1) . ($token[-1] === 'a' ? 'b' : 'a');
        $this->assertFalse(verifyCSRFToken($almostRight),
            'Single char difference must fail (hash_equals usage)');
    }

    // ==================== time_tran() tests ====================

    public function testTimeTran_emptyOrZero() {
        $this->assertEqual('', time_tran(0));
        $this->assertEqual('', time_tran(null));
        $this->assertEqual('', time_tran(false));
    }

    public function testTimeTran_secondsAgo() {
        $now = time();
        $this->assertEqual('5秒前', time_tran($now - 5));
        $this->assertEqual('0秒前', time_tran($now));
        $this->assertEqual('59秒前', time_tran($now - 59));
    }

    public function testTimeTran_minutesAgo() {
        $now = time();
        $this->assertEqual('1分钟前', time_tran($now - 60));
        $this->assertEqual('30分钟前', time_tran($now - 1800));
        $this->assertEqual('59分钟前', time_tran($now - 3540));
    }

    public function testTimeTran_hoursAgo() {
        $now = time();
        $this->assertEqual('1小时前', time_tran($now - 3600));
        $this->assertEqual('12小时前', time_tran($now - 43200));
        $this->assertEqual('23小时前', time_tran($now - 82800));
    }

    public function testTimeTran_daysAgo() {
        $now = time();
        $this->assertEqual('1天前', time_tran($now - 86400));
        $this->assertEqual('15天前', time_tran($now - 1296000));
        $this->assertEqual('29天前', time_tran($now - 2505600));
    }

    public function testTimeTran_monthsAgo() {
        $now = time();
        $this->assertEqual('1月前', time_tran($now - 2592000));
        $this->assertEqual('6月前', time_tran($now - 15552000));
        $this->assertEqual('11月前', time_tran($now - 28512000));
    }

    public function testTimeTran_yearsAgo() {
        $now = time();
        $this->assertEqual('1年前', time_tran($now - 31536000));
        $this->assertEqual('3年前', time_tran($now - 94608000));
    }

    public function testTimeTran_futureDate() {
        $now = time();
        $future = $now + 86400;
        $result = time_tran($future);
        $this->assertMatches('/^\d{4}-\d{2}-\d{2}$/', $result,
            'Future timestamps should return Y-m-d format');
    }

    // ==================== get_ip_city_New() tests ====================

    public function testGetIpCityNew_invalidIpFormat() {
        $this->assertEqual('未知', get_ip_city_New(''));
        $this->assertEqual('未知', get_ip_city_New('invalid-ip'));
        $this->assertEqual('未知', get_ip_city_New('999.999.999.999'));
        $this->assertEqual('未知', get_ip_city_New('abc'));
    }

    public function testGetIpCityNew_loopbackAddresses() {
        $this->assertEqual('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEqual('本机', get_ip_city_New('::1'));
    }

    public function testGetIpCityNew_validIpReturnsString() {
        $result = get_ip_city_New('8.8.8.8');
        $this->assertIsString($result);
    }

    public function testGetIpCityNew_validChinaIp() {
        $result = get_ip_city_New('223.5.5.5');
        $this->assertIsString($result);
        $this->assertNotEmpty($result);
    }
}
