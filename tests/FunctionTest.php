<?php

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    public function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
    }

    public function tearDown(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function testCheckQQValidNumbers()
    {
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('123456'));
        $this->assertTrue(checkQQ('999999999'));
        $this->assertTrue(checkQQ('1000000000'));
    }

    public function testCheckQQInvalidNumbers()
    {
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('1'));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ('012345'));
        $this->assertFalse(checkQQ('123abc'));
        $this->assertFalse(checkQQ('abc123'));
        $this->assertFalse(checkQQ('123 456'));
        $this->assertFalse(checkQQ('-12345'));
    }

    public function testReplaceSpecialChar()
    {
        $this->assertEquals('hello', replaceSpecialChar("hello"));
        $this->assertEquals('helloworld', replaceSpecialChar("hello'world"));
        $this->assertEquals('helloworld', replaceSpecialChar('hello"world'));
        $this->assertEquals('helloworld', replaceSpecialChar("hello\world"));
        $this->assertEquals('helloworld', replaceSpecialChar("hello`world"));
        $this->assertEquals('helloworld', replaceSpecialChar("hello;world"));
        $this->assertEquals('helloworld', replaceSpecialChar("hello';\"`world"));
        $this->assertEquals('', replaceSpecialChar("';\"`"));
    }

    public function testEscapeXSS()
    {
        $this->assertEquals('&lt;script&gt;', escapeXSS('<script>'));
        $this->assertEquals('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;', escapeXSS('<script>alert("XSS")</script>'));
        $this->assertEquals('test&amp;test', escapeXSS('test&test'));
        $this->assertEquals('&quot;quoted&quot;', escapeXSS('"quoted"'));
        $this->assertEquals("&#039;single&#039;", escapeXSS("'single'"));
        $this->assertEquals('normal text', escapeXSS('normal text'));
    }

    public function testGenerateCSRFToken()
    {
        $_SESSION['csrf_token'] = '';
        $token1 = generateCSRFToken();
        $this->assertEquals(64, strlen($token1));
        $token2 = generateCSRFToken();
        $this->assertEquals($token1, $token2);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token1);
    }

    public function testVerifyCSRFToken()
    {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
        $this->assertFalse(verifyCSRFToken('invalid_token'));
        $this->assertFalse(verifyCSRFToken(''));
        $_SESSION['csrf_token'] = '';
        $this->assertFalse(verifyCSRFToken($token));
    }

    public function testTimeTran()
    {
        $now = time();
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));
        $future = $now + 3600;
        $this->assertEquals(date('Y-m-d', $future), time_tran($future));
        $this->assertEquals('0秒前', time_tran($now));
        $this->assertEquals('59秒前', time_tran($now - 59));
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('59分钟前', time_tran($now - 3540));
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 82800));
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('29天前', time_tran($now - 2592000 + 1));
        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('11月前', time_tran($now - 31104000 + 1));
        $this->assertEquals('1年前', time_tran($now - 31536000));
    }

    public function testGetIpCityNew()
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid-ip'));
        $this->assertEquals('未知', get_ip_city_New('256.256.256.256'));
    }
}