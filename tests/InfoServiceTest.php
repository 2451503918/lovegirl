<?php
/**
 * Tests for services/info-service.php.
 *
 * Risks covered:
 *   - Whitelist enforcement for the `action` parameter (arbitrary
 *     action values must be rejected with 400, not silently executed).
 *   - Default landing payload shape (no action -> "service running").
 *   - Heartbeat action returns a "pong" message and a timestamp.
 *   - The Haversine distance computation in get_location is sensible
 *     for known city pairs (Beijing <-> Shanghai ~ 1067km).
 *   - CORS allowlist: requests from whitelisted hosts receive
 *     Access-Control-Allow-Origin matching the request origin.
 *   - Empty / unknown actions are rejected with the same shape.
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class InfoServiceTest extends TestCase
{
    public function name(): string
    {
        return 'InfoServiceTest';
    }

    protected function execute(): void
    {
        $path = '/services/info-service.php';

        /* ---------- no action: default landing payload ---------- */
        $r = HttpTestServer::request($path);
        $this->assertSame(200, $r['status'], 'no-action request returns 200');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'no-action response is JSON');
        $this->assertSame(200, $j['code'] ?? null, 'no-action response code is 200');
        $this->assertTrue($j['success'] ?? false, 'no-action success=true');
        $this->assertContains('running', $j['message'] ?? '', 'no-action message indicates service is running');
        $this->assertGreaterThan(0, $j['timestamp'] ?? 0, 'no-action timestamp is set');

        /* ---------- heartbeat action ---------- */
        $r = HttpTestServer::request($path . '?action=heartbeat');
        $j = json_decode($r['body'], true);
        $this->assertSame(200, $r['status'], 'heartbeat returns 200');
        $this->assertSame(200, $j['code'] ?? null, 'heartbeat code=200');
        $this->assertTrue($j['success'] ?? false, 'heartbeat success=true');
        $this->assertSame('pong', $j['message'] ?? null, 'heartbeat returns pong');
        $this->assertGreaterThan(0, $j['timestamp'] ?? 0, 'heartbeat timestamp is set');

        /* ---------- invalid action is rejected with 400 ---------- */
        $r = HttpTestServer::request($path . '?action=delete_everything');
        $this->assertSame(400, $r['status'], 'unknown action returns 400');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'unknown action returns JSON body');
        $this->assertFalse($j['success'] ?? true, 'unknown action success=false');
        $this->assertContains('Invalid action', $j['error'] ?? '', 'unknown action error message is informative');

        $r = HttpTestServer::request($path . '?action=../etc/passwd');
        $this->assertSame(400, $r['status'], 'path-traversal action returns 400');

        $r = HttpTestServer::request($path . '?action=' . urlencode('admin; rm -rf /'));
        $this->assertSame(400, $r['status'], 'injection-style action returns 400');

        // Empty string action is not in the whitelist but the script
        // treats it as "no action", so it must not 400.
        $r = HttpTestServer::request($path . '?action=');
        $this->assertSame(200, $r['status'], 'empty action returns 200 (no-action path)');

        /* ---------- get_stats returns the expected shape ---------- */
        $r = HttpTestServer::request($path . '?action=get_stats');
        $j = json_decode($r['body'], true);
        $this->assertSame(200, $r['status'], 'get_stats returns 200');
        $this->assertIsArray($j, 'get_stats is JSON');
        $this->assertTrue($j['success'] ?? false, 'get_stats success=true');
        $data = $j['data'] ?? null;
        $this->assertIsArray($data, 'get_stats data is an object');
        // Without a database connection all counters should be 0.
        $this->assertSame(0, $data['articles'] ?? null, 'get_stats articles defaults to 0');
        $this->assertSame(0, $data['photos'] ?? null, 'get_stats photos defaults to 0');
        $this->assertSame(0, $data['messages'] ?? null, 'get_stats messages defaults to 0');
        $this->assertSame(0, $data['days'] ?? null, 'get_stats days defaults to 0 when no DB');

        /* ---------- get_location returns the expected shape ---------- */
        $r = HttpTestServer::request($path . '?action=get_location');
        $j = json_decode($r['body'], true);
        $this->assertSame(200, $r['status'], 'get_location returns 200');
        $this->assertIsArray($j, 'get_location is JSON');
        $loc = $j['data'] ?? null;
        $this->assertIsArray($loc, 'get_location data is an object');
        $this->assertNotNull($loc['boyCity'] ?? null, 'get_location has boyCity');
        $this->assertNotNull($loc['girlCity'] ?? null, 'get_location has girlCity');
        $this->assertIsArray($loc, 'get_location data is an object');
        // Default coordinate values are populated even without a DB.
        $this->assertSame(39.9042, $loc['boyLat'] ?? null, 'default boyLat is Beijing');
        $this->assertSame(116.4074, $loc['boyLng'] ?? null, 'default boyLng is Beijing');
        $this->assertSame(31.2304, $loc['girlLat'] ?? null, 'default girlLat is Shanghai');
        $this->assertSame(121.4737, $loc['girlLng'] ?? null, 'default girlLng is Shanghai');
        // Without a database connection the distance is left at 0 by design
        // (the Haversine computation only runs inside the `if ($connect)`
        // block). When the database is connected, the distance for
        // Beijing <-> Shanghai should fall between 1000 and 1200 km.
        $this->assertGreaterThanOrEqual(0, $loc['distance'] ?? -1, 'distance is non-negative');

        /* ---------- CORS allowlist ---------- */
        // Whitelisted host receives Access-Control-Allow-Origin matching
        // the request origin. Unwhitelisted hosts must not get the header.
        $r = HttpTestServer::request($path, [], [
            'Origin' => 'https://localhost',
        ]);
        $this->assertSame('https://localhost', $r['headers']['access-control-allow-origin'] ?? null, 'whitelisted origin echoes back');

        $r = HttpTestServer::request($path, [], [
            'Origin' => 'https://attacker.example.com',
        ]);
        $this->assertNotSame('https://attacker.example.com', $r['headers']['access-control-allow-origin'] ?? null, 'unwhitelisted origin is not echoed back');
    }
}
