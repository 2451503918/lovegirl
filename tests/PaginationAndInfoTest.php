<?php
/**
 * Tests for message list pagination and info service logic
 * Tests pagination bounds, response structure, and distance calculation
 */

require_once __DIR__ . '/TestRunner.php';

class PaginationAndInfoTest
{
    // ===== Pagination logic =====

    public function testLimitDefault(): void
    {
        $limit = min(50, max(5, intval($_GET['limit'] ?? 20)));
        assertEquals(20, $limit);
    }

    public function testLimitWithinRange(): void
    {
        $_GET['limit'] = '30';
        $limit = min(50, max(5, intval($_GET['limit'])));
        assertEquals(30, $limit);
        unset($_GET['limit']);
    }

    public function testLimitClampedToMax(): void
    {
        $_GET['limit'] = '100';
        $limit = min(50, max(5, intval($_GET['limit'])));
        assertEquals(50, $limit);
        unset($_GET['limit']);
    }

    public function testLimitClampedToMin(): void
    {
        $_GET['limit'] = '1';
        $limit = min(50, max(5, intval($_GET['limit'])));
        assertEquals(5, $limit);
        unset($_GET['limit']);
    }

    public function testLimitNonNumeric(): void
    {
        $_GET['limit'] = 'abc';
        $limit = min(50, max(5, intval($_GET['limit'])));
        assertEquals(5, $limit, '非数字limit被intval转为0后被max(5,...)提升为5');
        unset($_GET['limit']);
    }

    public function testLimitNegative(): void
    {
        $_GET['limit'] = '-10';
        $limit = min(50, max(5, intval($_GET['limit'])));
        assertEquals(5, $limit);
        unset($_GET['limit']);
    }

    public function testOffsetDefaultZero(): void
    {
        $offset = max(0, intval($_GET['offset'] ?? 0));
        assertEquals(0, $offset);
    }

    public function testOffsetPositive(): void
    {
        $_GET['offset'] = '50';
        $offset = max(0, intval($_GET['offset']));
        assertEquals(50, $offset);
        unset($_GET['offset']);
    }

    public function testOffsetNegativeClamped(): void
    {
        $_GET['offset'] = '-10';
        $offset = max(0, intval($_GET['offset']));
        assertEquals(0, $offset);
        unset($_GET['offset']);
    }

    public function testOffsetNonNumeric(): void
    {
        $_GET['offset'] = 'abc';
        $offset = max(0, intval($_GET['offset']));
        assertEquals(0, $offset);
        unset($_GET['offset']);
    }

    // ===== Pagination has_more calculation =====

    public function testHasMoreTrue(): void
    {
        $total = 100;
        $offset = 0;
        $limit = 20;
        $hasMore = ($offset + $limit) < $total;
        assertTrue($hasMore);
    }

    public function testHasMoreFalseAtEnd(): void
    {
        $total = 100;
        $offset = 80;
        $limit = 20;
        $hasMore = ($offset + $limit) < $total;
        assertFalse($hasMore);
    }

    public function testHasMoreFalseExact(): void
    {
        $total = 100;
        $offset = 100;
        $limit = 20;
        $hasMore = ($offset + $limit) < $total;
        assertFalse($hasMore);
    }

    public function testHasMoreEmptyDataset(): void
    {
        $total = 0;
        $offset = 0;
        $limit = 20;
        $hasMore = ($offset + $limit) < $total;
        assertFalse($hasMore);
    }

    // ===== Response structure =====

    public function testResponseStructure(): void
    {
        $response = ['code' => 200, 'msg' => '查询成功', 'data' => ['items' => [], 'pagination' => ['total' => 0, 'has_more' => false]]];
        assertTrue(isset($response['code']));
        assertTrue(isset($response['msg']));
        assertTrue(isset($response['data']));
        assertTrue(isset($response['data']['items']));
        assertTrue(isset($response['data']['pagination']));
        assertTrue(isset($response['data']['pagination']['total']));
        assertTrue(isset($response['data']['pagination']['has_more']));
    }

    // ===== Distance calculation (Haversine formula) =====

    public function testDistanceSameLocation(): void
    {
        $earthRadius = 6371;
        $lat1 = 39.9042;
        $lon1 = 116.4074;
        $lat2 = 39.9042;
        $lon2 = 116.4074;

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = round($earthRadius * $c, 1);

        assertTrue($distance < 0.1, '相同位置距离应接近0（浮点精度允许微小误差）');
    }

    public function testDistanceBeijingShanghai(): void
    {
        $earthRadius = 6371;
        $lat1 = 39.9042;
        $lon1 = 116.4074;
        $lat2 = 31.2304;
        $lon2 = 121.4737;

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = round($earthRadius * $c, 1);

        assertGreaterThan(1000, $distance, '北京到上海距离应大于1000公里');
        assertLessThan(1500, $distance, '北京到上海距离应小于1500公里');
    }

