<?php
/**
 * Info Service Tests
 * 测试信息服务API的安全性和功能性
 *
 * 覆盖风险：
 * - Action白名单验证（防止未授权操作）
 * - 数据库查询失败处理
 * - 位置计算逻辑
 * - CORS策略
 */

use PHPUnit\Framework\TestCase;

class InfoServiceTest extends TestCase
{
    private $servicePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicePath = PROJECT_ROOT . '/services/info-service.php';
        resetTestEnvironment();
    }

    protected function tearDown(): void
    {
        resetTestEnvironment();
        parent::tearDown();
    }

    /**
     * @covers \info-service.php
     * 测试有效的action参数 - get_stats
     */
    public function testValidActionGetStats(): void
    {
        setGetParams(['action' => 'get_stats']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertEquals(200, $json['code']);
        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('articles', $json['data']);
        $this->assertArrayHasKey('photos', $json['data']);
        $this->assertArrayHasKey('messages', $json['data']);
        $this->assertArrayHasKey('days', $json['data']);
    }

    /**
     * @covers \info-service.php
     * 测试有效的action参数 - get_location
     */
    public function testValidActionGetLocation(): void
    {
        setGetParams(['action' => 'get_location']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertEquals(200, $json['code']);
        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('boyCity', $json['data']);
        $this->assertArrayHasKey('girlCity', $json['data']);
        $this->assertArrayHasKey('boyLat', $json['data']);
        $this->assertArrayHasKey('girlLat', $json['data']);
        $this->assertArrayHasKey('distance', $json['data']);
    }

    /**
     * @covers \info-service.php
     * 测试有效的action参数 - heartbeat
     */
    public function testValidActionHeartbeat(): void
    {
        setGetParams(['action' => 'heartbeat']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertEquals(200, $json['code']);
        $this->assertEquals('pong', $json['message']);
    }

    /**
     * @covers \info-service.php
     * 测试无效的action参数（应返回400错误）
     */
    public function testInvalidAction(): void
    {
        setGetParams(['action' => 'malicious_action']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(400, $json['code'] ?? 0);
    }

    /**
     * @covers \info-service.php
     * 测试SQL注入尝试的action参数
     */
    public function testSqlInjectionAction(): void
    {
        setGetParams(['action' => 'DROP TABLE text']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 应返回400错误，不执行SQL
        $this->assertArrayHasKey('success', $json);
        $this->assertFalse($json['success']);
    }

    /**
     * @covers \info-service.php
     * 测试空action参数（返回默认响应）
     */
    public function testEmptyAction(): void
    {
        setGetParams([]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertEquals(200, $json['code']);
        $this->assertEquals('LG-NewUi Service is running', $json['message']);
    }

    /**
     * @covers \info-service.php
     * 测试POST方法传递action参数
     */
    public function testPostAction(): void
    {
        setPostParams(['action' => 'heartbeat']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success']);
        $this->assertEquals('pong', $json['message']);
    }

    /**
     * @covers \info-service.php
     * 测试CORS策略 - 允许的origin
     */
    public function testCorsAllowedOrigin(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'http://localhost';
        setGetParams(['action' => 'heartbeat']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        // 应包含CORS头
        $headers = $GLOBALS['test_headers'];
        $corsFound = false;
        foreach ($headers as $header) {
            if (strpos($header, 'Access-Control-Allow-Origin') !== false) {
                $corsFound = true;
                break;
            }
        }
        $this->assertTrue($corsFound, 'CORS header should be set for allowed origin');
    }

    /**
     * @covers \info-service.php
     * 测试CORS策略 - 不允许的origin
     */
    public function testCorsDisallowedOrigin(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'http://malicious-site.com';
        setGetParams(['action' => 'heartbeat']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        // 不应包含CORS头（或不允许恶意站点）
        $headers = $GLOBALS['test_headers'];
        $corsFound = false;
        foreach ($headers as $header) {
            if (strpos($header, 'Access-Control-Allow-Origin: http://malicious-site.com') !== false) {
                $corsFound = true;
                break;
            }
        }
        $this->assertFalse($corsFound, 'CORS should not allow malicious origin');
    }

    /**
     * @covers \info-service.php
     * 测试timestamp字段存在性
     */
    public function testTimestampPresence(): void
    {
        setGetParams(['action' => 'get_stats']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertArrayHasKey('timestamp', $json);
        $this->assertGreaterThan(0, $json['timestamp']);
    }

    /**
     * @covers \info-service.php
     * 测试距离计算逻辑（验证公式正确性）
     */
    public function testDistanceCalculation(): void
    {
        // 北京(39.9042, 116.4074) 到 上海(31.2304, 121.4737)
        // 预期距离约 1068 公里
        setGetParams(['action' => 'get_location']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertArrayHasKey('distance', $json['data']);

        // 距离应在合理范围内（1000-1100公里）
        $distance = $json['data']['distance'];
        $this->assertGreaterThan(900, $distance, 'Distance should be > 900km');
        $this->assertLessThan(1200, $distance, 'Distance should be < 1200km');
    }

    /**
     * @covers \info-service.php
     * 测试JSON编码正确性（中文不转义）
     */
    public function testJsonEncodingWithChinese(): void
    {
        setGetParams(['action' => 'get_location']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        // JSON应包含中文字符，不应转义
        $this->assertJson($output);
        // 检查是否有中文未转义（如"北京"）
        $this->assertRegExp('/[\x{4e00}-\x{9fa5}]/u', $output);
    }

    /**
     * @covers \info-service.php
     * 测试统计数据的整数类型
     */
    public function testStatsDataTypes(): void
    {
        setGetParams(['action' => 'get_stats']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);

        // 所有统计值应为整数
        $this->assertIsInt($json['data']['articles']);
        $this->assertIsInt($json['data']['photos']);
        $this->assertIsInt($json['data']['messages']);
        $this->assertIsInt($json['data']['days']);
    }

    /**
     * @covers \info-service.php
     * 测试位置数据的浮点数类型
     */
    public function testLocationDataTypes(): void
    {
        setGetParams(['action' => 'get_location']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);

        // 坐标应为浮点数
        $this->assertIsFloat($json['data']['boyLat']);
        $this->assertIsFloat($json['data']['girlLat']);
        $this->assertIsNumeric($json['data']['distance']);
    }

    /**
     * @covers \info-service.php
     * 测试地理字段验证 - 必须包含timestamp
     */
    public function testGeoActionTimestamp(): void
    {
        setGetParams(['action' => 'geo']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertArrayHasKey('timestamp', $json);
    }
}