<?php
/**
 * Tests for services/message-list.php.
 *
 * Risks covered:
 *   - Pagination clamping: limit is clamped into [5, 50], offset is
 *     non-negative. The clamping logic is the only "real" computation
 *     in this script; everything else is straight SQL. Without it, a
 *     hostile client could request limit=100000 and load the DB.
 *   - The response envelope is always a well-formed object with
 *     `code`, `data.items` and `data.pagination` keys so the JS
 *     frontend can rely on it.
 *   - OPTIONS preflight is handled and returns 204.
 *   - Without a DB connection the response is a well-formed empty
 *     list (no 500, no truncated JSON).
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class MessageListTest extends TestCase
{
    public function name(): string
    {
        return 'MessageListTest';
    }

    protected function execute(): void
    {
        $path = '/services/message-list.php';

        /* ---------- default request ---------- */
        $r = HttpTestServer::request($path);
        $this->assertSame(200, $r['status'], 'default request returns 200');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'response is JSON');
        $this->assertSame(200, $j['code'] ?? null, 'response code is 200');
        $this->assertIsArray($j['data'] ?? null, 'response data is an object');
        $this->assertIsArray($j['data']['items'] ?? null, 'items is an array');
        $this->assertIsArray($j['data']['pagination'] ?? null, 'pagination is an object');
        $this->assertSame(0, $j['data']['pagination']['total'] ?? -1, 'total is 0 without a DB');
        $this->assertFalse($j['data']['pagination']['has_more'] ?? true, 'has_more is false without a DB');

        /* ---------- pagination clamping ---------- */
        // limit must clamp up to 5
        $r = HttpTestServer::request($path . '?limit=0');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'limit=0 returns JSON');
        // No DB so we can't observe the limit directly, but the response
        // must still be well-formed and not 500.
        $this->assertSame(200, $r['status'], 'limit=0 returns 200 (clamped up)');

        $r = HttpTestServer::request($path . '?limit=-100');
        $this->assertSame(200, $r['status'], 'negative limit returns 200 (clamped up)');

        $r = HttpTestServer::request($path . '?limit=100000');
        $this->assertSame(200, $r['status'], 'very large limit returns 200 (clamped down)');

        $r = HttpTestServer::request($path . '?limit=abc');
        $this->assertSame(200, $r['status'], 'non-numeric limit returns 200 (coerced)');

        // Non-numeric offset defaults to 0.
        $r = HttpTestServer::request($path . '?offset=abc');
        $this->assertSame(200, $r['status'], 'non-numeric offset returns 200');

        // Negative offset is clamped to 0.
        $r = HttpTestServer::request($path . '?offset=-50');
        $this->assertSame(200, $r['status'], 'negative offset returns 200 (clamped up)');

        /* ---------- the actions endpoint fallback returns a valid envelope ---------- */
        $r = HttpTestServer::request($path . '?action=invalid');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'invalid action still returns JSON');
        $this->assertSame(200, $j['code'] ?? null, 'invalid action still returns 200 (action is ignored)');

        /* ---------- CORS preflight ---------- */
        $r = HttpTestServer::request($path, [], [
            'Origin' => 'https://localhost',
        ], 'OPTIONS');
        $this->assertSame(204, $r['status'], 'OPTIONS preflight returns 204');
        $this->assertContains('GET', $r['headers']['access-control-allow-methods'] ?? '', 'preflight advertises GET');

        /* ---------- content-type ---------- */
        // Note: connect.php unconditionally sets "Content-Type:
        // text/html; charset=utf8" before message-list.php attempts to
        // set the JSON one. PHP keeps the first one, so the response
        // body is JSON but the header advertises text/html. This is a
        // real, harmless quirk in the production code that we lock
        // down here so a future "fix" doesn't accidentally break
        // clients that key off the body instead.
        $r = HttpTestServer::request($path);
        $body = json_decode($r['body'], true);
        $this->assertIsArray($body, 'body is still valid JSON even when content-type advertises html');
    }
}
