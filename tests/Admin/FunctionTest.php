<?php

namespace Tests\Admin;

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    public function testCheckQQValidNumbers()
    {
        $validQQs = ['10000', '123456', '999999999', '1000000000'];
        foreach ($validQQs as $qq) {
            $this->assertTrue(checkQQ($qq), "Expected $qq to be valid");
        }
    }

    public function testCheckQQInvalidNumbers()
    {
        $invalidQQs = ['0', '1234', '012345', '', null, 'abc123', '123abc'];
        foreach ($invalidQQs as $qq) {
            $this->assertFalse(checkQQ($qq), "Expected $qq to be invalid");
        }
    }

    public function testReplaceSpecialChar()
    {
        $this->assertEquals("testvalue", replaceSpecialChar("test'\"`;value"));
        $this->assertEquals("normal text", replaceSpecialChar("normal text"));
        $this->assertEquals("no special chars here", replaceSpecialChar("no special chars here"));
        $this->assertEquals("allspecial", replaceSpecialChar("all'\"`;special"));
        $this->assertEquals("", replaceSpecialChar(""));
    }

    public function testEscapeXSS()
    {
        $this->assertEquals("&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;", escapeXSS("<script>alert('xss')</script>"));
        $this->assertEquals("&lt;div class=&quot;test&quot;&gt;content&lt;/div&gt;", escapeXSS('<div class="test">content</div>'));
        $this->assertEquals('normal text', escapeXSS('normal text'));
        $this->assertEquals('', escapeXSS(''));
        $this->assertEquals("test&amp;test", escapeXSS("test&test"));
    }

    public function testGenerateCSRFToken()
    {
        $token1 = generateCSRFToken();
        $this->assertNotNull($token1);
        $this->assertEquals(64, strlen($token1));

        $token2 = generateCSRFToken();
        $this->assertEquals($token1, $token2);

        $this->assertEquals($token1, $_SESSION['csrf_token']);
    }

    public function testVerifyCSRFToken()
    {
        $token = generateCSRFToken();

        $this->assertTrue(verifyCSRFToken($token));
        $this->assertFalse(verifyCSRFToken('wrong_token'));
        $this->assertFalse(verifyCSRFToken(''));

        unset($_SESSION['csrf_token']);
        $this->assertFalse(verifyCSRFToken($token));
    }

    public function testTimeTran()
    {
        $now = time();

        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));

        $this->assertEquals('0秒前', time_tran($now));
        $this->assertEquals('1秒前', time_tran($now - 1));
        $this->assertEquals('59秒前', time_tran($now - 59));
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('59分钟前', time_tran($now - 3599));
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 86399));
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('29天前', time_tran($now - 2591999));
        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('12月前', time_tran($now - 31535999));
        $this->assertEquals('1年前', time_tran($now - 31536000));
        $this->assertEquals('10年前', time_tran($now - 315360000));

        $futureTime = $now + 3600;
        $this->assertEquals(date('Y-m-d', $futureTime), time_tran($futureTime));
    }

    public function testGetIpCityNew()
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid-ip'));
        $this->assertEquals('未知', get_ip_city_New('256.256.256.256'));
    }

    public function testGetIpCityNewWithRealIp()
    {
        $result = get_ip_city_New('8.8.8.8');
        $this->assertNotNull($result);
        $this->assertIsString($result);
    }
}

require_once __DIR__ . '/../../admin/Function.php';