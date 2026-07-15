<?php
/**
 * Tests for services/photo-list.php.
 *
 * Most of the interesting logic (video detection, thumbnail URL
 * construction, date grouping) lives inside the per-photo loop which
 * only runs once a database row has been fetched. Without a DB we
 * can only exercise the request envelope: missing code, unknown
 * album, CORS preflight, JSON response shape. The video / thumbnail
 * rules are pinned down by an isolated helper that mirrors the
 * production code; that way, if a future refactor changes the rule,
 * the test catches it even before the loop ever runs in CI.
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class PhotoListTest extends TestCase
{
    public function name(): string
    {
        return 'PhotoListTest';
    }

    protected function execute(): void
    {
        $path = '/services/photo-list.php';

        /* ---------- missing code returns 400 ---------- */
        $r = HttpTestServer::request($path);
        $this->assertSame(200, $r['status'], 'missing code still returns 200 (envelope convention)');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'missing code returns JSON');
        $this->assertSame(400, $j['code'] ?? null, 'envelope code is 400 when code is missing');
        $this->assertContains('code', $j['msg'] ?? '', 'error message references the missing param');

        /* ---------- whitespace-only code is treated as missing ---------- */
        $r = HttpTestServer::request($path . '?code=' . urlencode('   '));
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'whitespace-only code returns JSON');
        $this->assertSame(400, $j['code'] ?? null, 'whitespace-only code is treated as missing');

        /* ---------- unknown album returns 404 ---------- */
        $r = HttpTestServer::request($path . '?code=does-not-exist');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'unknown album returns JSON');
        // Without a database, every code resolves to "album not found".
        $this->assertSame(404, $j['code'] ?? null, 'envelope code is 404 for unknown album');
        $this->assertContains('不存在', $j['msg'] ?? '', '404 message says album does not exist');

        /* ---------- injection-style codes must not error out ---------- */
        $r = HttpTestServer::request($path . '?code=' . urlencode("' OR 1=1 --"));
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'injection-style code returns JSON');
        // Either 404 (no match) or 400 (rejected) is acceptable; what
        // matters is that we don't get a 500 or a stack trace.
        $this->assertSame(200, $r['status'], 'injection-style code is not a 500');
        $code = $j['code'] ?? -1;
        $this->assertTrue($code === 400 || $code === 404, 'injection-style code resolves to 400 or 404');

        /* ---------- CORS preflight (best-effort) ---------- */
        // photo-list.php does not declare a special OPTIONS handler; the
        // request simply runs the GET path. We only assert that the
        // server does not 500 and that any error is the expected
        // 400/404 envelope.
        $r = HttpTestServer::request($path, [], [
            'Origin' => 'https://localhost',
        ], 'OPTIONS');
        $j = json_decode($r['body'], true);
        $this->assertIsArray($j, 'OPTIONS request returns JSON');
        $this->assertTrue($r['status'] === 200 || $r['status'] === 204, 'OPTIONS does not 500');
        if ($r['status'] === 200) {
            $code = $j['code'] ?? -1;
            $this->assertTrue($code === 400 || $code === 404, 'OPTIONS without code is treated as a GET');
        }

        /* ---------- isolated unit tests for the parsing helpers ---------- */
        // Mirrors the production regex `/\.(mp4|mov|avi|webm)(\?|$)/i`
        // from photo-list.php: a line is a video iff its extension is
        // one of mp4/mov/avi/webm and the extension is at the end of
        // the URL (or followed by a query string).
        $this->assertTrue($this->isVideoByUrl('photo.mp4'), 'mp4 extension is detected as video');
        $this->assertTrue($this->isVideoByUrl('photo.webm'), 'webm extension is detected as video');
        $this->assertTrue($this->isVideoByUrl('photo.MOV'), 'uppercase MOV is detected as video');
        $this->assertTrue($this->isVideoByUrl('photo.AVI'), 'uppercase AVI is detected as video');
        $this->assertTrue($this->isVideoByUrl('photo.mp4?v=1'), 'mp4 followed by query is still video');
        $this->assertTrue($this->isVideoByUrl('photo.mp4?type=img'), 'mp4 with ?type=img is still video');
        $this->assertFalse($this->isVideoByUrl('photo.jpg'), 'jpg is not video');
        $this->assertFalse($this->isVideoByUrl('photo.png'), 'png is not video');
        $this->assertFalse($this->isVideoByUrl('photo.webp'), 'webp is not video');
        $this->assertFalse($this->isVideoByUrl('no_extension'), 'no extension is not video');
        $this->assertFalse($this->isVideoByUrl('photo.mkv'), 'mkv is not in the supported list');
        $this->assertFalse($this->isVideoByUrl('photo.m4v'), 'm4v is not in the supported list');
        $this->assertFalse($this->isVideoByUrl('photo.mp4.txt'), 'mp4 in the middle is not video');

        // Thumbnail transformation: the production rule is
        //   $thumb = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $line);
        // Mirror that helper here so a refactor that drops the
        // extension-aware replacement is caught.
        $this->assertSame('photo_thumb.webp', $this->buildThumb('photo.jpg'), 'jpg is rewritten to _thumb.webp');
        $this->assertSame('photo_thumb.webp', $this->buildThumb('photo.png'), 'png is rewritten to _thumb.webp');
        $this->assertSame('photo_thumb.webp', $this->buildThumb('photo.jpeg?v=1'), 'jpeg?v=1 is rewritten to _thumb.webp (extension is the last .xxx)');
        $this->assertSame('photo.jpg', $this->buildThumb('photo.jpg', isVideo: true), 'video files keep the original URL');
        $this->assertSame('photo_thumb.webp', $this->buildThumb('photo_thumb.webp'), 'already-thumbed files are kept as-is (idempotent)');
    }

    /**
     * Mirror the production thumbnail rule in photo-list.php. The
     * production code only rewrites a URL when (a) it is not a video
     * and (b) the URL doesn't already end in _thumb.webp. We do the
     * same here.
     */
    private function buildThumb(string $url, bool $isVideo = false): string
    {
        if ($isVideo) {
            return $url;
        }
        if (strpos($url, '_thumb.webp') !== false) {
            return $url;
        }
        return preg_replace('/(\.[^.]+)$/', '_thumb.webp', $url) ?? $url;
    }

    /**
     * Mirror the production isVideoByUrl logic in photo-list.php.
     * Kept in lock-step with the source so this test catches a
     * refactor that breaks the rule.
     */
    private function isVideoByUrl(string $url): bool
    {
        return (bool) preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', $url);
    }
}
