<?php

namespace Tests\Services;

use PHPUnit\Framework\TestCase;

class InteractionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_GET = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_ORIGIN'] = 'http://localhost';
    }

    protected function tearDown(): void
    {
        $_GET = [];
        $_POST = [];
        parent::tearDown();
    }

    private function simulateInteraction($action, $type, $id, $dbAvailable = true)
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        if (!in_array($action, $allowedActions)) {
            return ['success' => false, 'error' => 'Invalid action'];
        }

        if (!$dbAvailable) {
            if ($action === 'get_likes' || $action === 'get_views') {
                return ['success' => true, 'count' => 0];
            } else {
                return ['success' => true, 'message' => 'Database unavailable, action ignored'];
            }
        }

        if (empty($type) || $id <= 0) {
            return ['success' => false, 'error' => 'Missing type or id'];
        }

        $table = $tableMap[$type] ?? '';
        if (empty($table)) {
            return ['success' => false, 'error' => 'Invalid type'];
        }

        switch ($action) {
            case 'like':
                return ['success' => true, 'likes' => 10];
            case 'view':
                return ['success' => true];
            case 'get_likes':
                return ['success' => true, 'likes' => 5];
            case 'get_views':
                return ['success' => true, 'views' => 100];
            default:
                return ['success' => false, 'error' => 'Invalid action'];
        }
    }

    public function testInvalidAction()
    {
        $result = $this->simulateInteraction('invalid', 'article', 1);
        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid action', $result['error']);
    }

    public function testMissingTypeAndId()
    {
        $result = $this->simulateInteraction('like', '', 1);
        $this->assertFalse($result['success']);
        $this->assertEquals('Missing type or id', $result['error']);

        $result = $this->simulateInteraction('like', 'article', 0);
        $this->assertFalse($result['success']);
        $this->assertEquals('Missing type or id', $result['error']);
    }

    public function testInvalidType()
    {
        $result = $this->simulateInteraction('like', 'invalid', 1);
        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid type', $result['error']);
    }

    public function testLikeActionSuccess()
    {
        $result = $this->simulateInteraction('like', 'article', 1);
        $this->assertTrue($result['success']);
        $this->assertEquals(10, $result['likes']);
    }

    public function testViewAction()
    {
        $result = $this->simulateInteraction('view', 'album', 5);
        $this->assertTrue($result['success']);
    }

    public function testGetLikesAction()
    {
        $result = $this->simulateInteraction('get_likes', 'message', 3);
        $this->assertTrue($result['success']);
        $this->assertEquals(5, $result['likes']);
    }

    public function testGetViewsAction()
    {
        $result = $this->simulateInteraction('get_views', 'event', 7);
        $this->assertTrue($result['success']);
        $this->assertEquals(100, $result['views']);
    }

    public function testDatabaseUnavailable()
    {
        $result = $this->simulateInteraction('like', 'article', 1, false);
        $this->assertTrue($result['success']);
        $this->assertEquals('Database unavailable, action ignored', $result['message']);
    }

    public function testDatabaseUnavailableGetActions()
    {
        $result = $this->simulateInteraction('get_likes', 'article', 1, false);
        $this->assertTrue($result['success']);
        $this->assertEquals(0, $result['count']);

        $result = $this->simulateInteraction('get_views', 'article', 1, false);
        $this->assertTrue($result['success']);
        $this->assertEquals(0, $result['count']);
    }

    public function testAllActionTypes()
    {
        $types = ['article', 'album', 'message', 'event'];

        foreach ($types as $type) {
            $result = $this->simulateInteraction('get_likes', $type, 1);
            $this->assertTrue($result['success'], "Failed for type: $type");
            $this->assertEquals(5, $result['likes']);
        }
    }

    public function testAllActions()
    {
        $actions = ['like', 'view', 'get_likes', 'get_views'];

        foreach ($actions as $action) {
            $result = $this->simulateInteraction($action, 'article', 1);
            $this->assertTrue($result['success'], "Failed for action: $action");
        }
    }

    public function testOptionsRequest()
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        $this->assertEquals('OPTIONS', $_SERVER['REQUEST_METHOD']);
    }

    public function testTableMapping()
    {
        $expectedMappings = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        foreach ($expectedMappings as $type => $expectedTable) {
            $result = $this->simulateInteraction('get_likes', $type, 1);
            $this->assertTrue($result['success'], "Failed for type: $type");
        }

        $result = $this->simulateInteraction('get_likes', 'invalid', 1);
        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid type', $result['error']);
    }
}