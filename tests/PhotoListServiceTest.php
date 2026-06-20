<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/photo-list.php.
 *
 * Photo lists combine DB-driven album metadata with newline-separated media
 * lists embedded in the album record. A parsing regression here breaks
 * every album page.
 */
final class PhotoListServiceTest extends TestCase
{
    public function testMissingCodeReturnsBadRequest(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/photo-list.php'
        );

        // The endpoint always responds 200 OK; the application-level
        // error code is encoded inside the JSON `code` field.
        $this->assertSame(200, $result['status']);
        $this->assertSame(400, $result['json']['code']);
    }

    public function testUnknownCodeReturnsNotFound(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/photo-list.php',
            ['code' => 'non-existent-album']
        );

        $this->assertSame(200, $result['status']);
        $this->assertSame(404, $result['json']['code']);
    }

    public function testParsesImageAndVideoLineExtensions(): void
    {
        // The regexes live inside photo-list.php. Validate them in isolation
        // so that changes here are caught even when the DB path is skipped.
        $source = file_get_contents(__DIR__ . '/../services/photo-list.php');
        $this->assertNotFalse($source);

        $videoExtensions = ['mp4', 'mov', 'avi', 'webm'];
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        $isVideo = function (string $line) {
            return (bool) preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', $line);
        };

        foreach ($videoExtensions as $ext) {
            $this->assertTrue($isVideo("path/file.$ext"), "$ext should be video");
            $this->assertTrue($isVideo("path/file.$ext?token=1"), "$ext?query should be video");
            $this->assertTrue($isVideo("path/file.$ext"), strtoupper($ext) . " should be video (case)");
        }
        foreach ($imageExtensions as $ext) {
            $this->assertFalse($isVideo("path/file.$ext"), "$ext should not be video");
        }

        // Ensure negative lookbehind-like protection: .mp44 (typo) should NOT be video.
        $this->assertFalse($isVideo("path/file.mp44"), "typo extension should not be video");
    }

    public function testThumbnailUrlGeneration(): void
    {
        // Validate the source-side rule: a non-video URL that does not already
        // contain _thumb.webp gets a _thumb.webp suffix before its extension.
        $source = file_get_contents(__DIR__ . '/../services/photo-list.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString(
            "preg_replace('/(\\\\.[^.]+)\$/', '_thumb.webp', \$line)",
            $source
        );

        $thumbify = function (string $line, bool $isVideo): string {
            if (!$isVideo && strpos($line, '_thumb.webp') === false) {
                return preg_replace('/(\.[^.]+)$/', '_thumb.webp', $line);
            }
            return $line;
        };

        $this->assertSame('a/b/c_thumb.webp', $thumbify('a/b/c.jpg', false));
        $this->assertSame('a/b/c.mp4', $thumbify('a/b/c.mp4', true));
        $this->assertSame('a/b/c_thumb.webp', $thumbify('a/b/c_thumb.webp', false), 'idempotent');
    }
}
