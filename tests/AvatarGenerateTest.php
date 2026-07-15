<?php
/**
 * Tests for services/avatar-generate.php.
 *
 * The script reads `name` and `size` from $_GET, clamps the size into
 * the 16..512 range, picks a colour deterministically from crc32(name),
 * and renders a PNG containing the first character of the name.
 *
 * Critical risks covered:
 *   - size overflow / underflow (used downstream as image dimensions)
 *   - empty / non-ASCII name fallback to "?"
 *   - consistent deterministic colour selection for the same name
 *   - PNG magic bytes and Content-Type are set
 *
 * The service is exercised via the PHP built-in web server so we can
 * observe real HTTP headers and the status code.
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class AvatarGenerateTest extends TestCase
{
    public function name(): string
    {
        return 'AvatarGenerateTest';
    }

    protected function execute(): void
    {
        $path = '/services/avatar-generate.php';
        $pngMagic = "\x89PNG\r\n\x1a\n";

        /* ---------- defaults ---------- */
        $r = HttpTestServer::request($path);
        $this->assertSame(200, $r['status'], 'default request returns 200');
        $this->assertContains('image/png', $r['headers']['content-type'] ?? '', 'Content-Type is image/png');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'output is a valid PNG when no params given');
        $this->assertContains('max-age=', $r['headers']['cache-control'] ?? '', 'Cache-Control header is set');

        /* ---------- size clamping ---------- */
        // size < 16 must clamp to 16
        $r = HttpTestServer::request($path . '?name=A&size=0');
        $this->assertSame(200, $r['status'], 'size=0 still returns 200');
        $this->assertSame(16, $this->pngWidth($r['body']), 'size=0 clamps to 16x16');
        $this->assertSame(16, $this->pngHeight($r['body']), 'size=0 clamps to 16x16 height');

        $r = HttpTestServer::request($path . '?name=A&size=5');
        $this->assertSame(16, $this->pngWidth($r['body']), 'size=5 (below floor) clamps to 16x16');
        $this->assertSame(16, $this->pngHeight($r['body']), 'size=5 (below floor) clamps to 16x16 height');

        $r = HttpTestServer::request($path . '?name=A&size=9999');
        $this->assertSame(512, $this->pngWidth($r['body']), 'size=9999 (above ceiling) clamps to 512x512');
        $this->assertSame(512, $this->pngHeight($r['body']), 'size=9999 (above ceiling) clamps to 512x512 height');

        // Negative sizes are coerced to 0 by intval and clamped up to 16.
        $r = HttpTestServer::request($path . '?name=A&size=-100');
        $this->assertSame(16, $this->pngWidth($r['body']), 'negative size clamps to 16x16');

        // Non-numeric size is coerced to 0 by intval and clamped to 16.
        $r = HttpTestServer::request($path . '?name=A&size=abc');
        $this->assertSame(16, $this->pngWidth($r['body']), 'non-numeric size clamps to 16x16');

        /* ---------- output is bounded by declared dimensions ---------- */
        $r = HttpTestServer::request($path . '?name=X&size=64');
        $this->assertSame(64, $this->pngWidth($r['body']), 'PNG width matches requested size 64');
        $this->assertSame(64, $this->pngHeight($r['body']), 'PNG height matches requested size 64');

        $r = HttpTestServer::request($path . '?name=X&size=8');
        $this->assertSame(16, $this->pngWidth($r['body']), 'PNG width clamps to 16 when requested size is 8');

        $r = HttpTestServer::request($path . '?name=X&size=1024');
        $this->assertSame(512, $this->pngWidth($r['body']), 'PNG width clamps to 512 when requested size is 1024');

        /* ---------- name handling ---------- */
        $r = HttpTestServer::request($path . '?name=&size=32');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'empty name still produces a PNG');
        $this->assertSame(32, $this->pngWidth($r['body']), 'empty name respects size param');

        $r = HttpTestServer::request($path . '?name=%20%20%20&size=32');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'whitespace-only name still produces a PNG');

        // CJK name (multibyte) must not crash and must produce a PNG.
        $r = HttpTestServer::request($path . '?name=' . urlencode('小明') . '&size=48');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'CJK multibyte name produces a PNG');
        $this->assertSame(48, $this->pngWidth($r['body']), 'CJK name respects size param');

        // Emoji name must not crash.
        $r = HttpTestServer::request($path . '?name=' . urlencode('❤️') . '&size=48');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'emoji name produces a PNG');

        /* ---------- determinism: same name -> same image bytes ---------- */
        $a1 = HttpTestServer::request($path . '?name=Alice&size=100')['body'];
        $a2 = HttpTestServer::request($path . '?name=Alice&size=100')['body'];
        $b1 = HttpTestServer::request($path . '?name=Bob&size=100')['body'];

        $this->assertSame($a1, $a2, 'same name produces identical PNG bytes (crc32 hash)');
        $this->assertNotSame($a1, $b1, 'different names produce different PNG bytes');

        // PNG must end with the IEND chunk marker.
        $this->assertContains('IEND', substr($a1, -16), 'PNG ends with IEND chunk');
    }

    private function pngWidth(string $png): int
    {
        $w = ord($png[16]) << 24 | ord($png[17]) << 16 | ord($png[18]) << 8 | ord($png[19]);
        return $w < 0 ? $w + 4294967296 : $w;
    }

    private function pngHeight(string $png): int
    {
        $h = ord($png[20]) << 24 | ord($png[21]) << 16 | ord($png[22]) << 8 | ord($png[23]);
        return $h < 0 ? $h + 4294967296 : $h;
    }
}
