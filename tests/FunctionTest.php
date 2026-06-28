<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../admin/Function.php';

class FunctionTest extends TestCase
{
    public function testCheckQQ()
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('1234567890'));
        $this->assertTrue(checkQQ('9999999999'));
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('01234'));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('abc'));
        $this->assertFalse(checkQQ('12a34'));
        $this->assertFalse(checkQQ('12.34'));
    }

    public function testReplaceSpecialChar()
    {
        $this->assertEquals('test', replaceSpecialChar('test'));
        $this->assertEquals('test', replaceSpecialChar("tes't"));
        $this->assertEquals('test', replaceSpecialChar('tes"t'));
        $this->assertEquals('test', replaceSpecialChar('tes`t'));
        $this->assertEquals('test', replaceSpecialChar('tes;t'));
        $this->assertEquals('test', replaceSpecialChar("tes\\t"));
        $this->assertEquals('', replaceSpecialChar("\'\"\\`;"));
        $this->assertEquals('helloworld', replaceSpecialChar("hello'\"\\`;world"));
    }

    public function testEscapeXSS()
    {
        $this->assertEquals('&lt;script&gt;', escapeXSS('<script>'));
        $this->assertEquals('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;', escapeXSS('<script>alert("XSS")</script>'));
        $this->assertEquals('test', escapeXSS('test'));
        $this->assertEquals('&amp;', escapeXSS('&'));
        $this->assertEquals('&quot;', escapeXSS('"'));
        $this->assertEquals("&#039;", escapeXSS("'"));
        $this->assertEquals('&lt;div class=&quot;test&quot;&gt;', escapeXSS('<div class="test">'));
    }

    public function testGenerateCSRFToken()
    {
        $_SESSION = [];
        $token1 = generateCSRFToken();
        $this->assertNotNull($token1);
        $this->assertEquals(64, strlen($token1));
        $token2 = generateCSRFToken();
        $this->assertEquals($token1, $token2);
        $this->assertSame($token1, $_SESSION['csrf_token']);
    }

    public function testVerifyCSRFToken()
    {
        $_SESSION = [];
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
        $this->assertFalse(verifyCSRFToken('invalid_token'));
        $this->assertFalse(verifyCSRFToken(''));
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken($token));
    }

    public function testTimeTran()
    {
        $now = time();
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(false));
        $this->assertEquals('', time_tran(null));
        $this->assertEquals(date('Y-m-d', $now + 1000), time_tran($now + 1000));
        $this->assertEquals('0秒前', time_tran($now));
        $this->assertEquals('5秒前', time_tran($now - 5));
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('59分钟前', time_tran($now - 3540));
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 82800));
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('29天前', time_tran($now - 2592000 + 86400));
        $this->assertEquals('12月前', time_tran($now - 31104000));
        $this->assertEquals('1年前', time_tran($now - 31536000));
        $this->assertEquals('5年前', time_tran($now - 157680000));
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