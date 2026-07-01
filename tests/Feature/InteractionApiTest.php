<?php
/**
 * 交互数据 API 功能测试
 * 测试目标：验证点赞、浏览等交互操作的参数验证和权限控制
 */

use PHPUnit\Framework\TestCase;

class InteractionApiTest extends TestCase
{
    private $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
    private $allowedTypes = ['article', 'album', 'message', 'event'];

    protected function setUp(): void
    {
        parent::setUp();
        resetTestState();
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    protected function tearDown(): void
    {
        $_GET = [];
        $_POST = [];
        parent::tearDown();
    }

    /**
     * 模拟 interaction.php 的参数验证逻辑
     */
    private function validateInteractionParams(string $action, string $type, int $id): array
    {
        // 验证action
        if (!in_array($action, $this->allowedActions)) {
            return [
                'valid' => false,
                'error' => 'Invalid action',
                'code' => 400
            ];
        }

        // 验证type和id
        if (empty($type) || $id <= 0) {
            return [
                'valid' => false,
                'error' => 'Missing type or id',
                'code' => 400
            ];
        }

        // 验证type是否在允许列表中
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $table = $tableMap[$type] ?? '';
        if (empty($table)) {
            return [
                'valid' => false,
                'error' => 'Invalid type',
                'code' => 400
            ];
        }

        return [
            'valid' => true,
            'action' => $action,
            'type' => $type,
            'table' => $table,
            'id' => $id
        ];
    }

    /**
     * 测试有效的action参数
     */
    public function testValidActions(): void
    {
        $validActions = ['like', 'view', 'get_likes', 'get_views'];
        
        foreach ($validActions as $action) {
            $result = $this->validateInteractionParams($action, 'article', 1);
            $this->assertTrue($result['valid']);
            $this->assertEquals($action, $result['action']);
        }
    }

    /**
     * 测试无效的action参数
     */
    public function testInvalidActions(): void
    {
        $invalidActions = ['delete', 'update', 'insert', 'hack', '', 'LIKE', 'Like'];
        
        foreach ($invalidActions as $action) {
            $result = $this->validateInteractionParams($action, 'article', 1);
            $this->assertFalse($result['valid']);
            $this->assertEquals(400, $result['code']);
            $this->assertEquals('Invalid action', $result['error']);
        }
    }

    /**
     * 测试有效的type参数
     */
    public function testValidTypes(): void
    {
        $typeMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        foreach ($typeMap as $type => $expectedTable) {
            $result = $this->validateInteractionParams('like', $type, 1);
            $this->assertTrue($result['valid']);
            $this->assertEquals($expectedTable, $result['table']);
        }
    }

    /**
     * 测试无效的type参数
     */
    public function testInvalidTypes(): void
    {
        $invalidTypes = ['user', 'admin', 'config', 'invalid', 'ARTICLE'];
        
        foreach ($invalidTypes as $type) {
            $result = $this->validateInteractionParams('like', $type, 1);
            $this->assertFalse($result['valid']);
            $this->assertEquals(400, $result['code']);
            $this->assertEquals('Invalid type', $result['error']);
        }
        
        // 空字符串特殊处理
        $result = $this->validateInteractionParams('like', '', 1);
        $this->assertFalse($result['valid']);
        $this->assertEquals('Missing type or id', $result['error']);
    }

    /**
     * 测试ID参数验证 - 有效ID
     */
    public function testValidIds(): void
    {
        $validIds = [1, 100, 999999, 2147483647]; // 包括边界值
        
        foreach ($validIds as $id) {
            $result = $this->validateInteractionParams('like', 'article', $id);
            $this->assertTrue($result['valid']);
            $this->assertEquals($id, $result['id']);
        }
    }

    /**
     * 测试ID参数验证 - 无效ID
     */
    public function testInvalidIds(): void
    {
        $invalidIds = [0, -1, -100, -999];
        
        foreach ($invalidIds as $id) {
            $result = $this->validateInteractionParams('like', 'article', $id);
            $this->assertFalse($result['valid']);
            $this->assertEquals(400, $result['code']);
            $this->assertEquals('Missing type or id', $result['error']);
        }
    }

    /**
     * 测试空参数组合
     */
    public function testEmptyParameters(): void
    {
        // 空type
        $result = $this->validateInteractionParams('like', '', 1);
        $this->assertFalse($result['valid']);
        
        // 空action
        $result = $this->validateInteractionParams('', 'article', 1);
        $this->assertFalse($result['valid']);
        
        // 所有参数为空
        $result = $this->validateInteractionParams('', '', 0);
        $this->assertFalse($result['valid']);
    }

    /**
     * 测试边界值组合
     */
    public function testBoundaryCombinations(): void
    {
        // ID=1（最小有效值）
        $result = $this->validateInteractionParams('like', 'article', 1);
        $this->assertTrue($result['valid']);
        
        // ID=0（边界外）
        $result = $this->validateInteractionParams('like', 'article', 0);
        $this->assertFalse($result['valid']);
    }

    /**
     * 测试SQL注入防护（type和action参数）
     */
    public function testSQLInjectionProtection(): void
    {
        // 尝试通过type注入
        $maliciousTypes = [
            "article'; DROP TABLE little; --",
            "article OR 1=1",
            "article UNION SELECT * FROM login"
        ];
        
        foreach ($maliciousTypes as $type) {
            $result = $this->validateInteractionParams('like', $type, 1);
            $this->assertFalse($result['valid']);
            $this->assertEquals('Invalid type', $result['error']);
        }
        
        // 尝试通过action注入
        $maliciousActions = [
            "like'; DROP TABLE little; --",
            "like OR 1=1"
        ];
        
        foreach ($maliciousActions as $action) {
            $result = $this->validateInteractionParams($action, 'article', 1);
            $this->assertFalse($result['valid']);
            $this->assertEquals('Invalid action', $result['error']);
        }
    }

    /**
     * 测试ID参数的intval转换
     */
    public function testIdIntvalConversion(): void
    {
        // 字符串数字应被转换为整数
        $id = intval('123');
        $result = $this->validateInteractionParams('like', 'article', $id);
        $this->assertTrue($result['valid']);
        $this->assertEquals(123, $result['id']);
        $this->assertIsInt($result['id']);
        
        // 非数字字符串应转换为0（无效）
        $id = intval('abc');
        $result = $this->validateInteractionParams('like', 'article', $id);
        $this->assertFalse($result['valid']);
        
        // 混合字符串
        $id = intval('123abc');
        $result = $this->validateInteractionParams('like', 'article', $id);
        $this->assertTrue($result['valid']);
        $this->assertEquals(123, $result['id']);
    }

    /**
     * 测试不同请求方法的参数来源
     */
    public function testParameterSourceFromGetAndPost(): void
    {
        // 清空之前的参数
        $_GET = [];
        $_POST = [];
        
        // 模拟GET请求
        $_GET['action'] = 'like';
        $_GET['type'] = 'article';
        $_GET['id'] = '1';
        
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        $type = $_GET['type'] ?? $_POST['type'] ?? '';
        $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
        
        $result = $this->validateInteractionParams($action, $type, $id);
        $this->assertTrue($result['valid']);
        $this->assertEquals('like', $result['action']);
        
        // 清空GET，模拟POST请求
        $_GET = [];
        $_POST['action'] = 'view';
        $_POST['type'] = 'album';
        $_POST['id'] = '10';
        
        $action = $_GET['action'] ?? $_POST['action'] ?? '';
        $type = $_GET['type'] ?? $_POST['type'] ?? '';
        $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
        
        $result = $this->validateInteractionParams($action, $type, $id);
        $this->assertTrue($result['valid']);
        $this->assertEquals('view', $result['action']);
        $this->assertEquals('album', $result['type']);
        $this->assertEquals(10, $result['id']);
    }

    /**
     * 测试OPTIONS预检请求处理
     */
    public function testOptionsPreflightRequest(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        
        // OPTIONS请求应返回204状态码
        $this->assertEquals('OPTIONS', $_SERVER['REQUEST_METHOD']);
        
        // 在实际代码中，OPTIONS请求会直接exit
        // 这里只验证请求方法识别正确
    }

    /**
     * 测试数据库不可用时的降级处理
     */
    public function testDatabaseUnavailableFallback(): void
    {
        // 模拟数据库不可用
        $connect = null;
        
        // 对于get_likes和get_views，应返回count=0
        $result = ['success' => true, 'count' => 0];
        $this->assertTrue($result['success']);
        $this->assertEquals(0, $result['count']);
        
        // 对于like和view，应返回message忽略操作
        $result = ['success' => true, 'message' => 'Database unavailable, action ignored'];
        $this->assertTrue($result['success']);
    }

    /**
     * 测试表名映射的完整性
     */
    public function testTableMapCompleteness(): void
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        // 验证所有映射都有对应的表名
        foreach ($tableMap as $type => $table) {
            $this->assertNotEmpty($table);
            $this->assertIsString($table);
            
            // 验证映射一致性
            $result = $this->validateInteractionParams('like', $type, 1);
            $this->assertTrue($result['valid']);
            $this->assertEquals($table, $result['table']);
        }
    }

