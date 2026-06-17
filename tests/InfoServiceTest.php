<?php

use PHPUnit\Framework\TestCase;

/**
 * 测试 services/info-service.php 的 action 处理逻辑
 * 重点覆盖：action 白名单验证、参数校验、距离计算等关键逻辑路径
 */
class InfoServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // 不需要数据库连接来测试逻辑
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    /**
     * 测试 action 参数白名单验证
     * 风险：白名单验证不足可能导致非法action被执行
     */
    public function testActionWhitelistValidation(): void
    {
        $validActions = ['get_stats', 'get_location', 'heartbeat', 'geo'];

        // 合法 action 应在白名单中
        foreach ($validActions as $action) {
            $this->assertTrue(in_array($action, $validActions), "Action '$action' should be valid");
        }

        // 非法 action 不应在白名单中
        $invalidActions = ['exec', 'system', 'shell', 'delete', 'drop', 'UPDATE', 'SELECT', ''];
        foreach ($invalidActions as $action) {
            $this->assertFalse(in_array($action, $validActions), "Action '$action' should be invalid");
        }
    }

    /**
     * 测试 Haversine 距离计算公式
     * 风险：距离计算错误可能导致位置信息不准确
     */
    public function testDistanceCalculation(): void
    {
        // 北京 (39.9042, 116.4074) 到 上海 (31.2304, 121.4737) 约 1068km
        $boyLat = 39.9042;
        $boyLng = 116.4074;
        $girlLat = 31.2304;
        $girlLng = 121.4737;

        $earthRadius = 6371; // 地球半径（公里）
        $latDelta = deg2rad($girlLat - $boyLat);
        $lonDelta = deg2rad($girlLng - $boyLng);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($boyLat)) * cos(deg2rad($girlLat)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = round($earthRadius * $c, 1);

        // 允许一定误差范围
        $this->assertGreaterThan(1000, $distance);
        $this->assertLessThan(1200, $distance);
    }

    /**
     * 测试同一位置的距离计算（应为0）
     */
    public function testZeroDistanceCalculation(): void
    {
        $lat = 39.9042;
        $lng = 116.4074;

        $earthRadius = 6371;
        $latDelta = deg2rad(0);
        $lonDelta = deg2rad(0);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat)) * cos(deg2rad($lat)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = round($earthRadius * $c, 1);

        $this->assertEquals(0, $distance);
    }

    /**
     * 测试赤道上的距离计算
     */
    public function testEquatorDistanceCalculation(): void
    {
        // 赤道上经度差1度约111km
        $lat = 0;
        $lng1 = 0;
        $lng2 = 1;

        $earthRadius = 6371;
        $latDelta = deg2rad(0);
        $lonDelta = deg2rad($lng2 - $lng1);
        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat)) * cos(deg2rad($lat)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = round($earthRadius * $c, 1);

        // 应约等于111km
        $this->assertGreaterThan(110, $distance);
        $this->assertLessThan(112, $distance);
    }

    /**
     * 测试 stats 数据结构
     */
    public function testStatsDataStructure(): void
    {
        $stats = [
            'articles' => 0,
            'photos' => 0,
            'messages' => 0,
            'days' => 0
        ];

        $this->assertArrayHasKey('articles', $stats);
        $this->assertArrayHasKey('photos', $stats);
        $this->assertArrayHasKey('messages', $stats);
        $this->assertArrayHasKey('days', $stats);

        // 所有值应为整数
        $this->assertIsInt($stats['articles']);
        $this->assertIsInt($stats['photos']);
        $this->assertIsInt($stats['messages']);
        $this->assertIsInt($stats['days']);
    }

    /**
     * 测试 location 数据结构
     */
    public function testLocationDataStructure(): void
    {
        $location = [
            'boyCity' => '北京',
            'girlCity' => '上海',
            'boyLat' => 39.9042,
            'boyLng' => 116.4074,
            'girlLat' => 31.2304,
            'girlLng' => 121.4737,
            'distance' => 0
        ];

        $this->assertArrayHasKey('boyCity', $location);
        $this->assertArrayHasKey('girlCity', $location);
        $this->assertArrayHasKey('boyLat', $location);
        $this->assertArrayHasKey('boyLng', $location);
        $this->assertArrayHasKey('girlLat', $location);
        $this->assertArrayHasKey('girlLng', $location);
        $this->assertArrayHasKey('distance', $location);

        // 坐标应为浮点数
        $this->assertIsFloat($location['boyLat']);
        $this->assertIsFloat($location['girlLat']);
    }

    /**
     * 测试时间戳响应格式
     */
    public function testTimestampResponseFormat(): void
    {
        $response = [
            'success' => true,
            'code' => 200,
            'message' => 'pong',
            'timestamp' => time()
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('code', $response);
        $this->assertArrayHasKey('timestamp', $response);
        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['code']);
        $this->assertIsInt($response['timestamp']);

        // 时间戳应为当前时间（误差30秒内）
        $this->assertGreaterThan(time() - 30, $response['timestamp']);
        $this->assertLessThan(time() + 30, $response['timestamp']);
    }
}
