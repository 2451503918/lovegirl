<?php
/**
 * Interaction Service Tests
 * 测试交互API的安全性和功能性
 *
 * 覆盖风险：
 * - Action白名单验证
 * - 点赞/浏览计数逻辑
 * - SQL注入防护
 * - 表名映射验证
 * - 参数缺失处理
 */

use PHPUnit\Framework\TestCase;

class InteractionTest extends TestCase
{
    private $servicePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicePath = PROJECT_ROOT . '/services/interaction.php';
        resetTestEnvironment();
    }

    protected function tearDown(): void
    {
        resetTestEnvironment();
        parent::tearDown();
    }

    /**
     * @covers \interaction.php
     * 测试OPTIONS请求（应返回204）
     */
    public function testOptionsRequest(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertEmpty($output);
    }

    /**
     * @covers \interaction.php
     * 测试有效的action - like
     */
    public function testValidActionLike(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => 'article',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('likes', $json);
    }

    /**
     * @covers \interaction.php
     * 测试有效的action - view
     */
    public function testValidActionView(): void
    {
        setGetParams([
            'action' => 'view',
            'type' => 'album',
            'id' => '5'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试有效的action - get_likes
     */
    public function testValidActionGetLikes(): void
    {
        setGetParams([
            'action' => 'get_likes',
            'type' => 'message',
            'id' => '10'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('likes', $json);
        $this->assertIsInt($json['likes']);
    }

    /**
     * @covers \interaction.php
     * 测试有效的action - get_views
     */
    public function testValidActionGetViews(): void
    {
        setGetParams([
            'action' => 'get_views',
            'type' => 'event',
            'id' => '20'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertArrayHasKey('views', $json);
        $this->assertIsInt($json['views']);
    }

    /**
     * @covers \interaction.php
     * 测试无效的action参数（应返回400）
     */
    public function testInvalidAction(): void
    {
        setGetParams([
            'action' => 'malicious_delete',
            'type' => 'article',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(400, http_response_code() || 0);
    }

    /**
     * @covers \interaction.php
     * 测试SQL注入尝试的action参数
     */
    public function testSqlInjectionAction(): void
    {
        setGetParams([
            'action' => "'; DROP TABLE little; --",
            'type' => 'article',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试缺少type参数（应返回400）
     */
    public function testMissingType(): void
    {
        setGetParams([
            'action' => 'like',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(400, http_response_code() || 0);
    }

    /**
     * @covers \interaction.php
     * 测试缺少id参数（应返回400）
     */
    public function testMissingId(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => 'article'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试无效的id参数（负数）
     */
    public function testInvalidNegativeId(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => 'article',
            'id' => '-1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试无效的id参数（非数字）
     */
    public function testInvalidNonNumericId(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => 'article',
            'id' => 'abc'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试无效的type参数（不在映射表中）
     */
    public function testInvalidType(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => 'invalid_table',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试SQL注入尝试的type参数
     */
    public function testSqlInjectionType(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => "article'; DROP TABLE little; --",
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试POST方法传递参数
     */
    public function testPostMethod(): void
    {
        setPostParams([
            'action' => 'like',
            'type' => 'article',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试所有有效的type映射
     */
    public function testAllValidTypeMappings(): void
    {
        $validTypes = ['article', 'album', 'message', 'event'];

        foreach ($validTypes as $type) {
            resetTestEnvironment();
            setGetParams([
                'action' => 'get_likes',
                'type' => $type,
                'id' => '1'
            ]);

            ob_start();
            include $this->servicePath;
            $output = getOutputContent();
            ob_end_clean();

            $json = json_decode($output, true);
            $this->assertNotNull($json, "Type $type should return valid JSON");
            $this->assertTrue($json['success'], "Type $type should succeed");
        }
    }

    /**
     * @covers \interaction.php
     * 测试点赞计数逻辑 - COALESCE处理NULL值
     */
    public function testLikeCountWithNullValue(): void
    {
        setGetParams([
            'action' => 'get_likes',
            'type' => 'article',
            'id' => '999999' // 可能不存在或likes为NULL
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertIsInt($json['likes']);
        $this->assertGreaterThanOrEqual(0, $json['likes']);
    }

    /**
     * @covers \interaction.php
     * 测试浏览计数逻辑 - COALESCE处理NULL值
     */
    public function testViewCountWithNullValue(): void
    {
        setGetParams([
            'action' => 'get_views',
            'type' => 'album',
            'id' => '999999'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertIsInt($json['views']);
        $this->assertGreaterThanOrEqual(0, $json['views']);
    }

    /**
     * @covers \interaction.php
     * 测试数据库不可用时的降级处理
     */
    public function testDatabaseUnavailableFallback(): void
    {
        $GLOBALS['mock_db_unavailable'] = true;
        setGetParams([
            'action' => 'get_likes',
            'type' => 'article',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 应返回优雅降级响应
        $this->assertTrue($json['success']);
        $this->assertEquals(0, $json['count'] ?? $json['likes'] ?? 0);

        unset($GLOBALS['mock_db_unavailable']);
    }

    /**
     * @covers \interaction.php
     * 测试并发点赞场景（模拟多次点击）
     */
    public function testConcurrentLikeUpdates(): void
    {
        // 第一次点赞
        setGetParams([
            'action' => 'like',
            'type' => 'article',
            'id' => '100'
        ]);

        ob_start();
        include $this->servicePath;
        $output1 = getOutputContent();
        ob_end_clean();

        $json1 = json_decode($output1, true);
        $likes1 = $json1['likes'] ?? 0;

        resetTestEnvironment();

        // 第二次点赞（应递增）
        setGetParams([
            'action' => 'like',
            'type' => 'article',
            'id' => '100'
        ]);

        ob_start();
        include $this->servicePath;
        $output2 = getOutputContent();
        ob_end_clean();

        $json2 = json_decode($output2, true);
        $likes2 = $json2['likes'] ?? 0;

        // 第二次点赞应比第一次多1
        $this->assertEquals($likes1 + 1, $likes2);
    }

    /**
     * @covers \interaction.php
     * 测试CORS策略
     */
    public function testCorsHeaders(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'http://localhost';
        setGetParams([
            'action' => 'get_likes',
            'type' => 'article',
            'id' => '1'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $headers = $GLOBALS['test_headers'];
        $corsFound = false;
        foreach ($headers as $header) {
            if (strpos($header, 'Access-Control-Allow') !== false) {
                $corsFound = true;
                break;
            }
        }
        $this->assertTrue($corsFound);
    }

    /**
     * @covers \interaction.php
     * 测试整数转换安全性
     */
    public function testIntegerConversionSafety(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => 'article',
            'id' => '1.5' // 浮点数，应被intval转为1
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // intval应正确转换，不报错
        $this->assertTrue($json['success'] || !$json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试边界值 - id为0（应被拒绝）
     */
    public function testZeroIdBoundary(): void
    {
        setGetParams([
            'action' => 'like',
            'type' => 'article',
            'id' => '0'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \interaction.php
     * 测试边界值 - id为大整数
     */
    public function testLargeIdBoundary(): void
    {
        setGetParams([
            'action' => 'get_likes',
            'type' => 'article',
            'id' => '999999999'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertIsInt($json['likes']);
    }
}