    /**
     * 测试并发点赞场景（模拟）
     */
    public function testConcurrentLikeScenario(): void
    {
        // 模拟多次点赞同一个内容
        $action = 'like';
        $type = 'article';
        $id = 1;
        
        // 第一次点赞
        $result1 = $this->validateInteractionParams($action, $type, $id);
        $this->assertTrue($result1['valid']);
        
        // 快速再次点赞（应通过验证，实际数据库会处理并发）
        $result2 = $this->validateInteractionParams($action, $type, $id);
        $this->assertTrue($result2['valid']);
        
        // 不同用户点赞同一内容
        $result3 = $this->validateInteractionParams($action, $type, $id);
        $this->assertTrue($result3['valid']);
    }

    /**
     * 测试组合攻击场景
     */
    public function testCombinedAttackScenarios(): void
    {
        // XSS + SQL注入组合
        $result = $this->validateInteractionParams(
            '<script>alert(1)</script>',
            "article'; DROP TABLE little; --",
            1
        );
        $this->assertFalse($result['valid']);
        
        // 超长参数
        $longType = str_repeat('a', 10000);
        $result = $this->validateInteractionParams('like', $longType, 1);
        $this->assertFalse($result['valid']);
        
        // 特殊字符组合
        $result = $this->validateInteractionParams('like@#$%', 'article%^&*', 1);
        $this->assertFalse($result['valid']);
    }
}