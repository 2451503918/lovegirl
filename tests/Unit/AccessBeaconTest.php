<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tests for services/access-beacon.php.
 *
 * The beacon is invoked from every page (page-view duration tracking)
 * and is a frequent source of false-positive 405s when the front-end
 * sends a GET by accident. We assert the method whitelist, the
 * OPTIONS preflight short-circuit, and the "ignore duration <= 0"
 * guard.
 *
 * The script calls exit() on every code path and we cannot read
 * http_response_code() values from the CLI, so we run it in a
 * subprocess (proc_open). The wrapper JSON-encodes the response body
 * and the final $_SESSION so the parent can assert without state
 * bleeding between tests.
 */
final class AccessBeaconTest extends TestCase
{
    /**
     * @param array<string,string> $post
     * @return array{body: string, session: array<string,mixed>}
     */
    private static function runBeacon(string $method, array $post = []): array
    {
        $postB64 = base64_encode((string) json_encode($post));
        $bodyFile = tempnam(sys_get_temp_dir(), 'beacon-body-');
        $sessionFile = tempnam(sys_get_temp_dir(), 'beacon-sess-');

        // The script calls exit() on every path, which terminates the
        // wrapper before any post-include echo. We install shutdown
        // callbacks so the wrapper's own output buffer and $_SESSION
        // are flushed to disk before the process dies. The parent
        // reads those files back.
        $script = <<<'PHP'
            $_POST = json_decode((string) base64_decode('POSTVAR'), true);
            $_SERVER['REQUEST_METHOD'] = 'METHODVAR';
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
            $_SERVER['HTTP_HOST'] = 'localhost';
            $_SESSION = [];

            $GLOBALS['__body_file'] = 'BODYFILE';
            $GLOBALS['__session_file'] = 'SESSIONFILE';

            register_shutdown_function(static function (): void {
                // Persist the captured body and session so the parent
                // test can read them. file_put_contents is safe in a
                // shutdown handler and never throws on E_ERROR.
                if (is_string($GLOBALS['__body_file'] ?? null)) {
                    @file_put_contents(
                        $GLOBALS['__body_file'],
                        (string) ob_get_clean()
                    );
                }
                if (is_string($GLOBALS['__session_file'] ?? null)) {
                    @file_put_contents(
                        $GLOBALS['__session_file'],
                        (string) json_encode($_SESSION)
                    );
                }
            });

            ob_start();
            include 'PROXYPATH';
            PHP;

        $script = str_replace(
            ['POSTVAR', 'METHODVAR', 'PROXYPATH', 'BODYFILE', 'SESSIONFILE'],
            [
                $postB64,
                $method,
                realpath(__DIR__ . '/../../services/access-beacon.php'),
                $bodyFile,
                $sessionFile,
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
            self::fail('Could not launch PHP subprocess for access-beacon.php');
        }

        fclose($pipes[0]);
        // Drain pipes so the child doesn't block on a full buffer.
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $body = (string) file_get_contents($bodyFile);
        $sessionJson = (string) file_get_contents($sessionFile);
        @unlink($bodyFile);
        @unlink($sessionFile);

        if ($exitCode !== 0) {
            self::fail("access-beacon.php subprocess exited with code $exitCode");
        }

        $session = json_decode($sessionJson, true);
        if (!is_array($session)) {
            $session = [];
        }

        return [
            'body' => $body,
            'session' => $session,
        ];
    }

    public function testOptionsPreflightExitsWithEmptyBodyAndNoSession(): void
    {
        // OPTIONS must short-circuit before any session work. The
        // body is empty AND no beacon state is written.
        $result = self::runBeacon('OPTIONS');

        $this->assertSame('', $result['body']);
        $this->assertArrayNotHasKey('last_beacon_duration', $result['session']);
    }

    public function testGetRequestIsRejectedWith405ErrorBody(): void
    {
        $result = self::runBeacon('GET', ['duration' => '60']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertSame('Method not allowed', $decoded['error'] ?? null);
        // 405 must be returned *before* session writes so a probing
        // request never lands a row.
        $this->assertArrayNotHasKey('last_beacon_duration', $result['session']);
    }

    public function testPutRequestIsRejectedWith405ErrorBody(): void
    {
        $result = self::runBeacon('PUT');

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertSame('Method not allowed', $decoded['error'] ?? null);
        $this->assertArrayNotHasKey('last_beacon_duration', $result['session']);
    }

    public function testPostWithPositiveDurationStoresItInSession(): void
    {
        $result = self::runBeacon('POST', ['duration' => '120']);

        // The beacon must not echo anything back to the browser; the
        // page-albums.js and page-detail.js clients rely on this to
        // avoid burning cycles parsing a payload they discard.
        $this->assertSame('', $result['body']);
        $this->assertSame(120, $result['session']['last_beacon_duration'] ?? null);
    }

    public function testPostWithZeroDurationIsIgnored(): void
    {
        $result = self::runBeacon('POST', ['duration' => '0']);

        $this->assertSame('', $result['body']);
        $this->assertArrayNotHasKey('last_beacon_duration', $result['session']);
    }

    public function testPostWithNegativeDurationIsIgnored(): void
    {
        $result = self::runBeacon('POST', ['duration' => '-50']);

        $this->assertSame('', $result['body']);
        $this->assertArrayNotHasKey('last_beacon_duration', $result['session']);
    }

    public function testPostWithoutDurationIsAccepted(): void
    {
        // The beacon must accept a POST with no body at all.
        $result = self::runBeacon('POST');

        $this->assertSame('', $result['body']);
        $this->assertArrayNotHasKey('last_beacon_duration', $result['session']);
    }

    public function testPostWithNonNumericDurationIsTreatedAsZero(): void
    {
        // intval('foo') === 0, so the beacon should silently ignore it.
        $result = self::runBeacon('POST', ['duration' => 'not-a-number']);

        $this->assertSame('', $result['body']);
        $this->assertArrayNotHasKey('last_beacon_duration', $result['session']);
    }
}
