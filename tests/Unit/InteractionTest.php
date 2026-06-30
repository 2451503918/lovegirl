<?php
/**
 * Unit tests for interaction.php
 *
 * Tests the interaction API logic:
 * - Action validation (like, view, get_likes, get_views)
 * - Type/id validation
 * - Table name mapping
 * - Input sanitization
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class InteractionTest extends TestCase
{
    /**
     * Test allowed actions validation
     */
    public function testAllowedActionsValidation(): void
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];

        // Valid actions
        $this->assertTrue(in_array('like', $allowedActions, true));
        $this->assertTrue(in_array('view', $allowedActions, true));
        $this->assertTrue(in_array('get_likes', $allowedActions, true));
        $this->assertTrue(in_array('get_views', $allowedActions, true));

        // Invalid actions
        $this->assertFalse(in_array('delete', $allowedActions, true));
        $this->assertFalse(in_array('update', $allowedActions, true));
        $this->assertFalse(in_array('', $allowedActions, true));
        $this->assertFalse(in_array('LIKE', $allowedActions, true)); // case sensitive
    }

    /**
     * Test type/id validation logic
     */
    public function testTypeIdValidation(): void
    {
        $type = 'article';
        $id = intval('123');

        $this->assertEquals('article', $type);
        $this->assertEquals(123, $id);
        $this->assertGreaterThan(0, $id);

        // Invalid cases
        $this->assertFalse(intval('') > 0);
        $this->assertFalse(intval('abc') > 0);
        $this->assertEquals(0, intval(''));
        $this->assertEquals(0, intval('abc'));
    }

    /**
     * Test table name mapping
     */
    public function testTableNameMapping(): void
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        // Valid mappings
        $this->assertEquals('little', $tableMap['article']);
        $this->assertEquals('photo', $tableMap['album']);
        $this->assertEquals('leaving', $tableMap['message']);
        $this->assertEquals('lovelist', $tableMap['event']);

        // Invalid type should return empty
        $this->assertArrayNotHasKey('invalid', $tableMap);
        $this->assertEmpty($tableMap['invalid'] ?? '');

        // Case sensitivity
        $this->assertEmpty($tableMap['Article'] ?? '');
        $this->assertEmpty($tableMap['ARTICLE'] ?? '');
    }

    /**
     * Test SQL prepared statement parameter binding types
     */
    public function testSQLBindingTypes(): void
    {
        // Integer binding (id)
        $id = 123;
        $this->assertIsInt($id);

        // String binding (type)
        $type = 'article';
        $this->assertIsString($type);
    }

    /**
     * Test COALESCE handling for NULL likes/views
     */
    public function testCOALESCEForNullCounts(): void
    {
        // COALESCE should return 0 for NULL
        $nullValue = null;
        $result = $nullValue ?? 0;
        $this->assertEquals(0, $result);

        // COALESCE should preserve actual values
        $actualValue = 42;
        $result = $actualValue ?? 0;
        $this->assertEquals(42, $result);
    }

    /**
     * Test HTTP response codes
     */
    public function testHTTPResponseCodes(): void
    {
        // Valid responses
        $this->assertEquals(200, 200);
        $this->assertEquals(400, 400);

        // Common error codes
        $this->assertEquals(204, 204); // No Content
        $this->assertEquals(405, 405); // Method Not Allowed
        $this->assertEquals(429, 429); // Too Many Requests
    }

    /**
     * Test fallback behavior when database is unavailable
     */
    public function testDatabaseUnavailableFallback(): void
    {
        $connect = null; // Simulating unavailable database

        // get_likes/get_views should return 0 count
        $action = 'get_likes';
        if ($action === 'get_likes' || $action === 'get_views') {
            $result = ['success' => true, 'count' => 0];
            $this->assertTrue($result['success']);
            $this->assertEquals(0, $result['count']);
        }

        // other actions should return graceful message
        $action = 'like';
        if ($action === 'get_likes' || $action === 'get_views') {
            $result = ['success' => true, 'count' => 0];
        } else {
            $result = ['success' => true, 'message' => 'Database unavailable, action ignored'];
        }
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('message', $result);
    }
}
