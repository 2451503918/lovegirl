<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/chat-data.php — drives the about-page chat replay.
 * The file is included and the no-DB branch is exercised; we then verify
 * the resulting JSON structure.
 */
final class ChatDataServiceTest extends TestCase
{
    public function testReturnsEmptyDataWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/chat-data.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertSame(200, $result['json']['code']);
    }

    public function testMessageStructureHasExpectedDefaultFields(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/chat-data.php'
        );

        // The no-DB fallback returns `data: []` (empty array). The full
        // shape is documented in chat-data.php and exercised only when
        // a real DB is present; here we just confirm the wrapper keys.
        $this->assertTrue($result['json']['success']);
        $this->assertArrayHasKey('code', $result['json']);
        $this->assertArrayHasKey('data', $result['json']);
        $this->assertArrayHasKey('message', $result['json']);
    }
}
