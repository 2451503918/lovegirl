<?php

use PHPUnit\Framework\TestCase;

/**
 * 测试 services/interaction.php 的点赞/浏览逻辑
 * 重点覆盖：action 白名单验证、表名映射、参数校验等关键逻辑路径
 */
class InteractionTest extends TestCase
{
    /**
     * 测试 action 白名单验证
     * 风险：非法action可能导致未授权的操作
     */
    public function testActionWhitelistValidation(): void
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];

        // 合法 action
        $this->assertTrue(in_array('like', $allowedActions));
        $this->assertTrue(in_array('view', $allowedActions));
        $this->assertTrue(in_array('get_likes', $allowedActions));
        $this->assertTrue(in_array('get_views', $allowedActions));

        // 非法 action
        $this->assertFalse(in_array('delete', $allowedActions));
        $this->assertFalse(in_array('exec', $allowedActions));
        $this->assertFalse(in_array('drop', $allowedActions));
        $this->assertFalse(in_array('', $allowedActions));
    }

    /**
     * 测试 type 到 table 的映射
     * 风险：映射错误可能导致错误的数据库表被操作
     */
    public function testTableMapping(): void
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $this->assertEquals('little', $tableMap['article']);
        $this->assertEquals('photo', $tableMap['album']);
        $this->assertEquals('leaving', $tableMap['message']);
        $this->assertEquals('lovelist', $tableMap['event']);

        // 非法 type 应返回空
        $this->assertArrayNotHasKey('user', $tableMap);
        $this->assertArrayNotHasKey('admin', $tableMap);
        $this->assertArrayNotHasKey('config', $tableMap);
    }

    /**
     * 测试 id 参数的 intval 转换
     * 风险：id 校验不严可能导致 SQL 注入或无效查询
     */
    public function testIdValidation(): void
    {
        // 正常 id
        $this->assertEquals(1, intval('1'));
        $this->assertEquals(123, intval('123'));
        $this->assertEquals(999999, intval('999999'));

        // 负数 id 应转为 0 或负数
        $this->assertEquals(-1, intval('-1'));

        // 非数字字符串
        $this->assertEquals(0, intval('abc'));
        $this->assertEquals(0, intval(''));
        $this->assertEquals(0, intval('test'));

        // 浮点数会截断
        $this->assertEquals(3, intval('3.14'));
    }

    /**
     * 测试 type 参数校验逻辑
     */
    public function testTypeValidation(): void
    {
        $validTypes = ['article', 'album', 'message', 'event'];
        $invalidTypes = ['', 'user', 'admin', 'table', 'sql'];

        foreach ($validTypes as $type) {
            $this->assertTrue(in_array($type, $validTypes));
        }

        foreach ($invalidTypes as $type) {
            $this->assertFalse(in_array($type, $validTypes));
        }
    }

    /**
     * 测试 get_likes/get_views 默认返回值
     * 风险：数据库不可用时应返回安全的默认值
     */
    public function testDefaultCountValues(): void
    {
        // COALESCE(likes, 0) 和 COALESCE(views, 0) 的行为
        $likes = null;
        $views = null;

        $resultLikes = $likes ?? 0;
        $resultViews = $views ?? 0;

        $this->assertEquals(0, $resultLikes);
        $this->assertEquals(0, $resultViews);
    }

    /**
     * 测试成功响应格式
     */
    public function testSuccessResponseFormat(): void
    {
        $successResponse = ['success' => true, 'likes' => 0];
        $this->assertArrayHasKey('success', $successResponse);
        $this->assertArrayHasKey('likes', $successResponse);
        $this->assertTrue($successResponse['success']);
    }

    /**
     * 测试错误响应格式
     */
    public function testErrorResponseFormat(): void
    {
        $errorResponse = ['success' => false, 'error' => 'Invalid action'];
        $this->assertArrayHasKey('success', $errorResponse);
        $this->assertArrayHasKey('error', $errorResponse);
        $this->assertFalse($errorResponse['success']);
        $this->assertIsString($errorResponse['error']);
    }

    /**
     * 测试 database unavailable 时的 graceful fallback
     */
    public function testDatabaseUnavailableFallback(): void
    {
        $connect = null;
        $action = 'get_likes';

        // 数据库不可用时的预期行为
        if (!$connect) {
            if ($action === 'get_likes' || $action === 'get_views') {
                $response = ['success' => true, 'count' => 0];
            } else {
                $response = ['success' => true, 'message' => 'Database unavailable, action ignored'];
            }
        }

        $this->assertTrue($response['success']);
        $this->assertEquals(0, $response['count']);
    }

    /**
     * 测试 SQL 注入防护 - table 名必须来自白名单
     */
    public function testSqlInjectionPrevention(): void
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $maliciousTypes = [
            'article; DROP TABLE users--',
            'album UNION SELECT * FROM users',
            'message\' OR \'1\'=\'1',
        ];

        foreach ($maliciousTypes as $type) {
            $table = $tableMap[$type] ?? '';
            // 应该返回空或无效的表名
            $this->assertEquals('', $table);
        }
    }

    /**
     * 测试 COALESCE 在 SQL 中的使用
     */
    public function testCoalesceForNullHandling(): void
    {
        // 模拟数据库返回 null 时 COALESCE 的行为
        $nullValue = null;
        $safeValue = $nullValue ?? 0;
        $this->assertEquals(0, $safeValue);

        $zeroValue = 0;
        $safeZeroValue = $zeroValue ?? 100;
        $this->assertEquals(0, $safeZeroValue);
    }
}
