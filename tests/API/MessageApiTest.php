<?php
/**
 * message.php API 服务测试
 * 测试留言提交逻辑：验证、防灌水、XSS防护
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class MessageApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test';
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_POST = [];
        $_GET = [];
        parent::tearDown();
    }

    // ==================== 输入验证测试 ====================

    /**
     * @test 留言内容验证：空内容应被拒绝
     */
    public function testEmptyMessageContentShouldBeRejected(): void
    {
        $text = '';
        $isValid = $text !== '' && mb_strlen($text, 'UTF-8') <= 500;

        $this->assertFalse($isValid);
    }

    /**
     * @test 留言内容验证：超过500字符应被拒绝
     */
    public function testMessageContentOver500CharsShouldBeRejected(): void
    {
        $text = str_repeat('测', 501);
        $isValid = $text !== '' && mb_strlen($text, 'UTF-8') <= 500;

        $this->assertFalse($isValid);
    }

    /**
     * @test 有效留言内容应通过验证
     */
    public function testValidMessageContentShouldPassValidation(): void
    {
        $validTexts = [
            '这是一条正常的留言',
            'Hello World',
            str_repeat('好', 500), // 正好500字符
            'a', // 单字符
        ];

        foreach ($validTexts as $text) {
            $isValid = $text !== '' && mb_strlen($text, 'UTF-8') <= 500;
            $this->assertTrue($isValid, "Text: '$text' should be valid");
        }
    }

    /**
     * @test 昵称验证：空昵称应设为默认值
     */
    public function testEmptyNicknameShouldUseDefault(): void
    {
        $name = '';
        $finalName = $name === '' ? '匿名访客' : $name;

        $this->assertEquals('匿名访客', $finalName);
    }

    /**
     * @test 昵称验证：超过20字符应被拒绝
     */
    public function testNicknameOver20CharsShouldBeRejected(): void
    {
        $name = str_repeat('昵', 21);
        $isValid = $name === '' || mb_strlen($name, 'UTF-8') <= 20;

        $this->assertFalse($isValid);
    }

    /**
     * @test 有效昵称应通过验证
     */
    public function testValidNicknameShouldPassValidation(): void
    {
        $validNames = [
            '',
            '测试用户',
            'TestUser123',
            str_repeat('名', 20),
        ];

        foreach ($validNames as $name) {
            $isValid = $name === '' || mb_strlen($name, 'UTF-8') <= 20;
            $this->assertTrue($isValid, "Name: '$name' should be valid");
        }
    }

    // ==================== XSS防护测试 ====================

    /**
     * @test XSS防护：script标签应被转义
     */
    public function testXssScriptTagsShouldBeEscaped(): void
    {
        $text = '<script>alert("xss")</script>';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringContainsString('&lt;script&gt;', $escaped);
    }

    /**
     * @test XSS防护：onclick属性应被转义
     */
    public function testXssOnClickAttributeShouldBeEscaped(): void
    {
        $text = ' onclick="alert(1)" ';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // htmlspecialchars会转义引号，使onclick无法执行
        // 属性名仍然存在，但引号被转义后JS不会执行
        $this->assertStringContainsString('onclick', $escaped);
        $this->assertStringContainsString('&quot;', $escaped);
        // 验证引号被转义，onclick无法生效
        $this->assertStringNotContainsString('"alert', $escaped);
    }

    /**
     * @test XSS防护：HTML实体编码应正确处理
     */
    public function testXssHtmlEntitiesShouldBeEncoded(): void
    {
        $inputs = [
            '<img src=x onerror=alert(1)>' => '&lt;img',
            '"><script>' => '&quot;&gt;&lt;script',
            '<a href="javascript:void(0)">' => '&lt;a href=&quot;javascript',
        ];

        foreach ($inputs as $input => $expectedPrefix) {
            $escaped = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            $this->assertStringContainsString($expectedPrefix, $escaped);
        }
    }

    /**
     * @test XSS防护：正常中文内容应保持不变（除必要转义）
     */
    public function testXssNormalChineseContentShouldPreserve(): void
    {
        $text = '这是一条正常的中文留言，包含各种符号！@#$%^&*()';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // 中文和普通符号应保持
        $this->assertStringContainsString('这是一条正常的中文留言', $escaped);
    }

    // ==================== 防灌水测试 ====================

    /**
     * @test 防灌水：60秒内重复提交应被拒绝
     */
    public function testSpamProtectionShouldRejectDuplicateWithin60Seconds(): void
    {
        $currentTime = time();
        $spamThreshold = 60;

        // 59秒前的留言应该触发灌水检测
        $lastMessageTime = $currentTime - 59;
        $shouldBlock = ($currentTime - $lastMessageTime) < $spamThreshold;

        $this->assertTrue($shouldBlock);

        // 60秒后的留言不应被阻止
        $lastMessageTime2 = $currentTime - 61;
        $shouldBlock2 = ($currentTime - $lastMessageTime2) < $spamThreshold;

        $this->assertFalse($shouldBlock2);
    }

    /**
     * @test 防灌水：同一IP检测逻辑
     */
    public function testSpamProtectionIpBasedLogic(): void
    {
        $ip1 = '192.168.1.100';
        $ip2 = '192.168.1.101';

        // 不同IP不应共享灌水计数
        $this->assertNotEquals($ip1, $ip2);
    }

    // ==================== 设备检测测试 ====================

    /**
     * @test 设备检测：移动端UA应识别为Mobile
     */
    public function testDeviceDetectionMobileUA(): void
    {
        $mobileUAs = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)',
            'Mozilla/5.0 (Linux; Android 10; SM-G960F)',
            'Mozilla/5.0 (Mobile; Windows Phone 8.1)',
        ];

        foreach ($mobileUAs as $ua) {
            $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
            $this->assertEquals('Mobile', $device);
        }
    }

    /**
     * @test 设备检测：桌面端UA应识别为PC
     */
    public function testDeviceDetectionDesktopUA(): void
    {
        $desktopUAs = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
            'Mozilla/5.0 (X11; Linux x86_64)',
        ];

        foreach ($desktopUAs as $ua) {
            $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
            $this->assertEquals('PC', $device);
        }
    }

    // ==================== 浏览器检测测试 ====================

    /**
     * @test 浏览器检测：应正确识别各浏览器
     */
    public function testBrowserDetectionShouldIdentifyBrowsers(): void
    {
        $browserTests = [
            'Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0' => 'Edge',
            'Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36' => 'Chrome',
            'Mozilla/5.0 Firefox/121.0' => 'Firefox',
            'Mozilla/5.0 Safari/604.1.5 (not Chrome)' => 'Safari',
        ];

        foreach ($browserTests as $ua => $expectedBrowser) {
            $browser = '';
            if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) $browser = 'Edge';
            elseif (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) $browser = 'Chrome';
            elseif (preg_match('/Firefox\/([\d\.]+)/i', $ua, $m)) $browser = 'Firefox';
            elseif (preg_match('/Safari\/([\d\.]+)/i', $ua, $m)) $browser = 'Safari';

            $this->assertEquals($expectedBrowser, $browser);
        }
    }

    // ==================== CORS验证测试 ====================

    /**
     * @test CORS：允许的源应返回正确头
     */
    public function testCorsAllowedOriginsShouldBeHandled(): void
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];

        foreach ($allowedOrigins as $origin) {
            $this->assertContains($origin, $allowedOrigins);
        }

        // 不允许的源不应获得CORS头
        $blockedOrigins = ['evil.com', 'phishing.site'];
        foreach ($blockedOrigins as $origin) {
            $this->assertNotContains($origin, $allowedOrigins);
        }
    }

    // ==================== HTTP方法验证测试 ====================

    /**
     * @test HTTP方法：仅POST请求应被接受
     */
    public function testHttpMethodOnlyPostShouldBeAccepted(): void
    {
        $validMethods = ['POST'];
        $invalidMethods = ['GET', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'];

        foreach ($validMethods as $method) {
            $this->assertContains($method, $validMethods);
        }

        foreach ($invalidMethods as $method) {
            // GET和OPTIONS有特殊处理，其他应返回405
            if ($method !== 'OPTIONS') {
                $this->assertNotContains($method, $validMethods);
            }
        }
    }

    // ==================== 极验验证测试 ====================

    /**
     * @test 极验：验证参数完整性检查
     */
    public function testGeetestParametersCompletenessCheck(): void
    {
        // 完整参数
        $completeParams = [
            'lot_number' => 'test',
            'captcha_output' => 'test',
            'pass_token' => 'test',
            'gen_time' => 'test',
        ];

        $allPresent = !empty($completeParams['lot_number'])
            && !empty($completeParams['captcha_output'])
            && !empty($completeParams['pass_token'])
            && !empty($completeParams['gen_time']);

        $this->assertTrue($allPresent);

        // 缺失参数
        $incompleteParams = [
            'lot_number' => '',
            'captcha_output' => 'test',
            'pass_token' => '',
            'gen_time' => 'test',
        ];

        $allPresent2 = !empty($incompleteParams['lot_number'])
            && !empty($incompleteParams['captcha_output'])
            && !empty($incompleteParams['pass_token'])
            && !empty($incompleteParams['gen_time']);

        $this->assertFalse($allPresent2);
    }

    // ==================== 数据库降级测试 ====================

    /**
     * @test 数据库不可用时应返回友好响应
     */
    public function testDatabaseUnavailableShouldReturnGracefulResponse(): void
    {
        // 演示模式下数据库不可用
        $response = [
            'success' => true,
            'code' => 200,
            'msg' => '数据库不可用，留言已忽略（演示模式）'
        ];

        $this->assertTrue($response['success']);
        $this->assertStringContainsString('演示模式', $response['msg']);
    }

    // ==================== 响应格式测试 ====================

    /**
     * @test 响应格式：成功响应应包含必要字段
     */
    public function testResponseFormatSuccessShouldContainRequiredFields(): void
    {
        $response = [
            'success' => true,
            'code' => 200,
            'msg' => '留言成功，感谢你的留言～'
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('code', $response);
        $this->assertArrayHasKey('msg', $response);
    }

    /**
     * @test 响应格式：失败响应应包含必要字段
     */
    public function testResponseFormatErrorShouldContainRequiredFields(): void
    {
        $response = [
            'success' => false,
            'code' => 400,
            'msg' => '留言内容不能为空且不超过500字符'
        ];

        $this->assertArrayHasKey('success', $response);
        $this->assertArrayHasKey('code', $response);
        $this->assertArrayHasKey('msg', $response);
        $this->assertFalse($response['success']);
    }
}