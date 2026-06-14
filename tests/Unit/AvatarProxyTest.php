<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tests for services/avatar-proxy.php.
 *
 * The proxy replaced three external avatar APIs (q1.qlogo.cn,
 * weavatar.com, ui-avatars.com) and is consumed by almost every page
 * that shows a comment, message, or user. The dispatch logic — which
 * upstream API a request is routed to, and what falls through to the
 * default — is the main regression surface.
 *
 * The proxy file declares several procedural functions at the top
 * level, so each test runs the script in a fresh `php -r` subprocess
 * to avoid "Cannot redeclare function" fatals.
 */
final class AvatarProxyTest extends TestCase
{
    /**
     * @param array<string,string> $get
     */
    private static function runAvatarProxy(array $get): string
    {
        // We can't safely inline the GET values into a `php -r` script
        // because user-supplied names can contain < > ' " etc. that
        // break shell escaping. Instead we base64-encode them and let
        // the subprocess decode the array.
        $getB64 = base64_encode((string) json_encode($get));

        $script = <<<'PHP'
            set_error_handler(static function (int $errno, string $errstr): bool {
                if ($errno === E_DEPRECATED
                    && (str_contains($errstr, 'imageantialias')
                        || str_contains($errstr, 'imagedestroy'))) {
                    return true;
                }
                return false;
            });

            $_GET = json_decode((string) base64_decode('GETVAR'), true);
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
            $_SERVER['HTTP_HOST'] = 'localhost';
            $_SERVER['REQUEST_METHOD'] = 'GET';

            ob_start();
            include 'PROXYPATH';
            $body = ob_get_clean();
            fwrite(STDOUT, $body);
            PHP;

        $script = str_replace(
            ['GETVAR', 'PROXYPATH'],
            [
                $getB64,
                realpath(__DIR__ . '/../../services/avatar-proxy.php'),
            ],
            $script
        );

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open(
            ['php', '-r', $script],
            $descriptors,
            $pipes,
            dirname(__DIR__, 2)
        );
        if (!is_resource($process)) {
            self::fail('Could not launch PHP subprocess to run avatar-proxy.php');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            self::fail("avatar-proxy.php subprocess exited with code $exitCode: $stderr");
        }

        return (string) $stdout;
    }

    // ---------------------------------------------------------------------
    // Default / unknown type dispatch
    // ---------------------------------------------------------------------

    public function testMissingTypeFallsThroughToDefault(): void
    {
        $body = self::runAvatarProxy([]);

        // The shipped default.png is a real PNG, so the proxy must echo
        // its bytes verbatim. The PNG signature is the only reliable
        // contract we can assert on without coupling to image content.
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testUnknownTypeFallsThroughToDefault(): void
    {
        $body = self::runAvatarProxy(['type' => 'mystery-type']);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    // ---------------------------------------------------------------------
    // QQ dispatch
    // ---------------------------------------------------------------------

    public function testQqTypeWithNonNumericQqFallsThroughToDefault(): void
    {
        // The QQ validator only accepts digits; letters / symbols
        // must be rejected so an attacker cannot use the proxy to
        // probe the cache directory.
        $body = self::runAvatarProxy(['type' => 'qq', 'qq' => 'abc123']);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testQqTypeWithEmptyQqFallsThroughToDefault(): void
    {
        $body = self::runAvatarProxy(['type' => 'qq', 'qq' => '']);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testQqTypeWithNumericQqButNoCacheFallsThroughToDefault(): void
    {
        // A purely-numeric QQ with no cache hit must still produce
        // a valid image (the default), not a 404 or empty body.
        $body = self::runAvatarProxy(['type' => 'qq', 'qq' => '12345678']);

        $this->assertNotEmpty($body);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testQqTypeWithSpecialCharactersInQqFallsThroughToDefault(): void
    {
        // Path-traversal / SQL-injection bait must not break dispatch.
        $body = self::runAvatarProxy(['type' => 'qq', 'qq' => '../etc/passwd']);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    // ---------------------------------------------------------------------
    // Gravatar dispatch
    // ---------------------------------------------------------------------

    public function testGravatarTypeWithEmptyEmailFallsThroughToDefault(): void
    {
        $body = self::runAvatarProxy(['type' => 'gravatar', 'email' => '']);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testGravatarTypeWithEmailButNoCacheFallsThroughToDefault(): void
    {
        $body = self::runAvatarProxy([
            'type' => 'gravatar',
            'email' => 'nobody@example.com',
        ]);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    // ---------------------------------------------------------------------
    // Initials dispatch (GD-generated)
    // ---------------------------------------------------------------------

    public function testInitialsTypeWithNameGeneratesPng(): void
    {
        $body = self::runAvatarProxy(['type' => 'initials', 'name' => 'Alice']);

        $this->assertNotEmpty($body);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testInitialsTypeFallsBackToQuestionMarkForEmptyName(): void
    {
        $body = self::runAvatarProxy(['type' => 'initials', 'name' => '']);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testInitialsTypeWithCjkNameGeneratesPng(): void
    {
        $body = self::runAvatarProxy(['type' => 'initials', 'name' => '小李']);

        $this->assertNotEmpty($body);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testInitialsTypeIgnoresInjectedHtml(): void
    {
        $body = self::runAvatarProxy([
            'type' => 'initials',
            'name' => '<script>alert(1)</script>',
        ]);

        // Output is binary, never HTML.
        $this->assertStringStartsWith("\x89PNG", $body);
        $this->assertStringNotContainsString('<script', $body);
    }
}
