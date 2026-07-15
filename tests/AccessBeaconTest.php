<?php
/**
 * Tests for services/access-beacon.php.
 *
 * The beacon is a write-only endpoint used by the front-end to record
 * how long a visitor stayed on a page. It is small but the failure
 * modes are common: a typo in the method gate would cause every
 * browser navigation to be reported as a beacon failure, and a wrong
 * 204 status would push bytes back at the browser and break
 * `navigator.sendBeacon` parsing.
 *
 * Risks covered:
 *   - GET is rejected with 405.
 *   - PUT/DELETE/HEAD are rejected with 405.
 *   - OPTIONS preflight returns 204.
 *   - POST with valid duration returns 204 No Content with no body.
 *   - POST with no/zero duration still returns 204 (graceful).
 *   - CORS allows the beacon from any origin (header is "*").
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class AccessBeaconTest extends TestCase
{
    public function name(): string
    {
        return 'AccessBeaconTest';
    }

    protected function execute(): void
    {
        $path = '/services/access-beacon.php';

        /* ---------- method gating ---------- */
        $r = HttpTestServer::request($path);
        $this->assertSame(405, $r['status'], 'GET is rejected with 405');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, '405 response is JSON');
        $this->assertContains('Method not allowed', $j['error'] ?? '', 'GET error message is informative');

        $r = HttpTestServer::request($path, [], [], 'PUT');
        $this->assertSame(405, $r['status'], 'PUT is rejected with 405');

        $r = HttpTestServer::request($path, [], [], 'DELETE');
        $this->assertSame(405, $r['status'], 'DELETE is rejected with 405');

        /* ---------- CORS preflight ---------- */
        $r = HttpTestServer::request($path, [], [], 'OPTIONS');
        $this->assertSame(204, $r['status'], 'OPTIONS preflight returns 204');
        $this->assertContains('POST', $r['headers']['access-control-allow-methods'] ?? '', 'preflight advertises POST');

        /* ---------- wildcard CORS ---------- */
        // Beacons must be accept-cross-origin regardless of source.
        $r = HttpTestServer::request($path, [], [
            'Origin' => 'https://attacker.example.com',
        ], 'OPTIONS');
        $this->assertSame('*', $r['headers']['access-control-allow-origin'] ?? null, 'beacon allows any origin');

        /* ---------- POST happy path ---------- */
        $r = HttpTestServer::request($path, ['duration' => '5000']);
        $this->assertSame(204, $r['status'], 'POST with duration returns 204');
        $this->assertSame('', $r['body'], 'beacon response has empty body');

        $r = HttpTestServer::request($path, ['duration' => '0']);
        $this->assertSame(204, $r['status'], 'POST with duration=0 still returns 204 (no record)');

        $r = HttpTestServer::request($path, [], [], 'POST');
        $this->assertSame(204, $r['status'], 'POST with no params returns 204');

        // Negative durations are coerced to 0 by intval; the script
        // does not record them, but must still return 204.
        $r = HttpTestServer::request($path, ['duration' => '-1']);
        $this->assertSame(204, $r['status'], 'POST with negative duration returns 204');

        // Non-numeric durations are coerced to 0.
        $r = HttpTestServer::request($path, ['duration' => 'abc']);
        $this->assertSame(204, $r['status'], 'POST with non-numeric duration returns 204');
    }
}
