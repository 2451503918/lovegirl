<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/info-service.php.
 *
 * Provides the front page's "couple distance" stat and dashboard counts.
 * The Haversine formula and the action whitelist are the load-bearing
 * pieces; both have failed silently in the past and need guards.
 */
final class InfoServiceTest extends TestCase
{
    public function testRejectsUnknownAction(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/info-service.php',
            ['action' => 'rmrf']
        );

        $this->assertSame(400, $result['status']);
        $this->assertFalse($result['json']['success']);
    }

    public function testDefaultServiceBanner(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/info-service.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertStringContainsString(
            'LG-NewUi',
            $result['json']['message']
        );
    }

    public function testHeartbeatReturnsPong(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/info-service.php',
            ['action' => 'heartbeat']
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertSame('pong', $result['json']['message']);
    }

    public function testGetStatsFallsBackToZerosWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/info-service.php',
            ['action' => 'get_stats']
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $stats = $result['json']['data'];
        $this->assertSame(0, $stats['articles']);
        $this->assertSame(0, $stats['photos']);
        $this->assertSame(0, $stats['messages']);
        $this->assertSame(0, $stats['days']);
    }

    public function testGetLocationReturnsDefaultCitiesWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/info-service.php',
            ['action' => 'get_location']
        );

        $this->assertSame(200, $result['status']);
        $loc = $result['json']['data'];
        $this->assertSame('北京', $loc['boyCity']);
        $this->assertSame('上海', $loc['girlCity']);
        $this->assertEqualsWithDelta(39.9042, $loc['boyLat'], 0.0001);
        $this->assertEqualsWithDelta(116.4074, $loc['boyLng'], 0.0001);
        // Default distance is between Beijing and Shanghai (~1067km).
        $this->assertGreaterThan(1000, $loc['distance']);
        $this->assertLessThan(1200, $loc['distance']);
    }

    public function testHaversineFormulaMatchesKnownValue(): void
    {
        // Replicate the formula in isolation. Test cases from the public
        // Haversine reference:
        //  - New York (40.7128, -74.0060) -> London (51.5074, -0.1278)
        //    ~5570 km
        //  - Same lat/lng returns 0
        //  - Antipodal points return ~half of Earth's circumference (~20015 km)
        $earthRadius = 6371.0;

        $haversine = function (float $lat1, float $lng1, float $lat2, float $lng2) use ($earthRadius): float {
            $latDelta = deg2rad($lat2 - $lat1);
            $lonDelta = deg2rad($lng2 - $lng1);
            $a = sin($latDelta / 2) * sin($latDelta / 2)
                + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
                * sin($lonDelta / 2) * sin($lonDelta / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            return $earthRadius * $c;
        };

        $nyToLondon = $haversine(40.7128, -74.0060, 51.5074, -0.1278);
        $this->assertEqualsWithDelta(5570.0, $nyToLondon, 30.0, 'NYC<->London ~5570km');

        $same = $haversine(39.9, 116.4, 39.9, 116.4);
        $this->assertEqualsWithDelta(0.0, $same, 0.0001, 'same point is 0');

        $antipode = $haversine(0.0, 0.0, 0.0, 180.0);
        $this->assertEqualsWithDelta(20015.0, $antipode, 5.0, 'antipodes ~half Earth circumference');
    }
}
