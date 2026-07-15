<?php
/**
 * Tests for services/avatar-proxy.php.
 *
 * Risks covered:
 *   - Unknown `type` falls through to the default avatar (no
 *     information disclosure, no crash).
 *   - type=qq with non-numeric or empty qq falls through to default.
 *   - type=gravatar with empty email falls through to default.
 *   - type=initials generates a deterministic PNG for the same name.
 *   - Default avatar comes back with image/png content type.
 *   - Cache files, when present, are served with the cache source
 *     header (X-Avatar-Source: cache).
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/HttpTestServer.php';

final class AvatarProxyTest extends TestCase
{
    public function name(): string
    {
        return 'AvatarProxyTest';
    }

    private string $cacheDir;
    /** @var string[] */
    private array $createdFiles = [];

    public function setUp(): void
    {
        $this->cacheDir = realpath(__DIR__ . '/../assets/img/avatars') . '/cache';
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    public function tearDown(): void
    {
        foreach ($this->createdFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        $this->createdFiles = [];
    }

    protected function execute(): void
    {
        $path = '/services/avatar-proxy.php';
        $pngMagic = "\x89PNG\r\n\x1a\n";

        /* ---------- unknown / missing type falls back to default ---------- */
        $r = HttpTestServer::request($path);
        $this->assertSame(200, $r['status'], 'missing type returns 200');
        $this->assertContains('image/png', $r['headers']['content-type'] ?? '', 'default avatar is image/png');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'default avatar is a valid PNG');
        $this->assertGreaterThan(0, strlen($r['body']), 'default avatar body is non-empty');

        $r = HttpTestServer::request($path . '?type=does-not-exist');
        $this->assertSame(200, $r['status'], 'unknown type returns 200');
        $this->assertContains('image/png', $r['headers']['content-type'] ?? '', 'unknown type still emits image/png');

        $r = HttpTestServer::request($path . '?type=&qq=12345');
        $this->assertSame(200, $r['status'], 'empty type returns 200');

        /* ---------- type=qq ---------- */
        // Non-numeric qq must fall through to default (no info disclosure).
        $r = HttpTestServer::request($path . '?type=qq&qq=abc');
        $this->assertSame(200, $r['status'], 'non-numeric qq returns 200');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'non-numeric qq produces a PNG');

        // Empty qq must fall through to default.
        $r = HttpTestServer::request($path . '?type=qq');
        $this->assertSame(200, $r['status'], 'empty qq returns 200');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'empty qq produces a PNG');

        // Numeric qq with no cache falls through to default.
        $r = HttpTestServer::request($path . '?type=qq&qq=123456789');
        $this->assertSame(200, $r['status'], 'numeric qq (no cache) returns 200');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'numeric qq (no cache) produces a PNG');

        // Numeric qq with a cache hit serves the cached file with the
        // X-Avatar-Source: cache header.
        $cacheFile = $this->cacheDir . '/qq_999888777.png';
        file_put_contents($cacheFile, $this->makeTinyPng('CACHED-Q'));
        $this->createdFiles[] = $cacheFile;

        $r = HttpTestServer::request($path . '?type=qq&qq=999888777');
        $this->assertSame(200, $r['status'], 'cached qq returns 200');
        $this->assertSame('cache', $r['headers']['x-avatar-source'] ?? null, 'cached avatar sets X-Avatar-Source: cache');
        $this->assertSame(file_get_contents($cacheFile), $r['body'], 'cached avatar body matches file on disk');

        /* ---------- type=gravatar ---------- */
        $r = HttpTestServer::request($path . '?type=gravatar&email=test@example.com');
        $this->assertSame(200, $r['status'], 'gravatar (no cache) returns 200');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'gravatar (no cache) produces a PNG');

        $r = HttpTestServer::request($path . '?type=gravatar');
        $this->assertSame(200, $r['status'], 'empty email returns 200');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'empty email produces a PNG');

        $cacheFile = $this->cacheDir . '/gravatar_test@example.com.png';
        file_put_contents($cacheFile, $this->makeTinyPng('CACHED-G'));
        $this->createdFiles[] = $cacheFile;
        $r = HttpTestServer::request($path . '?type=gravatar&email=test@example.com');
        $this->assertSame(200, $r['status'], 'cached gravatar returns 200');
        $this->assertSame('cache', $r['headers']['x-avatar-source'] ?? null, 'cached gravatar sets X-Avatar-Source: cache');

        /* ---------- type=initials ---------- */
        $r = HttpTestServer::request($path . '?type=initials&name=Alice');
        $this->assertSame(200, $r['status'], 'initials type returns 200');
        $this->assertContains('image/png', $r['headers']['content-type'] ?? '', 'initials avatar is image/png');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'initials avatar is a valid PNG');

        $a = HttpTestServer::request($path . '?type=initials&name=Bob')['body'];
        $b = HttpTestServer::request($path . '?type=initials&name=Bob')['body'];
        $c = HttpTestServer::request($path . '?type=initials&name=Carol')['body'];
        $this->assertSame($a, $b, 'initials avatar is deterministic for the same name');
        $this->assertNotSame($a, $c, 'initials avatar differs across names');

        // Empty name still produces a valid PNG.
        $r = HttpTestServer::request($path . '?type=initials&name=');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'empty initials name produces a PNG');

        // CJK name for initials.
        $r = HttpTestServer::request($path . '?type=initials&name=' . urlencode('小明'));
        $this->assertSame(200, $r['status'], 'CJK initials returns 200');
        $this->assertSame($pngMagic, substr($r['body'], 0, 8), 'CJK initials produces a PNG');

        /* ---------- type=initials MUST NOT collide with default fallback ---------- */
        // type=initials always renders its own PNG even if the cache is empty.
        $r = HttpTestServer::request($path . '?type=initials&name=Hello');
        $this->assertNotSame('default', $r['headers']['x-avatar-source'] ?? 'initials', 'initials path does not emit default source header');
    }

    /**
     * Build a 16x16 white PNG with the four-byte magic + IHDR + IDAT + IEND
     * so that the avatar-proxy's "is it really a PNG?" check passes.
     */
    private function makeTinyPng(string $payload): string
    {
        $img = imagecreatetruecolor(16, 16);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        ob_start();
        imagepng($img);
        $bytes = ob_get_clean();
        imagedestroy($img);
        return $bytes;
    }
}
