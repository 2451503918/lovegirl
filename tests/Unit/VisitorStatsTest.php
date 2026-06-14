<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tests for services/visitor-stats.php.
 *
 * The visitor-stats service is a privacy-sensitive endpoint: every
 * page-view writes a row keyed by client IP. The two most
 * regression-prone pieces of logic are (1) the IP-validation helper
 * `getClientIP()` — if it ever trusts X-Forwarded-For, attackers can
 * poison the dataset, and (2) the database-unavailable fallback —
 * the page must still respond gracefully if the DB is offline.
 *
 * The script declares `getClientIP()` as a top-level function and
 * calls `exit()` on every code path. We therefore run it in a
 * `php -r` subprocess with a shutdown handler that captures the
 * response body and a getClientIP() sample to disk so the parent
 * test can assert on both.
 */
final class VisitorStatsTest extends TestCase
{
    /**
     * @param array<string,string> $get
     * @param array<string,string> $post
     * @return array{body: string, getClientIPResult: string}
     */
    private static function runScript(
        string $remoteAddr,
        array $get = [],
        array $post = []
    ): array {
        $getB64 = base64_encode((string) json_encode($get));
        $postB64 = base64_encode((string) json_encode($post));
        $bodyFile = tempnam(sys_get_temp_dir(), 'vs-body-');
        $ipFile = tempnam(sys_get_temp_dir(), 'vs-ip-');

        $script = <<<'PHP'
            $_GET = json_decode((string) base64_decode('GETVAR'), true);
            $_POST = json_decode((string) base64_decode('POSTVAR'), true);
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['REMOTE_ADDR'] = 'REMOTEVAR';
            $_SERVER['HTTP_HOST'] = 'localhost';
            $_SERVER['HTTP_ORIGIN'] = '';

            $GLOBALS['__body_file'] = 'BODYFILE';
            $GLOBALS['__ip_file'] = 'IPFILE';

            register_shutdown_function(static function (): void {
                if (is_string($GLOBALS['__body_file'] ?? null)) {
                    @file_put_contents(
                        $GLOBALS['__body_file'],
                        (string) ob_get_clean()
                    );
                }
                if (is_string($GLOBALS['__ip_file'] ?? null)
                    && function_exists('getClientIP')) {
                    @file_put_contents(
                        $GLOBALS['__ip_file'],
                        getClientIP()
                    );
                }
            });

            ob_start();
            include 'SCRIPTPATH';
            PHP;

        $script = str_replace(
            ['GETVAR', 'POSTVAR', 'REMOTEVAR', 'SCRIPTPATH', 'BODYFILE', 'IPFILE'],
            [
                $getB64,
                $postB64,
                $remoteAddr,
                realpath(__DIR__ . '/../../services/visitor-stats.php'),
                $bodyFile,
                $ipFile,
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
            self::fail('Could not launch PHP subprocess for visitor-stats.php');
        }

        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $body = (string) file_get_contents($bodyFile);
        $ipResult = (string) file_get_contents($ipFile);
        @unlink($bodyFile);
        @unlink($ipFile);

        if ($exitCode !== 0) {
            self::fail("visitor-stats.php subprocess exited with code $exitCode");
        }

        return [
            'body' => $body,
            'getClientIPResult' => $ipResult,
        ];
    }

    // ---------------------------------------------------------------------
    // getClientIP — REMOTE_ADDR only
    // ---------------------------------------------------------------------

    public function testGetClientIPReturnsRemAddrWhenValid(): void
    {
        $result = self::runScript('203.0.113.42');

        $this->assertSame('203.0.113.42', $result['getClientIPResult']);
    }

    public function testGetClientIPReturnsRemAddrForIpv6Loopback(): void
    {
        $result = self::runScript('::1');

        $this->assertSame('::1', $result['getClientIPResult']);
    }

    public function testGetClientIPFallsBackToZeroWhenRemAddrInvalid(): void
    {
        // An attacker tampering with the proxy must not be able to
        // inject a non-IP value into the visitor log; the helper
        // collapses invalid input to 0.0.0.0 instead of raising.
        $result = self::runScript('not-an-ip');

        $this->assertSame('0.0.0.0', $result['getClientIPResult']);
    }

    public function testGetClientIPIgnoresHeaderSpoofingByDesign(): void
    {
        // The function explicitly does NOT trust X-Forwarded-For
        // (comment in source: "Only trust REMOTE_ADDR for security").
        // We pass the X-Forwarded-For header in $_SERVER and assert
        // that the helper still returns REMOTE_ADDR, never the
        // header. This is a regression sentinel: if a future refactor
        // re-enables XFF, this test will fail.
        $getB64 = base64_encode('[]');
        $postB64 = base64_encode('[]');
        $bodyFile = tempnam(sys_get_temp_dir(), 'vs-body-');
        $ipFile = tempnam(sys_get_temp_dir(), 'vs-ip-');

        $script = <<<'PHP'
            $_GET = [];
            $_POST = [];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['REMOTE_ADDR'] = '198.51.100.7';
            $_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4';
            $_SERVER['HTTP_HOST'] = 'localhost';
            $_SERVER['HTTP_ORIGIN'] = '';

            $GLOBALS['__body_file'] = 'BODYFILE';
            $GLOBALS['__ip_file'] = 'IPFILE';

            register_shutdown_function(static function (): void {
                if (is_string($GLOBALS['__ip_file'] ?? null)
                    && function_exists('getClientIP')) {
                    @file_put_contents($GLOBALS['__ip_file'], getClientIP());
                }
            });

            include 'SCRIPTPATH';
            PHP;

        $script = str_replace(
            ['SCRIPTPATH', 'BODYFILE', 'IPFILE'],
            [
                realpath(__DIR__ . '/../../services/visitor-stats.php'),
                $bodyFile,
                $ipFile,
            ],
            $script
        );

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open(['php', '-r', $script], $descriptors, $pipes, dirname(__DIR__, 2));
        if (!is_resource($process)) {
            self::fail('Could not launch PHP subprocess');
        }
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        $ipResult = (string) file_get_contents($ipFile);
        @unlink($bodyFile);
        @unlink($ipFile);

        $this->assertSame('198.51.100.7', $ipResult);
    }

    // ---------------------------------------------------------------------
    // Database-unavailable fallback
    // ---------------------------------------------------------------------

    public function testReturnsDemoDataWhenDatabaseUnavailable(): void
    {
        // Config_DB.php is excluded from git and never present in CI,
        // so $db_connected will be false and the fallback fires.
        $result = self::runScript('127.0.0.1', ['action' => 'get_stats']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertSame(200, $decoded['code']);
        $this->assertArrayHasKey('data', $decoded);
        $this->assertArrayHasKey('today', $decoded['data']);
        $this->assertArrayHasKey('total', $decoded['data']);
        $this->assertArrayHasKey('visits', $decoded['data']['today']);
        $this->assertArrayHasKey('visitors', $decoded['data']['today']);
    }

    public function testReturnsDemoDataEvenForUnknownActionWithoutDb(): void
    {
        // Without a DB, *all* actions short-circuit to the demo
        // response, including a request that names an unknown
        // action. This is the current contract: the DB check fires
        // before the switch statement.
        $result = self::runScript('127.0.0.1', ['action' => 'this-action-does-not-exist']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertSame(200, $decoded['code']);
        $this->assertStringContainsString('demo data', $decoded['message'] ?? '');
    }

    public function testResponseIsValidJson(): void
    {
        // A malformed response (e.g. a stray echo leaking in) would
        // break the page-home.js client. This is a structural guard.
        $result = self::runScript('127.0.0.1');

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded, 'visitor-stats.php must emit a JSON object');
        $this->assertArrayHasKey('code', $decoded);
    }
}
