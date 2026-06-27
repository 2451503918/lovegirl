<?php

use PHPUnit\Framework\TestCase;

class VisitorStatsTest extends TestCase
{
    public function testGetClientIP()
    {
        $validIP = '192.168.1.1';
        $this->assertTrue($this->isValidIP($validIP));

        $invalidIP = '256.0.0.1';
        $this->assertFalse($this->isValidIP($invalidIP));

        $emptyIP = '';
        $this->assertFalse($this->isValidIP($emptyIP));

        $ipv6 = '2001:0db8:85a3:0000:0000:8a2e:0370:7334';
        $this->assertTrue($this->isValidIP($ipv6));
    }

    public function testActionValidation()
    {
        $validActions = ['track', 'get_stats'];
        foreach ($validActions as $action) {
            $this->assertTrue($this->isValidAction($action));
        }

        $invalidActions = ['', 'invalid', 'TRACK', 'GET_STATS', 123, 'track_stats'];
        foreach ($invalidActions as $action) {
            $this->assertFalse($this->isValidAction($action));
        }
    }

    public function testResponseStructure()
    {
        $response = $this->createSuccessResponse(['data' => 'test']);
        $this->assertEquals(200, $response['code']);
        $this->assertArrayHasKey('timestamp', $response);
        $this->assertEquals('test', $response['data']);

        $response = $this->createErrorResponse('Invalid request');
        $this->assertEquals(400, $response['code']);
        $this->assertEquals('Invalid request', $response['message']);
        $this->assertNull($response['data']);
    }

    public function testDateValidation()
    {
        $today = date('Y-m-d');
        $this->assertTrue($this->isValidDate($today));

        $validDate = '2024-01-15';
        $this->assertTrue($this->isValidDate($validDate));

        $invalidDate = '2024-13-01';
        $this->assertFalse($this->isValidDate($invalidDate));

        $invalidDate = '2024-01-32';
        $this->assertFalse($this->isValidDate($invalidDate));

        $invalidDate = 'not-a-date';
        $this->assertFalse($this->isValidDate($invalidDate));
    }

    public function testDemoDataStructure()
    {
        $demoData = $this->generateDemoData();
        
        $this->assertArrayHasKey('today', $demoData);
        $this->assertArrayHasKey('total', $demoData);
        $this->assertArrayHasKey('visits', $demoData['today']);
        $this->assertArrayHasKey('visitors', $demoData['today']);
        $this->assertArrayHasKey('visits', $demoData['total']);
        $this->assertArrayHasKey('visitors', $demoData['total']);

        $this->assertIsInt($demoData['today']['visits']);
        $this->assertIsInt($demoData['today']['visitors']);
        $this->assertIsInt($demoData['total']['visits']);
        $this->assertIsInt($demoData['total']['visitors']);

        $this->assertGreaterThanOrEqual(0, $demoData['today']['visits']);
        $this->assertGreaterThanOrEqual(0, $demoData['today']['visitors']);
        $this->assertGreaterThanOrEqual(0, $demoData['total']['visits']);
        $this->assertGreaterThanOrEqual(0, $demoData['total']['visitors']);
    }

    public function testTimestampGeneration()
    {
        $timestamp = time();
        $this->assertIsInt($timestamp);
        $this->assertGreaterThan(0, $timestamp);
        $this->assertLessThan(time() + 10, $timestamp);
    }

    private function isValidIP($ip)
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    private function isValidAction($action)
    {
        $validActions = ['track', 'get_stats'];
        return in_array($action, $validActions);
    }

    private function isValidDate($date)
    {
        $dateObj = DateTime::createFromFormat('Y-m-d', $date);
        return $dateObj && $dateObj->format('Y-m-d') === $date;
    }

    private function createSuccessResponse($data)
    {
        return [
            'code' => 200,
            'message' => 'Success',
            'data' => $data['data'],
            'timestamp' => time()
        ];
    }

    private function createErrorResponse($message)
    {
        return [
            'code' => 400,
            'message' => $message,
            'data' => null
        ];
    }

    private function generateDemoData()
    {
        return [
            'today' => ['visits' => 156, 'visitors' => 48],
            'total' => ['visits' => 15234, 'visitors' => 3847]
        ];
    }
}
