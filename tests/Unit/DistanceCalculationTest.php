<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DistanceCalculationTest extends TestCase
{
    private function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lng2 - $lng1);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadius * $c, 1);
    }

    public function testBeijingToShanghaiDistance(): void
    {
        $distance = $this->calculateDistance(39.9042, 116.4074, 31.2304, 121.4737);
        $this->assertGreaterThan(1000, $distance);
        $this->assertLessThan(1200, $distance);
        $this->assertEquals(1067.3, $distance, '', 5);
    }

    public function testSameLocationDistanceIsZero(): void
    {
        $distance = $this->calculateDistance(39.9042, 116.4074, 39.9042, 116.4074);
        $this->assertEquals(0, $distance);
    }

    public function testVeryCloseLocations(): void
    {
        $distance = $this->calculateDistance(39.9042, 116.4074, 39.9052, 116.4085);
        $this->assertGreaterThan(0, $distance);
        $this->assertLessThan(1, $distance);
    }

    public function testNorthSouthDistance(): void
    {
        $distance = $this->calculateDistance(0, 0, 10, 0);
        $this->assertEquals(1111.9, $distance, '', 5);
    }

    public function testEastWestAtEquator(): void
    {
        $distance = $this->calculateDistance(0, 0, 0, 10);
        $this->assertEquals(1111.9, $distance, '', 5);
    }

    public function testEastWestAtHighLatitude(): void
    {
        $equatorDist = $this->calculateDistance(0, 0, 0, 10);
        $highLatDist = $this->calculateDistance(60, 0, 60, 10);
        $this->assertLessThan($equatorDist, $highLatDist);
        $this->assertEquals(555.4, $highLatDist, '', 5);
    }

    public function testNegativeCoordinates(): void
    {
        $distance = $this->calculateDistance(-33.8688, 151.2093, -37.8136, 144.9631);
        $this->assertGreaterThan(700, $distance);
        $this->assertLessThan(1000, $distance);
    }

    public function testHemisphereCrossing(): void
    {
        $distance = $this->calculateDistance(40.7128, -74.0060, -33.8688, 151.2093);
        $this->assertGreaterThan(15000, $distance);
        $this->assertLessThan(16500, $distance);
    }

    public function testDistanceSymmetry(): void
    {
        $d1 = $this->calculateDistance(39.9042, 116.4074, 31.2304, 121.4737);
        $d2 = $this->calculateDistance(31.2304, 121.4737, 39.9042, 116.4074);
        $this->assertEquals($d1, $d2);
    }

    public function testDistanceRoundingToOneDecimal(): void
    {
        $distance = $this->calculateDistance(39.9042, 116.4074, 31.2304, 121.4737);
        $parts = explode('.', (string)$distance);
        $this->assertLessThanOrEqual(1, strlen($parts[1] ?? ''));
    }

    public function testDefaultFallbackCoordinates(): void
    {
        $distance = $this->calculateDistance(39.9042, 116.4074, 31.2304, 121.4737);
        $this->assertGreaterThan(1000, $distance);
        $this->assertIsFloat($distance);
    }

    public function testFloatCoordinatePrecision(): void
    {
        $distance = $this->calculateDistance(39.9042, 116.4074, 39.904201, 116.407401);
        $this->assertGreaterThanOrEqual(0, $distance);
        $this->assertLessThan(1, $distance);
    }
}
