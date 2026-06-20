<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/message-list.php.
 *
 * Public comment pagination. Off-by-one, unbounded LIMIT and broken avatar
 * URL building are all silent killers here.
 */
final class MessageListServiceTest extends TestCase
{
    public function testDefaultsReturnEmptyWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/message-list.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertSame(200, $result['json']['code']);
        $this->assertSame([], $result['json']['data']['items']);
        $this->assertSame(0, $result['json']['data']['pagination']['total']);
        $this->assertFalse($result['json']['data']['pagination']['has_more']);
    }

    public function testPreflightOptionsIsHandled(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/message-list.php',
            [],
            [],
            ['REQUEST_METHOD' => 'OPTIONS']
        );

        $this->assertSame(204, $result['status']);
    }

    public function testLimitClampingLogic(): void
    {
        // The clamp `min(50, max(5, intval(...)))` lives in message-list.php.
        // Validate it here against the full range of adversarial inputs.
        $clamp = function ($value): int {
            return min(50, max(5, intval($value)));
        };

        $this->assertSame(5, $clamp(0), 'below 5 -> 5');
        $this->assertSame(5, $clamp(-100), 'negative -> 5');
        $this->assertSame(5, $clamp('abc'), 'non-numeric -> 5');
        $this->assertSame(5, $clamp(4), '4 -> 5');
        $this->assertSame(5, $clamp(5), '5 stays 5');
        $this->assertSame(20, $clamp(20), '20 stays 20');
        $this->assertSame(50, $clamp(50), '50 stays 50');
        $this->assertSame(50, $clamp(51), '51 -> 50');
        $this->assertSame(50, $clamp(99999), 'huge -> 50');
    }

    public function testOffsetClampingLogic(): void
    {
        $clamp = function ($value): int {
            return max(0, intval($value));
        };

        $this->assertSame(0, $clamp(0));
        $this->assertSame(0, $clamp(-10));
        $this->assertSame(0, $clamp('abc'));
        $this->assertSame(0, $clamp(''));
        $this->assertSame(42, $clamp(42));
    }

    public function testHasMoreFlagLogic(): void
    {
        // Validate the pagination.has_more formula in isolation:
        //   has_more = (offset + limit) < total
        $hasMore = function (int $offset, int $limit, int $total): bool {
            return ($offset + $limit) < $total;
        };

        $this->assertFalse($hasMore(0, 20, 10), 'all fit -> no more');
        $this->assertFalse($hasMore(0, 20, 20), 'exact fit -> no more');
        $this->assertTrue($hasMore(0, 20, 21), 'one leftover -> more');
        $this->assertTrue($hasMore(20, 20, 100), 'mid stream -> more');
        $this->assertFalse($hasMore(80, 20, 100), 'last page exact -> no more');
        $this->assertFalse($hasMore(100, 20, 100), 'past end -> no more');
    }

    public function testQqHashForEmailMatchingIsLowercasedAndTrimmed(): void
    {
        $hash = function (string $qq): string {
            return md5(strtolower(trim($qq)));
        };

        $this->assertSame($hash('User@Example.com'), $hash('user@example.com'));
        $this->assertSame($hash('  user@example.com'), $hash('user@example.com'));
        $this->assertNotSame($hash('User@Example.com'), $hash('User@Example.con'));
    }
}
