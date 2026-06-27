<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../admin/Function.php';

class FunctionTest extends TestCase
{
    protected function setUp(): void
    {
    }

    public function testCheckQQValid()
    {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('10000'));
        $this->assertTrue(checkQQ('9999999999'));
        $this->assertTrue(checkQQ('123456789'));
    }

    public function testCheckQQInvalid()
    {
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('0'));
        $this->assertFalse(checkQQ('01234'));
        $this->assertFalse(checkQQ('abcd'));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ('123.45'));
        $this->assertFalse(checkQQ(' 12345 '));
    }

    public function testEscapeXSS()
    {
        $input = '<script>alert("XSS")</script>';
        $expected = '&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;';
        $this->assertEquals($expected, escapeXSS($input));

        $input = '<div class="test">content</div>';
        $expected = '&lt;div class=&quot;test&quot;&gt;content&lt;/div&gt;';
        $this->assertEquals($expected, escapeXSS($input));

        $input = "normal text";
        $this->assertEquals($input, escapeXSS($input));

        $input = '';
        $this->assertEquals('', escapeXSS($input));
    }

    public function testReplaceSpecialChar()
    {
        $input = "it's a \"test\"; with `backticks`";
        $expected = "its a test with backticks";
        $this->assertEquals($expected, replaceSpecialChar($input));

        $input = "no special chars here";
        $this->assertEquals($input, replaceSpecialChar($input));

        $input = "\\backslash";
        $expected = "backslash";
        $this->assertEquals($expected, replaceSpecialChar($input));

        $input = '';
        $this->assertEquals('', replaceSpecialChar($input));
    }

    public function testTimeTran()
    {
        $now = time();

        $this->assertEquals('', time_tran(0));
        $this->assertEquals('', time_tran(false));

        $this->assertEquals('0秒前', time_tran($now));

        $this->assertEquals('59秒前', time_tran($now - 59));

        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('59分钟前', time_tran($now - 59 * 60));

        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('23小时前', time_tran($now - 23 * 3600));

        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('29天前', time_tran($now - 29 * 86400));

        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('11月前', time_tran($now - 11 * 2592000));

        $this->assertEquals('1年前', time_tran($now - 31536000));
        $this->assertEquals('5年前', time_tran($now - 5 * 31536000));

        $futureTime = $now + 3600;
        $this->assertEquals(date('Y-m-d', $futureTime), time_tran($futureTime));
    }
}
