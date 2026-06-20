<?php
declare(strict_types=1);

namespace LG\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Tests for the core utility helpers declared in admin/Function.php.
 *
 * These functions are called by virtually every service endpoint and
 * page template; bugs here cascade into many features at once.
 */
final class FunctionTest extends TestCase
{
    public function testCheckQQAcceptsValidQqNumbers(): void
    {
        require_once __DIR__ . '/../admin/Function.php';

        $this->assertTrue(checkQQ('10000'), 'lowest 5-digit QQ should pass');
        $this->assertTrue(checkQQ('1234567'), 'plain numeric QQ should pass');
        $this->assertTrue(checkQQ('99999999999999'), 'long numeric QQ should pass');
    }

    public function testCheckQQRejectsInvalidQqNumbers(): void
    {
        require_once __DIR__ . '/../admin/Function.php';

        $this->assertFalse(checkQQ(''), 'empty string should be rejected');
        $this->assertFalse(checkQQ('0'), 'zero should be rejected (must start 1-9)');
        $this->assertFalse(checkQQ('01234'), 'leading zero should be rejected');
        $this->assertFalse(checkQQ('1234'), 'less than 5 digits should be rejected');
        $this->assertFalse(checkQQ('abc12'), 'non-numeric should be rejected');
        $this->assertFalse(checkQQ('12 34'), 'whitespace should be rejected');
        $this->assertFalse(checkQQ('1234a'), 'trailing alpha should be rejected');
    }

    public function testReplaceSpecialCharRemovesSqlInjectionPrimitives(): void
    {
        require_once __DIR__ . '/../admin/Function.php';

        $this->assertSame('helloworld', replaceSpecialChar("hello'world"));
        $this->assertSame('helloworld', replaceSpecialChar('hello"world'));
        $this->assertSame('helloworld', replaceSpecialChar('hello`world'));
        $this->assertSame('DROP TABLE users', replaceSpecialChar("DROP TABLE users;"));
        $this->assertSame('multichars', replaceSpecialChar("multi'\"`;chars"));
        $this->assertSame('', replaceSpecialChar(''), 'empty string round-trips');
    }

    public function testReplaceSpecialCharPreservesBenignContent(): void
    {
        require_once __DIR__ . '/../admin/Function.php';

        $this->assertSame('Hello, World!', replaceSpecialChar('Hello, World!'));
        $this->assertSame('中文 content', replaceSpecialChar('中文 content'));
        $this->assertSame('user@host.com', replaceSpecialChar('user@host.com'));
    }

    public function testEscapeXSS(): void
    {
        require_once __DIR__ . '/../admin/Function.php';

        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', escapeXSS('<script>alert(1)</script>'));
        $this->assertSame('a &amp; b', escapeXSS('a & b'));
        $this->assertSame('&quot;quoted&quot;', escapeXSS('"quoted"'));
        $this->assertSame('safe text', escapeXSS('safe text'));
    }

    public function testTimeTran(): void
    {
        require_once __DIR__ . '/../admin/Function.php';

        $this->assertSame('', time_tran(0), 'time_tran(0) should be empty');
        $this->assertSame('', time_tran(null), 'null time should be empty');

        $now = time();

        $this->assertSame('5秒前', time_tran($now - 5));
        $this->assertSame('59秒前', time_tran($now - 59));
        $this->assertSame('1分钟前', time_tran($now - 60));
        $this->assertSame('3分钟前', time_tran($now - 180));
        $this->assertSame('1小时前', time_tran($now - 3600));
        $this->assertSame('5小时前', time_tran($now - 5 * 3600));
        $this->assertSame('1天前', time_tran($now - 86400));
        $this->assertSame('7天前', time_tran($now - 7 * 86400));
        $this->assertSame('1月前', time_tran($now - 30 * 86400));
        $this->assertSame('5月前', time_tran($now - 150 * 86400));
        $this->assertSame('1年前', time_tran($now - 365 * 86400));
    }

    public function testTimeTranHandlesFutureDates(): void
    {
        require_once __DIR__ . '/../admin/Function.php';

        $future = time() + 86400 * 365;
        $this->assertSame(date('Y-m-d', $future), time_tran($future));
    }
}
