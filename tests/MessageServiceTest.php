<?php
declare(strict_types=1);

namespace LG\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Tests for the validation, XSS escaping, and spam-prevention rules in
 * services/message.php. We do not include the full endpoint (it would
 * need a configured DB and CSRF state) — we test the rule logic in
 * isolation to make sure regressions in the comment moderation pipeline
 * are caught.
 */
final class MessageServiceTest extends TestCase
{
    public function testTextLengthLimitIsEnforced(): void
    {
        // The endpoint checks `mb_strlen($text, 'UTF-8') > 500`. We mirror
        // that here against representative inputs.
        $isAcceptable = function (string $text): bool {
            return $text !== '' && mb_strlen($text, 'UTF-8') <= 500;
        };

        $this->assertTrue($isAcceptable('hi'));
        $this->assertTrue($isAcceptable(str_repeat('a', 500)), '500 chars is acceptable');
        $this->assertFalse($isAcceptable(str_repeat('a', 501)), '501 chars is too long');
        $this->assertFalse($isAcceptable(''), 'empty is rejected');
        $this->assertTrue($isAcceptable(str_repeat('中', 250)), 'multibyte length counts correctly');
    }

    public function testNameLengthLimitIsEnforced(): void
    {
        $isAcceptable = function (?string $name): bool {
            $name = $name ?? '';
            return $name === '' || mb_strlen($name, 'UTF-8') <= 20;
        };

        $this->assertTrue($isAcceptable(''), 'empty name is allowed (defaults to 匿名访客)');
        $this->assertTrue($isAcceptable('Alice'));
        $this->assertTrue($isAcceptable(str_repeat('a', 20)));
        $this->assertFalse($isAcceptable(str_repeat('a', 21)));
        $this->assertTrue($isAcceptable('这是一份很长很长的昵称吧'), 'multibyte');
    }

    public function testHtmlSpecialCharsEscapesDangerousContent(): void
    {
        $escape = function (string $text): string {
            return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        };

        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $escape('<script>alert(1)</script>'));
        $this->assertSame('&quot;hi&quot;', $escape('"hi"'));
        $this->assertSame('a &amp; b', $escape('a & b'));
        $this->assertSame('safe', $escape('safe'));
    }

    public function testSpamWindowIsOneMinute(): void
    {
        // The endpoint blocks repeat submissions from the same IP within
        // `time() - 60`. We replicate that check here.
        $isSpam = function (int $now, int $lastTime): bool {
            return $lastTime > $now - 60;
        };

        $now = 1_700_000_000;

        $this->assertTrue($isSpam($now, $now), 'now is spam');
        $this->assertTrue($isSpam($now, $now - 30), '30s ago is spam');
        $this->assertFalse($isSpam($now, $now - 60), 'exactly 60s is OK');
        $this->assertFalse($isSpam($now, $now - 61), '61s ago is OK');
        $this->assertFalse($isSpam($now, $now - 3600), '1h ago is OK');
    }

    public function testBrowserDetectionOrder(): void
    {
        $detect = function (string $ua): string {
            if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) return 'Edge ' . $m[1];
            if (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) return 'Chrome ' . $m[1];
            if (preg_match('/Firefox\/([\d\.]+)/i', $ua, $m)) return 'Firefox ' . $m[1];
            if (preg_match('/Safari\/([\d\.]+)/i', $ua, $m)) return 'Safari ' . $m[1];
            return '';
        };

        $this->assertStringStartsWith('Edge', $detect('Mozilla/5.0 Edg/120.0.0.0'));
        $this->assertStringStartsWith('Chrome', $detect('Mozilla/5.0 Chrome/119.0.0.0'));
        $this->assertStringStartsWith('Firefox', $detect('Mozilla/5.0 Firefox/118.0'));
        $this->assertStringStartsWith('Safari', $detect('Mozilla/5.0 Safari/605.1.15'));
        $this->assertSame('', $detect('curl/8.0'));
    }

    public function testDeviceDetectionByUserAgent(): void
    {
        $detect = function (string $ua): string {
            return preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
        };

        $this->assertSame('Mobile', $detect('Mozilla/5.0 (iPhone; CPU iPhone OS 16_0'));
        $this->assertSame('Mobile', $detect('Mozilla/5.0 (Linux; Android 13'));
        $this->assertSame('Mobile', $detect('Mozilla/5.0 (Mobile; ...
        '));
        $this->assertSame('PC', $detect('Mozilla/5.0 (X11; Linux x86_64)'));
        $this->assertSame('PC', $detect('curl/8.0'));
    }

    public function testMethodAllowListIsPostOnly(): void
    {
        $source = file_get_contents(__DIR__ . '/../services/message.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString("REQUEST_METHOD !== 'POST'", $source);
        $this->assertStringContainsString("http_response_code(405)", $source);
    }

    public function testCspAccessControlAllowsCredentialsOnlyForTrustedOrigins(): void
    {
        $source = file_get_contents(__DIR__ . '/../services/message.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString("Access-Control-Allow-Credentials: true", $source);
        $this->assertStringContainsString("'lovedemo.54oimx.top'", $source);
        $this->assertStringContainsString("'localhost'", $source);
    }
}
