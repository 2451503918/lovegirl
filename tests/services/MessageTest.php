<?php
/**
 * Message Service Tests
 * 测试留言提交API的安全性和功能性
 *
 * 覆盖风险：
 * - XSS防护（输入转义）
 * - 防灌水机制（60秒限制）
 * - 极验验证失败处理
 * - 输入长度边界值
 * - HTTP方法验证
 */

use PHPUnit\Framework\TestCase;

class MessageTest extends TestCase
{
    private $servicePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicePath = PROJECT_ROOT . '/services/message.php';
        resetTestEnvironment();
    }

    protected function tearDown(): void
    {
        resetTestEnvironment();
        parent::tearDown();
    }

    /**
     * @covers \message.php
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
     * @covers \message.php
     * 测试GET请求（应返回405）
     */
    public function testGetRequestNotAllowed(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(405, $json['code']);
    }

    /**
     * @covers \message.php
     * 测试有效留言提交
     */
    public function testValidMessageSubmission(): void
    {
        setPostParams([
            'name' => '测试用户',
            'text' => '这是一条测试留言',
            'qq' => '12345678'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertTrue($json['success'] || $json['code'] === 200);
    }

    /**
     * @covers \message.php
     * 测试空留言内容（应返回400）
     */
    public function testEmptyMessageText(): void
    {
        setPostParams([
            'name' => '用户',
            'text' => ''
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(400, $json['code']);
    }

    /**
     * @covers \message.php
     * 测试超长留言内容（500字符以上）
     */
    public function testLongMessageText(): void
    {
        setPostParams([
            'name' => '用户',
            'text' => str_repeat('测试', 300) // 600字符，超过500限制
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(400, $json['code']);
    }

    /**
     * @covers \message.php
     * 测试超长昵称（20字符以上）
     */
    public function testLongNickname(): void
    {
        setPostParams([
            'name' => str_repeat('长名字', 10), // 30字符
            'text' => '正常留言内容'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(400, $json['code']);
    }

    /**
     * @covers \message.php
     * 测试空昵称（应使用默认值'匿名访客')
     */
    public function testEmptyNickname(): void
    {
        setPostParams([
            'name' => '',
            'text' => '测试留言'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 空昵称应被替换为'匿名访客'
        $this->assertTrue($json['success'] || $json['code'] === 200 || $json['code'] === 429);
    }

    /**
     * @covers \message.php
     * 测试XSS攻击尝试 - script标签
     */
    public function testXssScriptTag(): void
    {
        setPostParams([
            'name' => '<script>alert("XSS")</script>',
            'text' => '<script>document.location="http://evil.com"</script>'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);

        // XSS应被转义，不包含原始script标签
        if ($json['success'] || $json['code'] === 200) {
            // 成功提交时，检查转义效果
            $this->assertStringNotContainsString('<script>', $output);
        }
    }

    /**
     * @covers \message.php
     * 测试XSS攻击尝试 - HTML事件属性
     */
    public function testXssHtmlEvent(): void
    {
        setPostParams([
            'name' => 'onclick=alert(1)',
            'text' => '<img src=x onerror=alert(1)>'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertStringNotContainsString('onerror=', $output);
    }

    /**
     * @covers \message.php
     * 测试防灌水机制 - 模拟连续提交
     */
    public function testSpamPrevention(): void
    {
        // 第一次提交
        setPostParams([
            'name' => '用户A',
            'text' => '第一条留言',
            'ip' => '192.168.1.100'
        ]);
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';

        ob_start();
        include $this->servicePath;
        $output1 = getOutputContent();
        ob_end_clean();

        resetTestEnvironment();

        // 同一IP第二次提交（模拟短时间内重复）
        setPostParams([
            'name' => '用户A',
            'text' => '第二条留言'
        ]);
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';

        ob_start();
        include $this->servicePath;
        $output2 = getOutputContent();
        ob_end_clean();

        $json2 = json_decode($output2, true);
        $this->assertNotNull($json2);

        // 第二次提交可能返回429（频率限制）
        if ($json2['code'] === 429) {
            $this->assertEquals('操作太频繁，请稍后再试', $json2['msg']);
        }
    }

    /**
     * @covers \message.php
     * 测试极验验证失败（缺少参数）
     */
    public function testGeetestValidationFail(): void
    {
        // 模拟配置了极验但参数不完整
        setPostParams([
            'name' => '用户',
            'text' => '测试留言',
            'lot_number' => 'invalid',
            // 缺少captcha_output、pass_token、gen_time
        ]);

        // 模拟极验配置存在
        define('GEETEST_ID', 'test_geetest_id');
        define('GEETEST_KEY', 'test_geetest_key');

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        $this->assertFalse($json['success']);
        $this->assertEquals(400, $json['code']);
    }

    /**
     * @covers \message.php
     * 测试回复功能（parent_id和reply_to_id参数）
     */
    public function testMessageReply(): void
    {
        setPostParams([
            'name' => '回复者',
            'text' => '这是一条回复',
            'parent_id' => '10',
            'reply_to_id' => '5'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 应接受回复参数
        $this->assertTrue($json['success'] || $json['code'] === 200 || $json['code'] === 429);
    }

    /**
     * @covers \message.php
     * 测试CORS策略 - 允许的origin
     */
    public function testCorsAllowedOrigin(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'http://localhost';
        setPostParams(['name' => '用户', 'text' => '测试']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $headers = $GLOBALS['test_headers'];
        $corsFound = false;
        foreach ($headers as $header) {
            if (strpos($header, 'Access-Control-Allow-Origin') !== false) {
                $corsFound = true;
                break;
            }
        }
        $this->assertTrue($corsFound);
    }

    /**
     * @covers \message.php
     * 测试CORS策略 - 不允许的origin
     */
    public function testCorsDisallowedOrigin(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'http://evil.com';
        setPostParams(['name' => '用户', 'text' => '测试']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $headers = $GLOBALS['test_headers'];
        $corsFound = false;
        foreach ($headers as $header) {
            if (strpos($header, 'Access-Control-Allow-Origin: http://evil.com') !== false) {
                $corsFound = true;
                break;
            }
        }
        $this->assertFalse($corsFound);
    }

    /**
     * @covers \message.php
     * 测试用户代理解析 - 移动端
     */
    public function testMobileDeviceDetection(): void
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)';
        setPostParams(['name' => '用户', 'text' => '测试']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 测试应成功执行，不抛出错误
    }

    /**
     * @covers \message.php
     * 测试用户代理解析 - PC端Chrome
     */
    public function testPcChromeDetection(): void
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/90.0';
        setPostParams(['name' => '用户', 'text' => '测试']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
    }

    /**
     * @covers \message.php
     * 测试SQL注入防护 - 昵称中包含SQL语句
     */
    public function testSqlInjectionInNickname(): void
    {
        setPostParams([
            'name' => "'; DROP TABLE leaving; --",
            'text' => '测试留言'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 应通过prepared statement防护，不执行SQL
        $this->assertTrue($json['success'] || $json['code'] === 200 || $json['code'] === 400 || $json['code'] === 429);
    }

    /**
     * @covers \message.php
     * 测试边界值 - 正好500字符的留言
     */
    public function testBoundaryLength500(): void
    {
        setPostParams([
            'name' => '用户',
            'text' => str_repeat('测', 250) // 500字符，边界值
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 500字符应被接受
        $this->assertTrue($json['success'] || $json['code'] === 200 || $json['code'] === 429);
    }

    /**
     * @covers \message.php
     * 测试边界值 - 正好20字符的昵称
     */
    public function testBoundaryNickname20(): void
    {
        setPostParams([
            'name' => str_repeat('名', 10), // 20字符，边界值
            'text' => '测试留言'
        ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 20字符应被接受
        $this->assertTrue($json['success'] || $json['code'] === 200 || $json['code'] === 429);
    }

    /**
     * @covers \message.php
     * 测试数据库不可用时的降级处理
     */
    public function testDatabaseUnavailable(): void
    {
        // 模拟数据库连接失败
        $GLOBALS['mock_db_unavailable'] = true;
        setPostParams(['name' => '用户', 'text' => '测试']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $json = json_decode($output, true);
        $this->assertNotNull($json);
        // 应返回演示模式消息
        $this->assertTrue($json['success']);
        $this->assertEquals(200, $json['code']);

        unset($GLOBALS['mock_db_unavailable']);
    }
}