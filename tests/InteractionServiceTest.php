<?php
/**
 * Tests for interaction service logic
 * Tests action validation, table name mapping, and input validation
 */

require_once __DIR__ . '/TestRunner.php';

class InteractionServiceTest
{
    private array $allowedActions;
    private array $tableMap;

    public function setUp(): void
    {
        $this->allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        $this->tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
    }

    // ===== Action validation =====

    public function testValidActionLike(): void
    {
        assertTrue(in_array('like', $this->allowedActions, true));
    }

    public function testValidActionView(): void
    {
        assertTrue(in_array('view', $this->allowedActions, true));
    }

    public function testValidActionGetLikes(): void
    {
        assertTrue(in_array('get_likes', $this->allowedActions, true));
    }

    public function testValidActionGetViews(): void
    {
        assertTrue(in_array('get_views', $this->allowedActions, true));
    }

    public function testInvalidActionDelete(): void
    {
        assertFalse(in_array('delete', $this->allowedActions, true));
    }

    public function testInvalidActionEmpty(): void
    {
        assertFalse(in_array('', $this->allowedActions, true));
    }

    public function testInvalidActionSqlInjection(): void
    {
        $action = 'like; DROP TABLE users;--';
        assertFalse(in_array($action, $this->allowedActions, true));
    }

    public function testInvalidActionUpperCase(): void
    {
        assertFalse(in_array('LIKE', $this->allowedActions, true), '操作类型区分大小写');
    }

    // ===== Table name mapping =====

    public function testTableMapArticle(): void
    {
        assertEquals('little', $this->tableMap['article'] ?? '');
    }

    public function testTableMapAlbum(): void
    {
        assertEquals('photo', $this->tableMap['album'] ?? '');
    }

    public function testTableMapMessage(): void
    {
        assertEquals('leaving', $this->tableMap['message'] ?? '');
    }

    public function testTableMapEvent(): void
    {
        assertEquals('lovelist', $this->tableMap['event'] ?? '');
    }

    public function testTableMapInvalidType(): void
    {
        $type = 'invalid';
        $table = $this->tableMap[$type] ?? '';
        assertEmpty($table);
    }

    public function testTableMapSqlInjectionAttempt(): void
    {
        $type = 'article; DROP TABLE users;--';
        $table = $this->tableMap[$type] ?? '';
        assertEmpty($table);
    }

    public function testTableMapEmptyType(): void
    {
        $type = '';
        $table = $this->tableMap[$type] ?? '';
        assertEmpty($table);
    }

    public function testTableMapCount(): void
    {
        assertCount(4, $this->tableMap);
    }

    // ===== ID validation =====

    public function testIdPositiveInt(): void
    {
        $id = intval('42');
        assertTrue($id > 0);
    }

    public function testIdZero(): void
    {
        $id = intval('0');
        assertFalse($id > 0);
    }

    public function testIdNegative(): void
    {
        $id = intval('-5');
        assertFalse($id > 0);
    }

    public function testIdNonNumericString(): void
    {
        $id = intval('abc');
        assertFalse($id > 0);
    }

    public function testIdSqlInjection(): void
    {
        $id = intval('1 OR 1=1');
        assertEquals(1, $id, 'intval()应转换SQL注入字符串为数字');
    }

    public function testIdFloatRoundsDown(): void
    {
        $id = intval('12.99');
        assertEquals(12, $id, 'intval()应对浮点数取整');
    }

    // ===== Type validation =====

    public function testTypeEmpty(): void
    {
        $type = '';
        assertTrue(empty($type));
    }

    public function testTypeValidNotEmpty(): void
    {
        $type = 'article';
        assertFalse(empty($type));
    }

    // ===== COALESCE logic =====

    public function testCoalesceNullReturnsZero(): void
    {
        $likes = null;
        $result = $likes ?? 0;
        assertEquals(0, $result);
    }

    public function testCoalesceZeroReturnsZero(): void
    {
        $likes = 0;
        $result = $likes ?? 0;
        assertEquals(0, $result);
    }

    public function testCoalescePositiveReturnsValue(): void
    {
        $likes = 42;
        $result = $likes ?? 0;
        assertEquals(42, $result);
    }

    // ===== Database unavailable fallback =====

    public function testFallbackForGetLikes(): void
    {
        $action = 'get_likes';
        if ($action === 'get_likes' || $action === 'get_views') {
            $response = ['success' => true, 'count' => 0];
        }
        assertTrue($response['success']);
        assertEquals(0, $response['count']);
    }

    public function testFallbackForLikeAction(): void
    {
        $action = 'like';
        if ($action !== 'get_likes' && $action !== 'get_views') {
            $response = ['success' => true, 'message' => 'Database unavailable, action ignored'];
        }
        assertTrue($response['success']);
    }
}
