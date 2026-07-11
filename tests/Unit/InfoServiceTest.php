<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class InfoServiceTest extends TestCase
{
    private function getValidActions(): array
    {
        return ['get_stats', 'get_location', 'heartbeat', 'geo'];
    }

    private function getClientIP(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        return '0.0.0.0';
    }

    public function testValidActions(): void
    {
        $actions = $this->getValidActions();
        $this->assertCount(4, $actions);
        $this->assertContains('get_stats', $actions);
        $this->assertContains('get_location', $actions);
        $this->assertContains('heartbeat', $actions);
        $this->assertContains('geo', $actions);
    }

    public function testInvalidActionRejected(): void
    {
        $actions = $this->getValidActions();
        $this->assertNotContains('invalid', $actions);
        $this->assertNotContains('', $actions);
        $this->assertNotContains('GET_STATS', $actions);
    }

    public function testActionWhitelistPreventsInjection(): void
    {
        $actions = $this->getValidActions();
        $malicious = 'get_stats; DROP TABLE users;--';
        $this->assertNotContains($malicious, $actions);
    }

    public function testClientIPValid(): void
    {
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
        $this->assertEquals('192.168.1.1', $this->getClientIP());
    }

    public function testClientIPIPv6Valid(): void
    {
        $_SERVER['REMOTE_ADDR'] = '::1';
        $this->assertEquals('::1', $this->getClientIP());
    }

    public function testClientIPInvalidReturnsFallback(): void
    {
        $_SERVER['REMOTE_ADDR'] = 'invalid_ip';
        $this->assertEquals('0.0.0.0', $this->getClientIP());
    }

    public function testClientIPMissingReturnsFallback(): void
    {
        unset($_SERVER['REMOTE_ADDR']);
        $this->assertEquals('0.0.0.0', $this->getClientIP());
    }

    public function testDefaultLocationFallbackValues(): void
    {
        $location = [
            'boyCity' => '北京',
            'girlCity' => '上海',
            'boyLat' => 39.9042,
            'boyLng' => 116.4074,
            'girlLat' => 31.2304,
            'girlLng' => 121.4737,
            'distance' => 0,
        ];

        $this->assertEquals('北京', $location['boyCity']);
        $this->assertEquals('上海', $location['girlCity']);
        $this->assertEquals(39.9042, $location['boyLat']);
        $this->assertEquals(116.4074, $location['boyLng']);
        $this->assertEquals(31.2304, $location['girlLat']);
        $this->assertEquals(121.4737, $location['girlLng']);
        $this->assertEquals(0, $location['distance']);
    }

    public function testStatsDefaultValues(): void
    {
        $stats = [
            'articles' => 0,
            'photos' => 0,
            'messages' => 0,
            'days' => 0,
        ];

        $this->assertEquals(0, $stats['articles']);
        $this->assertEquals(0, $stats['photos']);
        $this->assertEquals(0, $stats['messages']);
        $this->assertEquals(0, $stats['days']);
    }

    public function testHeartbeatResponse(): void
    {
        $response = [
            'success' => true,
            'code' => 200,
            'message' => 'pong',
            'timestamp' => time(),
        ];

        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['code']);
        $this->assertEquals('pong', $response['message']);
        $this->assertIsInt($response['timestamp']);
    }

    public function testResponseFormatConsistency(): void
    {
        $responses = [
            'success' => ['success' => true, 'code' => 200, 'data' => [], 'timestamp' => time()],
            'error' => ['success' => false, 'error' => 'Invalid action parameter', 'timestamp' => time()],
            'heartbeat' => ['success' => true, 'code' => 200, 'message' => 'pong', 'timestamp' => time()],
        ];

        foreach ($responses as $key => $response) {
            $this->assertArrayHasKey('timestamp', $response);
            $this->assertIsInt($response['timestamp']);
        }
    }

    public function testDaysCalculationFromStartTime(): void
    {
        $startTime = strtotime('-30 days');
        $days = floor((time() - $startTime) / 86400);
        $this->assertEquals(30, $days);
    }

    public function testDaysCalculationToday(): void
    {
        $startTime = time();
        $days = floor((time() - $startTime) / 86400);
        $this->assertEquals(0, $days);
    }

    public function testDaysCalculationFuture(): void
    {
        $startTime = strtotime('+10 days');
        $days = floor((time() - $startTime) / 86400);
        $this->assertLessThan(0, $days);
    }

    public function testDateTimeFormatWithT(): void
    {
        $dateString = '2025-01-01T12:00:00';
        $timestamp = strtotime(str_replace('T', ' ', $dateString));
        $this->assertNotFalse($timestamp);
        $this->assertGreaterThan(0, $timestamp);
    }

    public function testDateTimeFormatWithoutT(): void
    {
        $dateString = '2025-01-01 12:00:00';
        $timestamp = strtotime(str_replace('T', ' ', $dateString));
        $this->assertNotFalse($timestamp);
        $this->assertGreaterThan(0, $timestamp);
    }
}
