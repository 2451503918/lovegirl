<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

class MessageApiTest extends TestCase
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
            __DIR__ . '/../../services/message.php',
            ['REQUEST_METHOD' => 'OPTIONS', 'HTTP_ORIGIN' => 'http://localhost']
        );
        
        $this->assertEquals('', $output);
    }

    public function testInvalidMethod(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message.php',
            ['REQUEST_METHOD' => 'GET']
        );
        
        $response = json_decode($output, true);
        $this->assertFalse($response['success']);
        $this->assertEquals('仅支持 POST 请求', $response['msg']);
    }

    public function testDatabaseUnavailable(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/message.php',
            ['REQUEST_METHOD' => 'POST', 'HTTP_ORIGIN' => 'http://localhost'],
            ['text' => 'Hello', 'name' => 'Test']
        );
        
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals('数据库不可用，留言已忽略（演示模式）', $response['msg']);
    }
}