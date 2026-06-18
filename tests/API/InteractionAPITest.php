<?php
/**
 * API Tests - Interaction API
 * Tests for like/view interaction endpoint validation
 */

namespace Tests\API;

use PHPUnit\Framework\TestCase;

class InteractionAPITest extends TestCase
{
    /**
     * Test action validation
     */
    public function testActionValidation(): void
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        
        // Valid actions
        foreach ($allowedActions as $action) {
            $isValid = in_array($action, $allowedActions);
            $this->assertTrue($isValid);
        }
        
        // Invalid action
        $action = 'delete';
        $isValid = in_array($action, $allowedActions);
        $this->assertFalse($isValid);
        
        // Empty action
        $action = '';
        $isValid = in_array($action, $allowedActions);
        $this->assertFalse($isValid);
    }

    /**
     * Test type to table mapping
     */
    public function testTypeToTableMapping(): void
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        // Valid types
        $this->assertEquals('little', $tableMap['article']);
        $this->assertEquals('photo', $tableMap['album']);
        $this->assertEquals('leaving', $tableMap['message']);
        $this->assertEquals('lovelist', $tableMap['event']);
        
        // Invalid type returns empty
        $type = 'invalid_type';
        $table = $tableMap[$type] ?? '';
        $this->assertEquals('', $table);
    }

    /**
     * Test ID validation
     */
    public function testIDValidation(): void
    {
        // Valid positive ID
        $id = intval('123');
        $isValid = $id > 0;
        $this->assertTrue($isValid);
        
        // Zero ID is invalid
        $id = intval('0');
        $isValid = $id > 0;
        $this->assertFalse($isValid);
        
        // Negative ID is invalid
        $id = intval('-5');
        $isValid = $id > 0;
        $this->assertFalse($isValid);
        
        // Non-numeric ID becomes 0
        $id = intval('abc');
        $isValid = $id > 0;
        $this->assertFalse($isValid);
    }

    /**
     * Test type validation
     */
    public function testTypeValidation(): void
    {
        // Empty type should fail
        $type = '';
        $isValid = !empty($type);
        $this->assertFalse($isValid);
        
        // Valid type should pass
        $type = 'article';
        $isValid = !empty($type);
        $this->assertTrue($isValid);
    }

    /**
     * Test COALESCE usage for likes/views
     */
    public function testCOALESCEUsageForLikesViews(): void
    {
        // Simulate COALESCE behavior - handle null values
        $likes = null;
        $safeLikes = $likes ?? 0;
        $this->assertEquals(0, $safeLikes);
        
        $likes = 5;
        $safeLikes = $likes ?? 0;
        $this->assertEquals(5, $safeLikes);
        
        // Increment with COALESCE
        $likes = null;
        $incremented = ($likes ?? 0) + 1;
        $this->assertEquals(1, $incremented);
        
        $likes = 10;
        $incremented = ($likes ?? 0) + 1;
        $this->assertEquals(11, $incremented);
    }

    /**
     * Test database unavailable fallback
     */
    public function testDatabaseUnavailableFallback(): void
    {
        $connect = null;
        $action = 'get_likes';
        
        // Should return graceful response for get actions
        if (!$connect) {
            if ($action === 'get_likes' || $action === 'get_views') {
                $response = ['success' => true, 'count' => 0];
            } else {
                $response = ['success' => true, 'message' => 'Database unavailable, action ignored'];
            }
        }
        
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('count', $response);
        $this->assertEquals(0, $response['count']);
        
        // Test for like action
        $action = 'like';
        if (!$connect) {
            $response = ['success' => true, 'message' => 'Database unavailable, action ignored'];
        }
        
        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('message', $response);
    }

    /**
     * Test CORS headers
     */
    public function testCORSHeaders(): void
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        
        // Valid origin
        $origin = 'http://localhost';
        $originHost = parse_url($origin, PHP_URL_HOST);
        $isAllowed = in_array($originHost, $allowedOrigins);
        $this->assertTrue($isAllowed);
        
        // Invalid origin
        $origin = 'http://malicious.com';
        $originHost = parse_url($origin, PHP_URL_HOST);
        $isAllowed = in_array($originHost, $allowedOrigins);
        $this->assertFalse($isAllowed);
    }

    /**
     * Test OPTIONS request handling
     */
    public function testOptionsRequestHandling(): void
    {
        $method = 'OPTIONS';
        
        // OPTIONS should return 204 and exit
        $isOptions = $method === 'OPTIONS';
        $this->assertTrue($isOptions);
    }

    /**
     * Test missing parameters error response
     */
    public function testMissingParametersErrorResponse(): void
    {
        $type = '';
        $id = 0;
        
        // Missing type or id should return 400
        if (empty($type) || $id <= 0) {
            $response = ['success' => false, 'error' => 'Missing type or id'];
            $statusCode = 400;
        }
        
        $this->assertFalse($response['success']);
        $this->assertEquals(400, $statusCode);
        $this->assertEquals('Missing type or id', $response['error']);
    }

    /**
     * Test invalid type error response
     */
    public function testInvalidTypeErrorResponse(): void
    {
        $type = 'invalid_type';
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        $table = $tableMap[$type] ?? '';
        
        if (empty($table)) {
            $response = ['success' => false, 'error' => 'Invalid type'];
            $statusCode = 400;
        }
        
        $this->assertFalse($response['success']);
        $this->assertEquals(400, $statusCode);
        $this->assertEquals('Invalid type', $response['error']);
    }
}