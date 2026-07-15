<?php
/**
 * Tests for services/message.php.
 *
 * Risks covered:
 *   - Method gating: GET/PUT/DELETE are rejected with 405.
 *   - CORS preflight: OPTIONS returns 204 with appropriate headers.
 *   - When the database is not connected, submissions are silently
 *     accepted in demo mode (success=true, code=200) so a missing DB
 *     never breaks the user-facing flow.
 *   - Response is always JSON with a `success` flag and a `code`.
 *   - CSRF-aware code path: the script reads `lot_number` and friends;
 *     partial/incomplete Geetest payloads are not accepted (only
 *     reachable when the Geetest ID is configured; in the test
 *     environment it isn't, so we still cover the early-return).
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class MessageTest extends TestCase
{
    public function name(): string
    {
        return 'MessageTest';
    }

    protected function execute(): void
    {
        $path = '/services/message.php';

        /* ---------- method gating ---------- */
        $r = HttpTestServer::request($path); // GET
        $this->assertSame(405, $r['status'], 'GET is rejected with 405');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, '405 response is JSON');
        $this->assertFalse($j['success'] ?? true, 'GET success=false');
        $this->assertSame(405, $j['code'] ?? null, 'GET code=405');

        // Use a custom PUT-style request via the curl path.
        $r = HttpTestServer::request($path, [], [], 'PUT');
        // This will still be treated as PUT by the server; we only need
        // to confirm that the path is well-formed JSON, not a 500.
        $this->assertSame(405, $r['status'], 'PUT is rejected with 405');

        $r = HttpTestServer::request($path, [], [], 'DELETE');
        $this->assertSame(405, $r['status'], 'DELETE is rejected with 405');

        /* ---------- CORS preflight ---------- */
        $r = HttpTestServer::request($path, [], [
            'Origin' => 'https://localhost',
        ], 'OPTIONS');
        // OPTIONS preflight is allowed: should be 204 No Content.
        $this->assertSame(204, $r['status'], 'OPTIONS preflight returns 204');
        $this->assertContains('POST', $r['headers']['access-control-allow-methods'] ?? '', 'preflight advertises POST');
        $this->assertContains('localhost', $r['headers']['access-control-allow-origin'] ?? '', 'preflight echoes whitelisted origin');

        // Actually sending OPTIONS to a non-browser doesn't differ here,
        // but re-checking the body is empty is a good regression guard.
        $this->assertSame('', $r['body'], 'preflight has no body');

        /* ---------- demo mode (no DB) ---------- */
        $r = HttpTestServer::request($path, [
            'name' => 'Alice',
            'text' => 'hello world',
        ]);
        $this->assertSame(200, $r['status'], 'POST without DB returns 200 in demo mode');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'demo response is JSON');
        $this->assertTrue($j['success'] ?? false, 'demo response success=true');
        $this->assertSame(200, $j['code'] ?? null, 'demo response code=200');
        $this->assertContains('演示', $j['msg'] ?? '', 'demo response message indicates demo mode');

        // XSS payload is accepted as input in demo mode; the script
        // only escapes once a DB is connected. Either way, the demo
        // path must not crash on a hostile payload.
        $r = HttpTestServer::request($path, [
            'name' => '<script>alert(1)</script>',
            'text' => '"><img src=x onerror=alert(1)>',
        ]);
        $this->assertSame(200, $r['status'], 'POST with XSS payload is still accepted in demo mode');
        $this->assertSame(200, json_decode($r['body'], true)['code'] ?? 0, 'demo mode returns code 200 even for hostile payloads');

        // 1MB text payload: the demo path must not 500, and must keep
        // the JSON shape consistent (not truncated mid-response).
        $r = HttpTestServer::request($path, [
            'name' => 'B',
            'text' => str_repeat('a', 100000),
        ]);
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'large payload response is well-formed JSON');
        $this->assertTrue($j['success'] ?? false, 'large payload still succeeds in demo mode');

        /* ---------- Geetest ID not configured: form params are ignored ---------- */
        $r = HttpTestServer::request($path, [
            'name' => 'C',
            'text' => 'geetest stub',
            'lot_number' => 'xxx',
            'captcha_output' => 'yyy',
            'pass_token' => 'zzz',
            'gen_time' => '1',
        ]);
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'Geetest-stamped request is JSON');
        $this->assertTrue($j['success'] ?? false, 'Geetest fields are ignored when GEETEST_ID is not configured');
    }
}
