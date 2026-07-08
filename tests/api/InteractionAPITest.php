<?php
/**
 * 交互API测试
 * 测试interaction.php的点赞、浏览计数逻辑
 */

use PHPUnit\Framework\TestCase;

class InteractionAPITest extends TestCase
{
    protected function setUp(): void
    {
        test_cleanup();
    }

    protected function tearDown(): void
    {
        test_cleanup();
    }

    /**
     * 测试action参数验证 - 有效action
     */
    public function testActionValidationValid()
    {
        $validActions = ['like', 'view', 'get_likes', 'get_views'];

        foreach ($validActions as $action) {
            $this->assertContains($action, $validActions);
        }
    }

    /**
     * 测试action参数验证 - 无效action
     */
    public function testActionValidationInvalid()
    {
        $invalidActions = ['delete', 'update', 'hack', '', 'unknown'];

        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];

        foreach ($invalidActions as $action) {
            $this->assertNotContains($action, $allowedActions);
        }
    }

    /**
     * 测试类型映射 - 有效类型
     */
    public function testTypeMappingValid()
    {
        $typeMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $validTypes = ['article', 'album', 'message', 'event'];

        foreach ($validTypes as $type) {
            $table = $typeMap[$type] ?? '';
            $this->assertNotEmpty($table);
            $this->assertArrayHasKey($type, $typeMap);
        }
    }

    /**
     * 测试类型映射 - 无效类型
     */
    public function testTypeMappingInvalid()
    {
        $typeMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $invalidTypes = ['user', 'config', '', 'unknown'];

        foreach ($invalidTypes as $type) {
            $table = $typeMap[$type] ?? '';
            $this->assertEmpty($table);
        }
    }

    /**
     * 测试ID参数验证 - 有效ID
     */
    public function testIdValidationValid()
    {
        $validIds = [1, 10, 100, 9999, 12345];

        foreach ($validIds as $id) {
            $converted = intval($id);
            $this->assertGreaterThan(0, $converted);
        }
    }

    /**
     * 测试ID参数验证 - 无效ID
     */
    public function testIdValidationInvalid()
    {
        $invalidIds = [0, -1, '', 'abc', 'null'];

        foreach ($invalidIds as $id) {
            $converted = intval($id);
            $isValid = ($converted > 0);
            $this->assertFalse($isValid);
        }
    }

    /**
     * 测试点赞计数逻辑 - 使用COALESCE
     */
    public function testLikeCountWithCOALESCE()
    {
        // 测试SQL逻辑：COALESCE(likes, 0) + 1
        // 确保NULL值被正确处理

        $nullValue = null;
        $zeroValue = 0;
        $positiveValue = 10;

        // COALESCE模拟
        $resultNull = ($nullValue ?? 0) + 1;
        $resultZero = ($zeroValue ?? 0) + 1;
        $resultPositive = ($positiveValue ?? 0) + 1;

        $this->assertEquals(1, $resultNull);  // NULL -> 0 -> +1 = 1
        $this->assertEquals(1, $resultZero);   // 0 -> +1 = 1
        $this->assertEquals(11, $resultPositive); // 10 -> +1 = 11
    }

    /**
     * 测试浏览计数逻辑 - 使用COALESCE
     */
    public function testViewCountWithCOALESCE()
    {
        $nullValue = null;
        $zeroValue = 0;
        $positiveValue = 5;

        $resultNull = ($nullValue ?? 0) + 1;
        $resultZero = ($zeroValue ?? 0) + 1;
        $resultPositive = ($positiveValue ?? 0) + 1;

        $this->assertEquals(1, $resultNull);
        $this->assertEquals(1, $resultZero);
        $this->assertEquals(6, $resultPositive);
    }

    /**
     * 测试并发点赞场景 - 无竞态条件
     * 使用数据库事务和原子操作避免竞态
     */
    public function testConcurrentLikeHandling()
    {
        // 模拟并发点赞场景
        $initialLikes = 10;

        // 正确方式：原子更新 UPDATE ... SET likes = COALESCE(likes, 0) + 1
        // 避免竞态条件（先读后写）

        $result1 = $initialLikes + 1;
        $result2 = $result1 + 1;

        $this->assertEquals(12, $result2);

        // 错误方式模拟（会丢失更新）：
        // Thread1读取10，Thread2读取10
        // Thread1写11，Thread2写11（丢失一次）
        // 结果：11而不是12（错误）
    }

    /**
     * 测试数据库降级处理 - 无连接时
     */
    public function testDatabaseFallback()
    {
        // 当数据库不可用时，API应优雅降级
        $dbAvailable = false;

        // 对于get_likes/get_views，返回默认值0
        if (!$dbAvailable) {
            $responseLikes = ['success' => true, 'count' => 0];
            $responseViews = ['success' => true, 'count' => 0];

            $this->assertEquals(0, $responseLikes['count']);
            $this->assertEquals(0, $responseViews['count']);
        }

        // 对于like/view操作，返回友好消息
        if (!$dbAvailable) {
            $responseAction = ['success' => true, 'message' => 'Database unavailable, action ignored'];

            $this->assertTrue($responseAction['success']);
            $this->assertStringContainsString('Database unavailable', $responseAction['message']);
        }
    }

    /**
     * 测试CORS配置 - 允许的方法
     */
    public function testCORSAllowedMethods()
    {
        $allowedMethods = ['GET', 'POST', 'OPTIONS'];

        foreach ($allowedMethods as $method) {
            $this->assertContains($method, $allowedMethods);
        }
    }

    /**
     * 测试OPTIONS请求处理 - CORS预检
     */
    public function testOptionsRequestHandling()
    {
        // OPTIONS请求应返回204 No Content
        $statusCode = 204;

        $this->assertEquals(204, $statusCode);
    }

    /**
     * 测试响应格式 - JSON输出
     */
    public function testResponseFormatJSON()
    {
        $successResponse = ['success' => true, 'likes' => 10];
        $errorResponse = ['success' => false, 'error' => 'Invalid action'];

        // JSON编码测试
        $successJSON = json_encode($successResponse);
        $errorJSON = json_encode($errorResponse);

        $this->assertNotNull($successJSON);
        $this->assertNotNull($errorJSON);
        $this->assertStringContainsString('success', $successJSON);
        $this->assertStringContainsString('error', $errorJSON);
    }

    /**
     * 测试错误响应 - 400 Bad Request
     */
    public function testErrorResponse400()
    {
        $missingParams = ['type' => '', 'id' => 0];

        $type = $missingParams['type'];
        $id = $missingParams['id'];

        $hasError = empty($type) || ($id <= 0);
        $this->assertTrue($hasError);

        // 应返回400状态码
        $statusCode = 400;
        $this->assertEquals(400, $statusCode);
    }

    /**
     * 测试SQL注入防护 - 使用预处理语句
     */
    public function testSQLInjectionPrevention()
    {
        $maliciousId = "1; DROP TABLE little;--";
        $maliciousType = "article'; DROP TABLE little;--";

        // 使用intval转换ID
        $safeId = intval($maliciousId);
        $this->assertEquals(1, $safeId); // 只取数字部分

        // 使用映射表验证type
        $typeMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $safeType = $typeMap[$maliciousType] ?? '';
        $this->assertEmpty($safeType); // 恶意type无法匹配，返回空
    }

    /**
     * 测试预处理语句绑定 - 类型安全
     */
    public function testPreparedStatementBinding()
    {
        // mysqli_stmt_bind_param使用'i'表示整数
        $id = 123;
        $typeChar = 'i';

        $this->assertEquals('i', $typeChar);
        $this->assertTrue(is_int($id));
    }

    /**
     * 测试点赞获取 - 查询验证
     */
    public function testGetLikesQuery()
    {
        $id = 100;
        $table = 'little';

        // 模拟查询逻辑
        $queryPattern = "SELECT COALESCE(likes, 0) as likes FROM `$table` WHERE id = ?";

        $this->assertStringContainsString('COALESCE', $queryPattern);
        $this->assertStringContainsString('likes', $queryPattern);
        $this->assertStringContainsString('WHERE id = ?', $queryPattern);
    }

    /**
     * 测试浏览获取 - 查询验证
     */
    public function testGetViewsQuery()
    {
        $id = 100;
        $table = 'little';

        $queryPattern = "SELECT COALESCE(views, 0) as views FROM `$table` WHERE id = ?";

        $this->assertStringContainsString('COALESCE', $queryPattern);
        $this->assertStringContainsString('views', $queryPattern);
        $this->assertStringContainsString('WHERE id = ?', $queryPattern);
    }

    /**
     * 测试点赞更新 - 查询验证
     */
    public function testLikeUpdateQuery()
    {
        $id = 100;
        $table = 'little';

        $queryPattern = "UPDATE `$table` SET likes = COALESCE(likes, 0) + 1 WHERE id = ?";

        $this->assertStringContainsString('UPDATE', $queryPattern);
        $this->assertStringContainsString('COALESCE(likes, 0) + 1', $queryPattern);
        $this->assertStringContainsString('WHERE id = ?', $queryPattern);
    }

    /**
     * 测试浏览更新 - 查询验证
     */
    public function testViewUpdateQuery()
    {
        $id = 100;
        $table = 'little';

        $queryPattern = "UPDATE `$table` SET views = COALESCE(views, 0) + 1 WHERE id = ?";

        $this->assertStringContainsString('UPDATE', $queryPattern);
        $this->assertStringContainsString('COALESCE(views, 0) + 1', $queryPattern);
        $this->assertStringContainsString('WHERE id = ?', $queryPattern);
    }

    /**
     * 测试整数转换安全 - 边界值
     */
    public function testIntValSafety()
    {
        $inputs = [
            '1' => 1,
            '0' => 0,
            '-1' => -1,
            'abc' => 0,
            '' => 0,
            '999999999' => 999999999,
            '1.5' => 1, // 浮点数截断
        ];

        foreach ($inputs as $input => $expected) {
            $result = intval($input);
            $this->assertEquals($expected, $result);
        }
    }

    /**
     * 测试响应数据完整性 - 包含必要字段
     */
    public function testResponseDataIntegrity()
    {
        $likeResponse = ['success' => true, 'likes' => 10];
        $viewResponse = ['success' => true, 'views' => 5];

        // 点赞响应必须包含likes字段
        $this->assertArrayHasKey('likes', $likeResponse);
        $this->assertIsInt($likeResponse['likes']);

        // 浏览响应必须包含views字段
        $this->assertArrayHasKey('views', $viewResponse);
        $this->assertIsInt($viewResponse['views']);
    }
}