<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        session_start();
        $_SESSION = [];
        require_once __DIR__ . '/../admin/Function.php';
    }

    public function testCheckQQValid()
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('999999999'));
        $this->assertTrue(checkQQ('12345678901'));
    }

    public function testCheckQQInvalid()
    {
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ('012345'));
        $this->assertFalse(checkQQ('abc123'));
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ(' '));
    }

    public function testEscapeXSS()
    {
        $testCases = [
            ['<script>alert("xss")</script>', '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;'],
            ['<div class="test">content</div>', '&lt;div class=&quot;test&quot;&gt;content&lt;/div&gt;'],
            ["onclick='alert(1)'", 'onclick=&#039;alert(1)&#039;'],
            ['<img src=x onerror=alert(1)>', '&lt;img src=x onerror=alert(1)&gt;'],
            ['normal text', 'normal text'],
            ['', ''],
        ];

        foreach ($testCases as [$input, $expected]) {
            $this->assertEquals($expected, escapeXSS($input));
        }
    }

    public function testReplaceSpecialChar()
    {
        $testCases = [
            ["it's a test", 'its a test'],
            ['hello"world', 'helloworld'],
            ['test`code`', 'testcode'],
            ['select * from users;', 'select * from users'],
            ['normal text', 'normal text'],
            ['', ''],
        ];

        foreach ($testCases as [$input, $expected]) {
            $this->assertEquals($expected, replaceSpecialChar($input));
        }
    }

    public function testGenerateCSRFToken()
    {
        $_SESSION = [];
        $token = generateCSRFToken();
        
        $this->assertNotNull($token);
        $this->assertEquals(64, strlen($token));
        $this->assertNotEmpty($_SESSION['csrf_token']);
        $this->assertEquals($token, $_SESSION['csrf_token']);
    }

    public function testGenerateCSRFTokenReusesExisting()
    {
        $_SESSION['csrf_token'] = 'existing_token_12345678901234567890123456789012';
        
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        
        $this->assertEquals($token1, $token2);
        $this->assertEquals('existing_token_12345678901234567890123456789012', $token1);
    }

    public function testVerifyCSRFTokenValid()
    {
        $_SESSION['csrf_token'] = 'test_token_123';
        $this->assertTrue(verifyCSRFToken('test_token_123'));
    }

    public function testVerifyCSRFTokenInvalid()
    {
        $_SESSION['csrf_token'] = 'test_token_123';
        
        $this->assertFalse(verifyCSRFToken('wrong_token'));
        $this->assertFalse(verifyCSRFToken(''));
        $this->assertFalse(verifyCSRFToken(null));
    }

    public function testVerifyCSRFTokenNoSessionToken()
    {
        $_SESSION = [];
        $this->assertFalse(verifyCSRFToken('any_token'));
    }

    public function testTimeTran()
    {
        $now = time();
        
        $this->assertEquals('秒前', mb_substr(time_tran($now - 1), -2));
        $this->assertEquals('分钟前', mb_substr(time_tran($now - 61), -3));
        $this->assertEquals('小时前', mb_substr(time_tran($now - 3601), -3));
        $this->assertEquals('天前', mb_substr(time_tran($now - 86401), -2));
        $this->assertEquals('月前', mb_substr(time_tran($now - 2592001), -2));
        $this->assertEquals('年前', mb_substr(time_tran($now - 31536001), -2));
    }

    public function testTimeTranFuture()
    {
        $futureTime = time() + 3600;
        $result = time_tran($futureTime);
        $this->assertNotEmpty($result);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result);
    }

    public function testTimeTranEmpty()
    {
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(null));
    }
}