    public function testDistancePositiveValue(): void
    {
        $earthRadius = 6371;
        $lat1 = 40.0;
        $lon1 = 116.0;
        $lat2 = 41.0;
        $lon2 = 117.0;

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = round($earthRadius * $c, 1);

        assertTrue($distance >= 0, '距离应为非负数');
    }

    public function testDistanceSymmetry(): void
    {
        $earthRadius = 6371;

        $calcDist = function($lat1, $lon1, $lat2, $lon2) use ($earthRadius) {
            $latDelta = deg2rad($lat2 - $lat1);
            $lonDelta = deg2rad($lon2 - $lon1);
            $a = sin($latDelta / 2) * sin($latDelta / 2) +
                 cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
                 sin($lonDelta / 2) * sin($lonDelta / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            return round($earthRadius * $c, 1);
        };

        $d1 = $calcDist(39.9, 116.4, 31.2, 121.5);
        $d2 = $calcDist(31.2, 121.5, 39.9, 116.4);
        assertEquals($d1, $d2, '距离计算应对称');
    }

    // ===== Stats aggregation =====

    public function testStatsDefaultValues(): void
    {
        $stats = [
            'articles' => 0,
            'photos' => 0,
            'messages' => 0,
            'days' => 0
        ];
        assertEquals(0, $stats['articles']);
        assertEquals(0, $stats['photos']);
        assertEquals(0, $stats['messages']);
        assertEquals(0, $stats['days']);
    }

    public function testStatsKeysPresent(): void
    {
        $stats = [
            'articles' => 0,
            'photos' => 0,
            'messages' => 0,
            'days' => 0
        ];
        assertCount(4, $stats);
    }

    // ===== Action validation for info service =====

    public function testInfoServiceValidActions(): void
    {
        $validActions = ['get_stats', 'get_location', 'heartbeat', 'geo'];
        assertTrue(in_array('get_stats', $validActions, true));
        assertTrue(in_array('get_location', $validActions, true));
        assertTrue(in_array('heartbeat', $validActions, true));
    }

    public function testInfoServiceInvalidAction(): void
    {
        $validActions = ['get_stats', 'get_location', 'heartbeat', 'geo'];
        assertFalse(in_array('delete_all', $validActions, true));
    }

    // ===== Timeline type mapping =====

    public function testTimelineTypeMap(): void
    {
        $typeMap = [
            0 => 'text',
            1 => 'image',
            2 => 'video',
            3 => 'audio',
        ];
        assertEquals('text', $typeMap[0]);
        assertEquals('image', $typeMap[1]);
        assertEquals('video', $typeMap[2]);
        assertEquals('audio', $typeMap[3]);
    }

    public function testTimelineTypeUnknownFallback(): void
    {
        $typeMap = [
            0 => 'text',
            1 => 'image',
            2 => 'video',
            3 => 'audio',
        ];
        $typeInt = 99;
        $typeStr = $typeMap[$typeInt] ?? 'text';
        assertEquals('text', $typeStr, '未知类型应回退为text');
    }

    // ===== Date parsing for timeline =====

    public function testDateParsingValidDate(): void
    {
        $dateStr = '2026-04-15 14:30:00';
        $ts = strtotime($dateStr);
        assertTrue($ts !== false);
        assertEquals('2026', date('Y', $ts));
        assertEquals('04', date('m', $ts));
        assertEquals('15', date('d', $ts));
        assertEquals('14:30', date('H:i', $ts));
    }

    public function testDateParsingInvalidDate(): void
    {
        $dateStr = 'invalid-date';
        $ts = strtotime($dateStr);
        assertFalse($ts);
    }

    public function testDateParsingEmptyDate(): void
    {
        $dateStr = '';
        $ts = $dateStr ? strtotime($dateStr) : false;
        assertFalse($ts);
    }

    // ===== QQ hash for avatar =====

    public function testQQHashMd5(): void
    {
        $qqRaw = '123456';
        $qqHash = md5(strtolower(trim($qqRaw)));
        assertEquals(32, strlen($qqHash));
        assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $qqHash);
    }

    public function testQQHashEmpty(): void
    {
        $qqRaw = '';
        $qqHash = !empty($qqRaw) ? md5(strtolower(trim($qqRaw))) : '';
        assertEmpty($qqHash);
    }

    public function testQQHashWhitespaceTrimmed(): void
    {
        $qq1 = '  123456  ';
        $qq2 = '123456';
        $hash1 = md5(strtolower(trim($qq1)));
        $hash2 = md5(strtolower(trim($qq2)));
        assertEquals($hash1, $hash2);
    }
}
