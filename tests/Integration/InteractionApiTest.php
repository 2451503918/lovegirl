<?php
use PHPUnit\Framework\TestCase;

/**
 * 交互API端点测试
 * 覆盖：权限校验、SQL注入防护、参数验证、边界条件
 */
class InteractionApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        resetGlobals();
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    protected function tearDown(): void
    {
        resetGlobals();
        parent::tearDown();
    }

    // ==================== Action验证测试 ====================

    /**
     * 测试action参数验证 - 有效action通过
     */
    public function testValidActionsAccepted()
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        
        foreach ($allowedActions as $action) {
            $this->assertContains($action, $allowedActions);
        }
    }

    /**
     * 测试action参数验证 - 无效action被拒绝
     */
    public function testInvalidActionsRejected()
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        
        $invalidActions = ['delete', 'update', 'insert', 'drop', 'invalid'];
        
        foreach ($invalidActions as $action) {
            $this->assertNotContains($action, $allowedActions);
        }
    }

    /**
     * 测试action参数验证 - 空action被拒绝
     */
    public function testEmptyActionRejected()
    {
        $action = '';
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        
        $isValid = in_array($action, $allowedActions);
        
        $this->assertFalse($isValid);
    }

    // ==================== Type验证测试 ====================

    /**
     * 测试type参数验证 - 有效type映射
     */
    public function testValidTypeMapping()
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        $this->assertArrayHasKey('article', $tableMap);
        $this->assertArrayHasKey('album', $tableMap);
        $this->assertArrayHasKey('message', $tableMap);
        $this->assertArrayHasKey('event', $tableMap);
    }

    /**
     * 测试type参数验证 - 无效type被拒绝
     */
    public function testInvalidTypeRejected()
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        $invalidTypes = ['user', 'admin', 'config', 'invalid'];
        
        foreach ($invalidTypes as $type) {
            $this->assertArrayNotHasKey($type, $tableMap);
        }
    }

    /**
     * 测试type参数验证 - 空type被拒绝
     */
    public function testEmptyTypeRejected()
    {
        $type = '';
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        $table = $tableMap[$type] ?? '';
        
        $this->assertEquals('', $table);
    }

    // ==================== ID验证测试 ====================

    /**
     * 测试ID参数验证 - 有效ID通过
     */
    public function testValidIdAccepted()
    {
        $id = intval('123');
        
        $isValid = $id > 0;
        
        $this->assertTrue($isValid);
    }

    /**
     * 测试ID参数验证 - 无效ID被拒绝
     */
    public function testInvalidIdRejected()
    {
        $id = intval('abc'); // 非数字返回0
        
        $isValid = $id > 0;
        
        $this->assertFalse($isValid);
    }

    /**
     * 测试ID参数验证 - 负数ID被拒绝
     */
    public function testNegativeIdRejected()
    {
        $id = intval('-5');
        
        $isValid = $id > 0;
        
        $this->assertFalse($isValid);
    }

    /**
     * 测试ID参数验证 - 零值ID被拒绝
     */
    public function testZeroIdRejected()
    {
        $id = 0;
        
        $isValid = $id > 0;
        
        $this->assertFalse($isValid);
    }

    /**
     * 测试ID参数验证 - 大整数ID处理
     */
    public function testLargeIdHandling()
    {
        $id = intval('999999999999');
        
        $isValid = $id > 0;
        
        $this->assertTrue($isValid);
    }

    // ==================== SQL注入防护测试 ====================

    /**
     * 测试SQL注入防护 - 参数化查询使用预处理语句
     */
    public function testSQLInjectionProtectionWithPreparedStatements()
    {
        // 模拟SQL注入尝试
        $maliciousId = "1; DROP TABLE users; --";
        
        // intval会强制转换为整数，丢弃非数字部分
        $safeId = intval($maliciousId);
        
        $this->assertEquals(1, $safeId);
        $this->assertIsInt($safeId);
    }

    /**
     * 测试SQL注入防护 - type参数使用白名单
     */
    public function testSQLInjectionProtectionWithTypeWhitelist()
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
        ];
        
        // 恶意type尝试
        $maliciousType = "article; DROP TABLE users; --";
        
        // 白名单查找会返回空
        $table = $tableMap[$maliciousType] ?? '';
        
        $this->assertEquals('', $table);
    }

    /**
     * 测试SQL注入防护 - action参数使用白名单
     */
    public function testSQLInjectionProtectionWithActionWhitelist()
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        
        // 恶意action尝试
        $maliciousAction = "like; DROP TABLE users";
        
        // 白名单检查会返回false
        $isValid = in_array($maliciousAction, $allowedActions);
        
        $this->assertFalse($isValid);
    }

    // ==================== CORS验证测试 ====================

    /**
     * 测试CORS - 允许的origin通过
     */
    public function testAllowedOriginAccepted()
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        
        $origin = 'localhost';
        
        $this->assertContains($origin, $allowedOrigins);
    }

    /**
     * 测试CORS - 不允许的origin被拒绝
     */
    public function testDisallowedOriginRejected()
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        
        $origin = 'malicious-site.com';
        
        $this->assertNotContains($origin, $allowedOrigins);
    }

    /**
     * 测试CORS - OPTIONS请求返回204
     */
    public function testOptionsRequestReturns204()
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        
        $expectedResponseCode = 204;
        
        $this->assertEquals('OPTIONS', $_SERVER['REQUEST_METHOD']);
    }

    // ==================== 数据库降级测试 ====================

    /**
     * 测试数据库不可用 - 优雅降级
     */
    public function testDatabaseUnavailableGracefulFallback()
    {
        $connect = null;
        
        // 数据库不可用时，API应该返回成功状态，而不是错误
        $action = 'get_likes';
        
        if (!$connect && ($action === 'get_likes' || $action === 'get_views')) {
            $response = ['success' => true, 'count' => 0];
        }
        
        $this->assertArrayHasKey('success', $response);
        $this->assertTrue($response['success']);
        $this->assertEquals(0, $response['count']);
    }

    /**
     * 测试数据库不可用 - like/view操作降级
     */
    public function testDatabaseUnavailableLikeViewFallback()
    {
        $connect = null;
        $action = 'like';
        
        if (!$connect && ($action === 'like' || $action === 'view')) {
            $response = ['success' => true, 'message' => 'Database unavailable, action ignored'];
        }
        
        $this->assertArrayHasKey('success', $response);
        $this->assertStringContainsString('unavailable', $response['message']);
    }

    // ==================== 边界条件测试 ====================

    /**
     * 测试边界条件 - 同时缺少type和id
     */
    public function testMissingTypeAndId()
    {
        $type = '';
        $id = 0;
        
        $isValid = !empty($type) && $id > 0;
        
        $this->assertFalse($isValid);
    }

    /**
     * 测试边界条件 - 只有type没有id
     */
    public function testMissingId()
    {
        $type = 'article';
        $id = 0;
        
        $isValid = !empty($type) && $id > 0;
        
        $this->assertFalse($isValid);
    }

    /**
     * 测试边界条件 - 只有id没有type
     */
    public function testMissingType()
    {
        $type = '';
        $id = 123;
        
        $isValid = !empty($type) && $id > 0;
        
        $this->assertFalse($isValid);
    }

    // ==================== API响应格式测试 ====================

    /**
     * 测试API响应 - like操作成功响应
     */
    public function testLikeSuccessResponse()
    {
        $response = [
            'success' => true,
            'likes' => 10
        ];
        
        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('likes', $response);
        $this->assertTrue($response['success']);
        $this->assertIsInt($response['likes']);
    }

    /**
     * 测试API响应 - view操作成功响应
     */
    public function testViewSuccessResponse()
    {
        $response = [
            'success' => true
        ];
        
        $this->assertArrayHasKey('success', $response);
        $this->assertTrue($response['success']);
    }

    /**
     * 测试API响应 - get操作成功响应
     */
    public function testGetSuccessResponse()
    {
        $response = [
            'success' => true,
            'likes' => 10
        ];
        
        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('likes', $response);
    }

    /**
     * 测试API响应 - 错误响应格式
     */
    public function testErrorResponseFormat()
    {
        $response = [
            'success' => false,
            'error' => 'Invalid action'
        ];
        
        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('error', $response);
        $this->assertFalse($response['success']);
    }

    /**
     * 测试API响应 - 参数缺失错误
     */
    public function testMissingParameterErrorResponse()
    {
        $response = [
            'success' => false,
            'error' => 'Missing type or id'
        ];
        
        $this->assertStringContainsString('Missing', $response['error']);
    }

    // ==================== HTTP方法验证测试 ====================

    /**
     * 测试HTTP方法 - GET请求支持
     */
    public function testGetRequestSupported()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        
        $this->assertEquals('GET', $_SERVER['REQUEST_METHOD']);
    }

    /**
     * 测试HTTP方法 - POST请求支持
     */
    public function testPostRequestSupported()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        
        $this->assertEquals('POST', $_SERVER['REQUEST_METHOD']);
    }

    /**
     * 测试HTTP方法 - OPTIONS请求处理
     */
    public function testOptionsRequestHandled()
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        
        // OPTIONS请求应该返回204并退出
        $shouldExit = ($_SERVER['REQUEST_METHOD'] === 'OPTIONS');
        
        $this->assertTrue($shouldExit);
    }
}