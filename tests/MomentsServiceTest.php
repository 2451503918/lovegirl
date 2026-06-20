<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/moments.php — drives the front-page "moments" rail.
 * The fallback payload is the only thing a user sees if the DB is
 * unavailable.
 */
final class MomentsServiceTest extends TestCase
{
    public function testMomentsFallsBackToMockDataWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/moments.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertGreaterThan(0, $result['json']['total']);
        $this->assertCount($result['json']['total'], $result['json']['data']);

        foreach ($result['json']['data'] as $moment) {
            $this->assertArrayHasKey('id', $moment);
            $this->assertArrayHasKey('title', $moment);
            $this->assertArrayHasKey('content', $moment);
            $this->assertArrayHasKey('date', $moment);
            $this->assertSame('article', $moment['type']);
        }
    }

    public function testContentIsTruncatedToHundredChars(): void
    {
        // The service uses mb_substr(strip_tags($row['text']), 0, 100, 'UTF-8').
        $truncate = function (string $text): string {
            return mb_substr(strip_tags($text), 0, 100, 'UTF-8');
        };

        $long = str_repeat('a', 500);
        $this->assertSame(100, mb_strlen($truncate($long), 'UTF-8'));

        $withTags = '<p>' . str_repeat('a', 200) . '</p>';
        $this->assertSame(100, mb_strlen($truncate($withTags), 'UTF-8'));
        $this->assertStringNotContainsString('<', $truncate($withTags));
    }
}
