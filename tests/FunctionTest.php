<?php
namespace Tests;

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    public function setUp(): void
    {
        session_start();
        $_SESSION = [];
    }

    public function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testCheckQQValid()
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('123456789012345'));
    }

    public function testCheckQQInvalid()
    {
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('01234'));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ('abc123'));
        $this->assertFalse(checkQQ('12 345'));
    }

    public function testEscapeXSS()
    {
        $input = '<script>alert("XSS")</script>';
        $expected = '&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;';
        $this->assertEquals($expected, escapeXSS($input));

        $input2 = '<div class="test">content</div>';
        $expected2 = '&lt;div class=&quot;test&quot;&gt;content&lt;/div&gt;';
        $this->assertEquals($expected2, escapeXSS($input2));

        $this->assertEquals('normal text', escapeXSS('normal text'));
        $this->assertEquals('', escapeXSS(''));
    }

    public function testReplaceSpecialChar()
    {
        $input = "test'\"\\`;value";
        $expected = 'testvalue';
        $this->assertEquals($expected, replaceSpecialChar($input));

        $input2 = "hello'world\"test\\backtick`";
        $expected2 = 'helloworldtestbacktick';
        $this->assertEquals($expected2, replaceSpecialChar($input2));

        $this->assertEquals('normal text', replaceSpecialChar('normal text'));
        $this->assertEquals('', replaceSpecialChar(''));
    }

    public function testGenerateAndVerifyCSRFToken()
    {
        $_SESSION['csrf_token'] = null;
        $token = generateCSRFToken();
        
        $this->assertNotNull($token);
        $this->assertEquals(64, strlen($token));
        $this->assertEquals($token, $_SESSION['csrf_token']);

        $this->assertTrue(verifyCSRFToken($token));
        $this->assertFalse(verifyCSRFToken('invalid_token'));
        $this->assertFalse(verifyCSRFToken(''));
    }

    public function testVerifyCSRFTokenEmptySession()
    {
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken('any_token'));
    }

    public function testTimeTran()
    {
        $now = time();
        
        $this->assertEquals('', time_tran(0));
        
        $this->assertEquals('0秒前', time_tran($now));
        
        $this->assertEquals('5秒前', time_tran($now - 5));
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('59分钟前', time_tran($now - 3540));
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 82800));
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('29天前', time_tran($now - 2505600));
        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('12月前', time_tran($now - 31104000));
        $this->assertEquals('1年前', time_tran($now - 31536000));

        $future = $now + 3600;
        $this->assertEquals(date('Y-m-d', $future), time_tran($future));
    }
}