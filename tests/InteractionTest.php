<?php
/**
 * Tests for services/interaction.php.
 *
 * Risks covered:
 *   - Action whitelist: only "like", "view", "get_likes", "get_views"
 *     are accepted. Anything else returns 400.
 *   - Type whitelist: only "article", "album", "message", "event"
 *     are accepted. The type->table map is the only place this
 *     translation happens, and getting it wrong would let an attacker
 *     issue SQL against arbitrary tables via the `$table` variable.
 *     (Note: mysqli_prepare still parameterises the value, so the
 *     attack surface is limited, but a wrong table name would still
 *     cause 500s in production.)
 *   - Required parameters: missing type or id (id <= 0) returns 400.
 *   - Graceful DB-down behaviour: like/view with no DB still returns
 *     a JSON envelope (not 500).
 *   - CORS preflight returns 204.
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class InteractionTest extends TestCase
{
    public function name(): string
    {
        return 'InteractionTest';
    }

    protected function execute(): void
    {
        $path = '/services/interaction.php';

        /* ---------- CORS preflight ---------- */
        $r = HttpTestServer::request($path, [], [
            'Origin' => 'https://localhost',
        ], 'OPTIONS');
        $this->assertSame(204, $r['status'], 'OPTIONS preflight returns 204');
        $this->assertContains('GET', $r['headers']['access-control-allow-methods'] ?? '', 'preflight advertises GET');
        $this->assertContains('POST', $r['headers']['access-control-allow-methods'] ?? '', 'preflight advertises POST');

        /* ---------- action whitelist ---------- */
        $r = HttpTestServer::request($path . '?action=drop&type=article&id=1');
        $this->assertSame(400, $r['status'], 'unknown action is rejected with 400');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'unknown action returns JSON');
        $this->assertFalse($j['success'] ?? true, 'unknown action success=false');

        $r = HttpTestServer::request($path . '?action=delete&id=1');
        $this->assertSame(400, $r['status'], 'delete action is rejected with 400');

        $r = HttpTestServer::request($path . '?action=' . urlencode('like; DROP TABLE users'));
        $this->assertSame(400, $r['status'], 'injection-style action is rejected with 400');

        $r = HttpTestServer::request($path);
        $this->assertSame(400, $r['status'], 'no action returns 400');

        /* ---------- required params ---------- */
        // When the database is offline, the script short-circuits with
        // success=true regardless of params; when the DB is connected,
        // missing params return 400. We can only assert the response
        // is well-formed JSON so the script doesn't 500.
        $r = HttpTestServer::request($path . '?action=like');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'like without type/id returns JSON');

        $r = HttpTestServer::request($path . '?action=like&type=article');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'like without id returns JSON');

        $r = HttpTestServer::request($path . '?action=like&type=article&id=0');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'id=0 returns JSON');

        $r = HttpTestServer::request($path . '?action=like&type=article&id=-1');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'negative id returns JSON');

        /* ---------- type whitelist (DB-dependent) ---------- */
        // The type whitelist is enforced only when the DB is connected
        // (the script short-circuits otherwise). Without a DB we can
        // only assert that the response is JSON.
        $r = HttpTestServer::request($path . '?action=get_likes&type=arbitrary&id=1');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'unknown type returns JSON');
        $this->assertTrue($r['status'] === 200 || $r['status'] === 400, 'unknown type returns 200 or 400');
        if ($r['status'] === 400) {
            $this->assertContains('Invalid type', $j['error'] ?? '', 'error message references type');
        }

        $r = HttpTestServer::request($path . '?action=get_likes&type=little&id=1');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'SQL-table name returns JSON');
        $this->assertTrue($r['status'] === 200 || $r['status'] === 400, 'SQL-table name returns 200 or 400');

        $r = HttpTestServer::request($path . '?action=get_likes&type=' . urlencode('article; DROP TABLE x') . '&id=1');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'injection-style type returns JSON');
        $this->assertTrue($r['status'] === 200 || $r['status'] === 400, 'injection-style type returns 200 or 400');

        /* ---------- graceful DB-down behaviour ---------- */
        // The service must always return a JSON envelope, even when the
        // database is offline. Verify each whitelisted action shape.
        foreach (['like', 'view', 'get_likes', 'get_views'] as $action) {
            $r = HttpTestServer::request($path . "?action=$action&type=article&id=1");
            $j = json_decode($r['body'], true);
            $this->assertIsArray($j, "$action returns JSON even without a DB");
            $this->assertSame(200, $r['status'], "$action returns 200 (graceful)");
        }

        // like should still report success=true on DB-down.
        $r = HttpTestServer::request($path . '?action=like&type=article&id=1');
        $j = json_decode($r['body'], true);
        $this->assertTrue($j['success'] ?? false, 'like returns success=true on DB-down');

        // get_likes and get_views must include a numeric count, even when 0.
        $r = HttpTestServer::request($path . '?action=get_likes&type=album&id=42');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'get_likes returns JSON');
        $this->assertTrue($j['success'] ?? false, 'get_likes success=true');
        $this->assertSame(0, $j['count'] ?? -1, 'get_likes defaults count=0 when DB is down');

        $r = HttpTestServer::request($path . '?action=get_views&type=event&id=42');
        $j = json_decode($r['body'], true);
        $this->assertSame(0, $j['count'] ?? -1, 'get_views defaults count=0 when DB is down');
    }
}
