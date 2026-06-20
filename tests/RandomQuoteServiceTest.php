<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/random_quote.php — the daily one-liner widget.
 */
final class RandomQuoteServiceTest extends TestCase
{
    public function testRandomQuoteReturnsExpectedShape(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/random_quote.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertSame(200, $result['json']['code']);
        $this->assertArrayHasKey('text', $result['json']['data']);
        $this->assertArrayHasKey('author', $result['json']['data']);
        $this->assertArrayHasKey('type', $result['json']['data']);
        $this->assertNotEmpty($result['json']['data']['text']);
        $this->assertNotEmpty($result['json']['data']['author']);
    }

    public function testRandomQuoteVariesAcrossCalls(): void
    {
        $seen = [];
        for ($i = 0; $i < 20; $i++) {
            $r = ServiceRunner::run(__DIR__ . '/../services/random_quote.php');
            $seen[$r['json']['data']['text']] = true;
        }
        $this->assertGreaterThan(1, count($seen), 'random selection should produce >1 distinct quote across 20 calls');
    }
}
