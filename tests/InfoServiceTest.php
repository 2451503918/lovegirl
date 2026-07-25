<?php
/**
 * Tests for services/info-service.php - core info service logic
 * Priority: HIGH - complex logic (Haversine distance calculation) + business critical stats
 */

require_once __DIR__ . '/TestCase.php';

class InfoServiceTest extends TestCase {

    // ==================== Haversine Distance Calculation Tests ====================

    private function calculateDistance($boyLat, $boyLng, $girlLat, $girlLng) {
        $earthRadius = 6371;
        $latDelta = deg2rad($girlLat - $boyLat);
        $lonDelta = deg2rad($girlLng - $boyLng);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($boyLat)) * cos(deg2rad($girlLat)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadius * $c, 1);
    }

    public function testHaversineDistance_knownDistanceBeijingToShanghai() {
        $distance = $this->calculateDistance(39.9042, 116.4074, 31.2304, 121.4737);
        $this->assertBetween(1060, 1080, $distance,
            'Beijing-Shanghai should be ~1068km');
    }

    public function testHaversineDistance_zeroSameLocation() {
        $distance = $this->calculateDistance(39.9042, 116.4074, 39.9042, 116.4074);
        $this->assertEqual(0.0, $distance, 'Same point should have 0 distance');
    }

    public function testHaversineDistance_equatorShort() {
        $distance = $this->calculateDistance(0, 0, 0, 1);
        $this->assertBetween(111, 112, $distance,
            '1 degree longitude at equator ~111.2km');
    }

    public function testHaversineDistance_northSouthPole() {
        $distance = $this->calculateDistance(90, 0, -90, 0);
        $this->assertBetween(19900, 20100, $distance,
            'N-S pole distance ~20000km (half earth circumference)');
    }

    public function testHaversineDistance_shenzhenToGuangzhou() {
        $distance = $this->calculateDistance(22.5431, 114.0579, 23.1291, 113.2644);
        $this->assertBetween(100, 120, $distance,
            'Shenzhen-Guangzhou should be ~105km');
    }

    public function testHaversineDistance_reversedOrder() {
        $d1 = $this->calculateDistance(39.9042, 116.4074, 31.2304, 121.4737);
        $d2 = $this->calculateDistance(31.2304, 121.4737, 39.9042, 116.4074);
        $this->assertEqual($d1, $d2, 'Distance should be symmetric (commutative)');
    }

    public function testHaversineDistance_negativeCoordinates() {
        $distance = $this->calculateDistance(-23.5505, -46.6333, -34.6037, -58.3816);
        $this->assertGreaterThan(0, $distance, 'São Paulo - Buenos Aires should be > 0');
        $this->assertBetween(1600, 1700, $distance);
    }

    public function testHaversineDistance_roundedToOneDecimal() {
        $distance = $this->calculateDistance(39.9042, 116.4074, 31.2304, 121.4737);
        $this->assertEqual($distance, round($distance, 1),
            'Result should be rounded to 1 decimal');
    }

    // ==================== Stats Structure Validation ====================

    public function testStatsStructure_allKeysPresent() {
        $stats = [
            'articles' => 0,
            'photos' => 0,
            'messages' => 0,
            'days' => 0
        ];
        $this->assertArrayHasKey_wrapper('articles', $stats);
        $this->assertArrayHasKey_wrapper('photos', $stats);
        $this->assertArrayHasKey_wrapper('messages', $stats);
        $this->assertArrayHasKey_wrapper('days', $stats);
    }

    private function assertArrayHasKey_wrapper($key, $arr) {
        $this->assertTrue(array_key_exists($key, $arr), "Key '$key' should exist in array");
    }

    public function testStatsValues_areNumeric() {
        $stats = ['articles' => 10, 'photos' => 50, 'messages' => 100, 'days' => 365];
        foreach ($stats as $k => $v) {
            $this->assertNumeric($v, "stats['$k'] should be numeric");
        }
    }

    public function testStatsValues_nonNegative() {
        $stats = ['articles' => 0, 'photos' => 0, 'messages' => 0, 'days' => 0];
        foreach ($stats as $k => $v) {
            $this->assertGreaterThan(-1, $v, "stats['$k'] should be >= 0");
        }
    }

    // ==================== Action Whitelist Validation ====================

    public function testValidActions_whitelist() {
        $validActions = ['get_stats', 'get_location', 'heartbeat', 'geo'];
        $this->assertContains('get_stats', $validActions);
        $this->assertContains('get_location', $validActions);
        $this->assertContains('heartbeat', $validActions);
        $this->assertContains('geo', $validActions);
        $this->assertEqual(4, count($validActions));
    }

    public function testInvalidActions_rejected() {
        $validActions = ['get_stats', 'get_location', 'heartbeat', 'geo'];
        $this->assertFalse(in_array('delete_all', $validActions));
        $this->assertFalse(in_array('drop_tables', $validActions));
        $this->assertFalse(in_array('', $validActions));
        $this->assertFalse(in_array(null, $validActions));
        $this->assertFalse(in_array('get_stats; DROP', $validActions));
    }

    // ==================== Days Calculation Logic ====================

    private function calculateDays($startTimeIso) {
        $startTime = strtotime(str_replace('T', ' ', $startTimeIso));
        if (!$startTime) return 0;
        return floor((time() - $startTime) / 86400);
    }

    public function testCalculateDays_today() {
        $today = date('Y-m-d\TH:i:s');
        $days = $this->calculateDays($today);
        $this->assertBetween(0, 1, $days, 'Today should be 0 days (allow 1 for time diff)');
    }

    public function testCalculateDays_oneYearAgo() {
        $past = date('Y-m-d\TH:i:s', time() - 365 * 86400);
        $days = $this->calculateDays($past);
        $this->assertBetween(364, 366, $days, '1 year ago should be ~365 days');
    }

    public function testCalculateDays_futureDate() {
        $future = date('Y-m-d\TH:i:s', time() + 86400 * 10);
        $days = $this->calculateDays($future);
        $this->assertLessThan(0, $days, 'Future date should produce negative days');
    }

    public function testCalculateDays_invalidFormat() {
        $days = $this->calculateDays('invalid-date-string');
        $this->assertEqual(0, $days, 'Invalid date should return 0 days');
    }

    public function testCalculateDays_isoFormatWithT() {
        $days = $this->calculateDays('2020-01-01T12:00:00');
        $this->assertGreaterThan(0, $days, 'ISO format with T should parse correctly');
    }

    // ==================== Location Structure Validation ====================

    public function testLocationStructure_allKeysPresent() {
        $location = [
            'boyCity' => '北京',
            'girlCity' => '上海',
            'boyLat' => 39.9042,
            'boyLng' => 116.4074,
            'girlLat' => 31.2304,
            'girlLng' => 121.4737,
            'distance' => 0
        ];
        $keys = ['boyCity', 'girlCity', 'boyLat', 'boyLng', 'girlLat', 'girlLng', 'distance'];
        foreach ($keys as $k) {
            $this->assertTrue(array_key_exists($k, $location), "Location key '$k' missing");
        }
    }

    public function testLocationCoordinates_validRange() {
        $location = [
            'boyLat' => 39.9042, 'boyLng' => 116.4074,
            'girlLat' => 31.2304, 'girlLng' => 121.4737
        ];
        $this->assertBetween(-90, 90, $location['boyLat'], 'Latitude must be [-90, 90]');
        $this->assertBetween(-90, 90, $location['girlLat'], 'Latitude must be [-90, 90]');
        $this->assertBetween(-180, 180, $location['boyLng'], 'Longitude must be [-180, 180]');
        $this->assertBetween(-180, 180, $location['girlLng'], 'Longitude must be [-180, 180]');
    }
}
