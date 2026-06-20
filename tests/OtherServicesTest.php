<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/random_album.php, services/random_article.php,
 * services/music-player-data.php, and services/map-api.php.
 */
final class OtherServicesTest extends TestCase
{
    public function testRandomAlbumReturnsPlaceholderWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/random_album.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertFalse($result['json']['success']);
        $this->assertSame('', $result['json']['img_code']);
    }

    public function testRandomAlbumHandlesPreflight(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/random_album.php',
            [],
            [],
            ['REQUEST_METHOD' => 'OPTIONS']
        );

        $this->assertSame(204, $result['status']);
    }

    public function testRandomArticleReturnsPlaceholderWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/random_article.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertFalse($result['json']['success']);
        $this->assertSame(0, $result['json']['id']);
    }

    public function testMusicPlayerDataReturnsArrayShapeEvenWithoutDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/music-player-data.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertIsArray($result['json'], 'MetingJS expects a top-level array, not {code,data}');
        $this->assertNotEmpty($result['json']);

        foreach ($result['json'] as $track) {
            $this->assertArrayHasKey('name', $track);
            $this->assertArrayHasKey('artist', $track);
            $this->assertArrayHasKey('url', $track);
            $this->assertArrayHasKey('cover', $track);
            $this->assertArrayHasKey('lrc', $track);
            $this->assertArrayHasKey('type', $track);
            $this->assertSame('auto', $track['type']);
        }
    }

    public function testMapApiRejectsUnknownModule(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/map-api.php',
            ['module' => 'spaceships']
        );

        $this->assertSame(400, $result['status']);
        $this->assertFalse($result['json']['success']);
    }

    public function testMapApiReturnsFootprintsForValidModule(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/map-api.php',
            ['module' => 'all']
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertArrayHasKey('footprints', $result['json']['data']);
        $this->assertArrayHasKey('center', $result['json']['data']);
        $this->assertArrayHasKey('zoom', $result['json']['data']);
        $this->assertNotEmpty($result['json']['data']['footprints']);
    }
}
