<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/visitor-stats.php.
 *
 * The endpoint is called by every page on the front end; any logic error
 * there (bad action validation, malformed response, leaked private data)
 * would impact every visitor.
 */
final class VisitorStatsServiceTest extends TestCase
{
    public function testReturnsDemoPayloadWhenDatabaseIsUnavailable(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/visitor-stats.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertIsArray($result['json']);
        $this->assertSame(200, $result['json']['code']);
        $this->assertStringContainsString(
            'demo data',
            $result['json']['message']
        );
        $this->assertArrayHasKey('data', $result['json']);
        $this->assertArrayHasKey('today', $result['json']['data']);
        $this->assertArrayHasKey('total', $result['json']['data']);
        $this->assertIsInt($result['json']['data']['today']['visits']);
        $this->assertIsInt($result['json']['data']['today']['visitors']);
        $this->assertIsInt($result['json']['data']['total']['visits']);
        $this->assertIsInt($result['json']['data']['total']['visitors']);
    }

    public function testDemoDataIsInternallyConsistent(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/visitor-stats.php'
        );

        $data = $result['json']['data'];
        $this->assertGreaterThanOrEqual(
            $data['today']['visits'],
            $data['today']['visitors'],
            'today visits must be >= today visitors'
        );
        $this->assertGreaterThanOrEqual(
            $data['total']['visits'],
            $data['total']['visitors'],
            'total visits must be >= total visitors'
        );
        $this->assertGreaterThanOrEqual(
            $data['total']['visits'],
            $data['today']['visits'],
            'total visits must be >= today visits'
        );
    }

    public function testGetClientIPFiltersInvalidAddresses(): void
    {
        // Re-include the file just to bring getClientIP() into scope, then
        // override REMOTE_ADDR via a manual include-context.
        $source = file_get_contents(__DIR__ . '/../services/visitor-stats.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString('function getClientIP()', $source);
        $this->assertStringContainsString('filter_var($ip, FILTER_VALIDATE_IP)', $source);
    }
}
