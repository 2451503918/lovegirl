<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ob_start();
        include_once __DIR__ . '/../../admin/Function.php';
        ob_end_clean();
    }

    public function testCheckQQValidNumbers(): void
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('999999999'));
        $this->assertTrue(checkQQ('1234567890'));
    }

    public function testCheckQQInvalidNumbers(): void
    {
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('01234'));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('abc'));
        $this->assertFalse(checkQQ('123abc'));
        $this->assertFalse(checkQQ('12.34'));
    }

    public function testReplaceSpecialChar(): void
    {
        $input = "It's \"test\" code; with\\backtick`";
        $expected = "Its test code withbacktick";
        $this->assertEquals($expected, replaceSpecialChar($input));
    }

    public function testEscapeXSS(): void
    {
        $input = '<script>alert("xss")</script>';
        $expected = '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;';
        $this->assertEquals($expected, escapeXSS($input));
    }

    public function testGenerateCSRFToken(): void
    {
        $_SESSION = [];
        $token = generateCSRFToken();
        $this->assertEquals(64, strlen($token));
        $this->assertSame($token, $_SESSION['csrf_token']);
        $sameToken = generateCSRFToken();
        $this->assertEquals($token, $sameToken);
    }

    public function testVerifyCSRFToken(): void
    {
        $_SESSION = [];
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
        $this->assertFalse(verifyCSRFToken('wrong-token'));
        $this->assertFalse(verifyCSRFToken(''));
        $_SESSION['csrf_token'] = '';
        $this->assertFalse(verifyCSRFToken($token));
    }

    public function testTimeTran(): void
    {
        $now = time();
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));
        $this->assertEquals('0秒前', time_tran($now));
        $this->assertEquals('59秒前', time_tran($now - 59));
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('59分钟前', time_tran($now - 3599));
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 82800));
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('29天前', time_tran($now - 2592000 + 1));
        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('12月前', time_tran($now - 31536000 + 1));
        $this->assertEquals('1年前', time_tran($now - 31536000));
    }

    public function testGetIpCityNewWithInvalidIP(): void
    {
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid-ip'));
        $this->assertEquals('未知', get_ip_city_New('256.0.0.1'));
    }

    public function testGetIpCityNewWithLocalhost(): void
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }
}