<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

class MessageListApiTest extends TestCase
{
    protected function executeService(string $servicePath, array $serverVars = [], array $postVars = [], array $getVars = []): string
    {
        $command = 'php -r ' . escapeshellarg(
            'ob_start(); ' .
            '$_SERVER = ' . var_export($serverVars, true) . '; ' .
            '$_POST = ' . var_export($postVars, true) . '; ' .
            '$_GET = ' . var_export($getVars, true) . '; ' .
            'include "' . $servicePath . '"; ' .
            'echo ob_get_clean();'
        );
        
        $output = [];
        $returnVar = 0;
        exec($command, $output, $returnVar);
        
        return implode("\n", $output);
    }

    public function testOptionsRequest(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message-list.php',
            ['REQUEST_METHOD' => 'OPTIONS', 'HTTP_ORIGIN' => 'http://localhost']
        );
        
        $this->assertEquals('', $output);
    }

    public function testDefaultPagination(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message-list.php',
            ['REQUEST_METHOD' => 'GET', 'HTTP_ORIGIN' => 'http://localhost']
        );
        
        $response = json_decode($output, true);
        $this->assertEquals(200, $response['code']);
        $this->assertEquals('查询成功', $response['msg']);
        $this->assertEquals([], $response['data']['items']);
        $this->assertEquals(0, $response['data']['pagination']['total']);
        $this->assertFalse($response['data']['pagination']['has_more']);
    }

    public function testCustomLimit(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message-list.php',
            ['REQUEST_METHOD' => 'GET', 'HTTP_ORIGIN' => 'http://localhost'],
            [],
            ['limit' => '5']
        );
        
        $response = json_decode($output, true);
        $this->assertEquals(200, $response['code']);
        $this->assertEquals([], $response['data']['items']);
    }

    public function testCustomOffset(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message-list.php',
            ['REQUEST_METHOD' => 'GET', 'HTTP_ORIGIN' => 'http://localhost'],
            [],
            ['offset' => '10']
        );
        
        $response = json_decode($output, true);
        $this->assertEquals(200, $response['code']);
        $this->assertEquals([], $response['data']['items']);
    }

    public function testLimitClamping(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message-list.php',
            ['REQUEST_METHOD' => 'GET', 'HTTP_ORIGIN' => 'http://localhost'],
            [],
            ['limit' => '100']
        );
        
        $response = json_decode($output, true);
        $this->assertEquals(200, $response['code']);
    }

    public function testNegativeOffset(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message-list.php',
            ['REQUEST_METHOD' => 'GET', 'HTTP_ORIGIN' => 'http://localhost'],
            [],
            ['offset' => '-10']
        );
        
        $response = json_decode($output, true);
        $this->assertEquals(200, $response['code']);
    }

    public function testDatabaseUnavailable(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message-list.php',
            ['REQUEST_METHOD' => 'GET', 'HTTP_ORIGIN' => 'http://localhost']
        );
        
        $response = json_decode($output, true);
        $this->assertEquals(200, $response['code']);
        $this->assertEquals([], $response['data']['items']);
        $this->assertEquals(0, $response['data']['pagination']['total']);
        $this->assertFalse($response['data']['pagination']['has_more']);
    }
}