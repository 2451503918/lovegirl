<?php

use PHPUnit\Framework\TestCase;

class InteractionApiTest extends TestCase
{
    protected function setUp(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [];
        $_GET = [];
        $_SERVER['HTTP_ORIGIN'] = '';
        $GLOBALS['connect'] = null;
    }

    protected function tearDown(): void
    {
        $_POST = [];
        $_GET = [];
        $GLOBALS['connect'] = null;
    }

    public function testInvalidAction()
    {
        $_POST['action'] = 'invalid_action';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertEquals(400, http_response_code());
        $this->assertFalse($response['success']);
        $this->assertEquals('Invalid action', $response['error']);
    }

    public function testMissingTypeAndId()
    {
        $_POST['action'] = 'like';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertEquals(400, http_response_code());
        $this->assertFalse($response['success']);
        $this->assertEquals('Missing type or id', $response['error']);
    }

    public function testInvalidType()
    {
        $_POST['action'] = 'like';
        $_POST['type'] = 'invalid_type';
        $_POST['id'] = '1';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertEquals(400, http_response_code());
        $this->assertFalse($response['success']);
        $this->assertEquals('Invalid type', $response['error']);
    }

    public function testZeroId()
    {
        $_POST['action'] = 'like';
        $_POST['type'] = 'article';
        $_POST['id'] = '0';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertEquals(400, http_response_code());
        $this->assertFalse($response['success']);
        $this->assertEquals('Missing type or id', $response['error']);
    }

    public function testLikeWithNoDatabase()
    {
        $_POST['action'] = 'like';
        $_POST['type'] = 'article';
        $_POST['id'] = '1';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals('Database unavailable, action ignored', $response['message']);
    }

    public function testGetLikesWithNoDatabase()
    {
        $_POST['action'] = 'get_likes';
        $_POST['type'] = 'article';
        $_POST['id'] = '1';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals(0, $response['count']);
    }

    public function testGetViewsWithNoDatabase()
    {
        $_POST['action'] = 'get_views';
        $_POST['type'] = 'article';
        $_POST['id'] = '1';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals(0, $response['count']);
    }

    public function testOptionsRequest()
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        ob_start();
        include __DIR__ . '/../services/interaction.php';
        $output = ob_get_clean();
        $this->assertEquals(204, http_response_code());
        $this->assertEquals('', $output);
    }
}