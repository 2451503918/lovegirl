<?php

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        session_start();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function testCheckQQ()
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('1234567890'));
        $this->assertTrue(checkQQ('9999999999'));
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ('01234'));
        $this->assertFalse(checkQQ('abc123'));
        $this->assertFalse(checkQQ('123abc'));
        $this->assertFalse(checkQQ('123 45'));
        $this->assertFalse(checkQQ('12.345'));
    }

    public function testReplaceSpecialChar()
    {
        $this->assertEquals('test', replaceSpecialChar("test"));
        $this->assertEquals('test', replaceSpecialChar("te'st"));
        $this->assertEquals('test', replaceSpecialChar('te"st'));
        $this->assertEquals('test', replaceSpecialChar('te`st'));
        $this->assertEquals('test', replaceSpecialChar('te;st'));
        $this->assertEquals('test', replaceSpecialChar("te\\st"));
        $this->assertEquals('abcd', replaceSpecialChar("a'b\"c`d;"));
        $this->assertEquals('', replaceSpecialChar("'\";`"));
    }

    public function testEscapeXSS()
    {
        $this->assertEquals('&lt;script&gt;', escapeXSS('<script>'));
        $this->assertEquals('&quot;', escapeXSS('"'));
        $this->assertEquals('&#039;', escapeXSS("'"));
        $this->assertEquals('&amp;', escapeXSS('&'));
        $this->assertEquals('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', escapeXSS("<script>alert('XSS')</script>"));
        $this->assertEquals('test', escapeXSS('test'));
        $this->assertEquals('', escapeXSS(''));
    }

    public function testGenerateCSRFToken()
    {
        $token1 = generateCSRFToken();
        $this->assertNotNull($token1);
        $this->assertEquals(64, strlen($token1));
        $token2 = generateCSRFToken();
        $this->assertEquals($token1, $token2);
        $this->assertArrayHasKey('csrf_token', $_SESSION);
        $this->assertEquals($token1, $_SESSION['csrf_token']);
    }

    public function testVerifyCSRFToken()
    {
        $_SESSION['csrf_token'] = 'test_token_12345';
        $this->assertTrue(verifyCSRFToken('test_token_12345'));
        $this->assertFalse(verifyCSRFToken('wrong_token'));
        $this->assertFalse(verifyCSRFToken(''));
        $_SESSION['csrf_token'] = '';
        $this->assertFalse(verifyCSRFToken('test_token_12345'));
    }

    public function testTimeTran()
    {
        $now = time();
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));
        $this->assertEquals(date('Y-m-d', $now + 3600), time_tran($now + 3600));
        $this->assertEquals('1秒前', time_tran($now - 1));
        $this->assertEquals('59秒前', time_tran($now - 59));
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('59分钟前', time_tran($now - 3599));
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 82800));
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('29天前', time_tran($now - 2592000 + 1));
        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('11月前', time_tran($now - 28512000));
        $this->assertEquals('1年前', time_tran($now - 31536000));
        $this->assertEquals('2年前', time_tran($now - 63072000));
    }

    public function testGetIpCityNewInvalid()
    {
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid'));
        $this->assertEquals('未知', get_ip_city_New('999.999.999.999'));
    }

    public function testGetIpCityNewLocalhost()
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }
}

require_once __DIR__ . '/../admin/Function.php';