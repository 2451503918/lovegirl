<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

class InteractionApiTest extends TestCase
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
            __DIR__ . '/../../services/interaction.php',
            ['REQUEST_METHOD' => 'OPTIONS', 'HTTP_ORIGIN' => 'http://localhost']
        );
        
        $this->assertEquals('', $output);
    }

    public function testInvalidAction(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/interaction.php',
            ['REQUEST_METHOD' => 'GET'],
            [],
            ['action' => 'invalid_action']
        );
        
        $response = json_decode($output, true);
        $this->assertFalse($response['success']);
        $this->assertEquals('Invalid action', $response['error']);
    }

    public function testValidTypes(): void
    {
        $validTypes = ['article', 'album', 'message', 'event'];
        
        foreach ($validTypes as $type) {
            $output = $this->executeService(
                __DIR__ . '/../../services/interaction.php',
                ['REQUEST_METHOD' => 'GET'],
                [],
                ['action' => 'get_likes', 'type' => $type, 'id' => '1']
            );
            
            $response = json_decode($output, true);
            $this->assertTrue($response['success']);
            $this->assertEquals(0, $response['count']);
        }
    }

    public function testDatabaseUnavailableLike(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/interaction.php',
            ['REQUEST_METHOD' => 'GET'],
            [],
            ['action' => 'like', 'type' => 'article', 'id' => '1']
        );
        
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
    }

    public function testDatabaseUnavailableGetLikes(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/interaction.php',
            ['REQUEST_METHOD' => 'GET'],
            [],
            ['action' => 'get_likes', 'type' => 'article', 'id' => '1']
        );
        
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals(0, $response['count']);
    }

    public function testDatabaseUnavailableGetViews(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/interaction.php',
            ['REQUEST_METHOD' => 'GET'],
            [],
            ['action' => 'get_views', 'type' => 'album', 'id' => '1']
        );
        
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals(0, $response['count']);
    }

    public function testDatabaseUnavailableView(): void
    {
        $output = $this->executeService(
            __DIR__ . '/../../services/interaction.php',
            ['REQUEST_METHOD' => 'GET'],
            [],
            ['action' => 'view', 'type' => 'message', 'id' => '1']
        );
        
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
    }
}