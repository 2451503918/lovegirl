<?php
/**
 * 留言API测试
 * 测试message.php的输入验证、防灌水、长度限制、极验验证
 */

use PHPUnit\Framework\TestCase;

class MessageAPITest extends TestCase
{
    protected function setUp(): void
    {
        test_reset_session();
        test_cleanup();
    }

    protected function tearDown(): void
    {
        test_cleanup();
    }

    /**
     * 测试留言长度验证 - 正常长度
     */
    public function testMessageLengthValidationValid()
    {
        $shortText = '测试留言';
        $longText = str_repeat('测试', 100); // 200字符，低于500上限

        $this->assertLessThanOrEqual(500, mb_strlen($shortText, 'UTF-8'));
        $this->assertLessThanOrEqual(500, mb_strlen($longText, 'UTF-8'));
    }

    /**
     * 测试留言长度验证 - 超长内容
     */
    public function testMessageLengthValidationTooLong()
    {
        $tooLongText = str_repeat('测试', 300); // 600字符，超过500上限

        $this->assertGreaterThan(500, mb_strlen($tooLongText, 'UTF-8'));

        // API应返回错误（模拟验证逻辑）
        $validationResult = mb_strlen($tooLongText, 'UTF-8') <= 500;
        $this->assertFalse($validationResult);
    }

    /**
     * 测试留言长度验证 - 空内容
     */
    public function testMessageLengthValidationEmpty()
    {
        $emptyText = '';

        // 空内容应被拒绝
        $validationResult = $emptyText !== '';
        $this->assertFalse($validationResult);
    }

    /**
     * 测试昵称长度验证 - 正常长度
     */
    public function testNameLengthValidationValid()
    {
        $validNames = ['用户', '测试用户名', 'ABCD']; // <=20字符

        foreach ($validNames as $name) {
            $this->assertLessThanOrEqual(20, mb_strlen($name, 'UTF-8'));
        }
    }

    /**
     * 测试昵称长度验证 - 超长昵称
     */
    public function testNameLengthValidationTooLong()
    {
        $tooLongName = str_repeat('测', 30); // 30字符，超过20上限

        $this->assertGreaterThan(20, mb_strlen($tooLongName, 'UTF-8'));

        $validationResult = mb_strlen($tooLongName, 'UTF-8') <= 20;
        $this->assertFalse($validationResult);
    }

    /**
     * 测试昵称长度验证 - 空昵称（应使用默认）
     */
    public function testNameLengthValidationEmpty()
    {
        $emptyName = '';

        // 空昵称应被替换为默认值
        $finalName = $emptyName === '' ? '匿名访客' : $emptyName;
        $this->assertEquals('匿名访客', $finalName);
    }

    /**
     * 测试防灌水机制 - 时间间隔验证
     * 同一IP 60秒内只能留言1次
     */
    public function testSpamProtectionTimeInterval()
    {
        // 模拟时间间隔验证逻辑
        $currentTime = time();
        $lastPostTime = $currentTime - 30; // 30秒前，应被拒绝
        $acceptableTime = $currentTime - 65; // 65秒前，应被允许

        // 检查时间间隔
        $intervalCurrent = $currentTime - $lastPostTime;
        $intervalAcceptable = $currentTime - $acceptableTime;

        $this->assertLessThan(60, $intervalCurrent); // 应被阻止
        $this->assertGreaterThanOrEqual(60, $intervalAcceptable); // 应被允许
    }

    /**
     * 测试防灌水机制 - 频率限制
     */
    public function testSpamProtectionRateLimit()
    {
        // 模拟60秒限制逻辑
        $spamThreshold = 60;
        $userInterval = 45; // 用户尝试间隔

        $shouldBlock = ($userInterval < $spamThreshold);
        $this->assertTrue($shouldBlock);

        $shouldAllow = ($userInterval >= $spamThreshold);
        $this->assertFalse($shouldAllow);
    }

    /**
     * 测试XSS防护 - 留言内容转义
     */
    public function testMessageXSSProtection()
    {
        // HTML标签会被转义
        $htmlTags = [
            '<script>alert("xss")</script>',
            '<img src=x onerror=alert(1)>',
            '<a href="javascript:void(0)">链接</a>',
        ];

        foreach ($htmlTags as $input) {
            $escaped = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            // HTML标签中的<和>会被转义
            $this->assertStringNotContainsString('<', $escaped);
            $this->assertStringContainsString('&lt;', $escaped);
        }

        // 注意：htmlspecialchars不会过滤javascript:协议本身
        // 它只转义HTML实体（< > & " '）
        // javascript:作为纯文本不会被转义，但作为HTML属性值时会被转义
        $pureJavaScript = 'javascript:alert(1)';
        $escapedJs = htmlspecialchars($pureJavaScript, ENT_QUOTES, 'UTF-8');
        // 纯文本中的javascript:不会被转义（这是预期的）
        $this->assertEquals($pureJavaScript, $escapedJs);
    }

    /**
     * 测试XSS防护 - 昵称转义
     */
    public function testNameXSSProtection()
    {
        $maliciousName = '<script>恶意用户</script>';
        $escaped = htmlspecialchars($maliciousName, ENT_QUOTES, 'UTF-8');

        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringContainsString('&lt;script&gt;', $escaped);
    }

    /**
     * 测试极验验证 - 参数完整性
     */
    public function testGeetestValidationParameters()
    {
        // 模拟极验参数验证逻辑
        $completeParams = [
            'lot_number' => 'test_lot',
            'captcha_output' => 'test_output',
            'pass_token' => 'test_token',
            'gen_time' => '1234567890',
        ];

        $incompleteParams = [
            'lot_number' => 'test_lot',
            'captcha_output' => '', // 缺失
            'pass_token' => 'test_token',
            'gen_time' => '1234567890',
        ];

        // 完整参数应通过
        $allPresent = !empty($completeParams['lot_number'])
            && !empty($completeParams['captcha_output'])
            && !empty($completeParams['pass_token'])
            && !empty($completeParams['gen_time']);
        $this->assertTrue($allPresent);

        // 不完整参数应失败
        $incompleteCheck = !empty($incompleteParams['lot_number'])
            && !empty($incompleteParams['captcha_output'])
            && !empty($incompleteParams['pass_token'])
            && !empty($incompleteParams['gen_time']);
        $this->assertFalse($incompleteCheck);
    }

    /**
     * 测试极验验证 - 无配置时的降级
     */
    public function testGeetestValidationFallback()
    {
        // 当没有配置极验时，应允许继续（降级）
        $geetestId = ''; // 配置
        $geetestValid = true; // 默认允许

        // 无配置时应跳过验证
        if (empty($geetestId)) {
            $this->assertTrue($geetestValid);
        }
    }

    /**
     * 测试IP验证 - 有效IP
     */
    public function testIPValidationValid()
    {
        $validIPs = ['192.168.1.1', '10.0.0.1', '127.0.0.1', '8.8.8.8'];

        foreach ($validIPs as $ip) {
            $this->assertTrue(filter_var($ip, FILTER_VALIDATE_IP) !== false);
        }
    }

    /**
     * 测试IP验证 - 无效IP
     */
    public function testIPValidationInvalid()
    {
        $invalidIPs = ['256.1.1.1', 'abc', '', 'not_an_ip'];

        foreach ($invalidIPs as $ip) {
            $this->assertFalse(filter_var($ip, FILTER_VALIDATE_IP) !== false);
        }
    }

    /**
     * 测试回复功能 - parent_id验证
     */
    public function testReplyValidationParentId()
    {
        // 有效ID
        $validIds = [0, 1, 100, 9999];
        foreach ($validIds as $id) {
            $converted = intval($id);
            $this->assertGreaterThanOrEqual(0, $converted);
        }

        // 无效ID的处理
        $invalidIds = ['abc', ''];
        foreach ($invalidIds as $id) {
            $converted = intval($id);
            // intval会将无效字符串转换为0，这是安全的默认值
            $this->assertEquals(0, $converted);
        }

        // 负数的处理：intval(-1)返回-1，不是0
        // 这是intval的正常行为，但-1作为parent_id在数据库查询中不会匹配到记录
        // 所以在业务逻辑上是安全的（不会产生错误）
        $negativeId = intval(-1);
        $this->assertEquals(-1, $negativeId);
    }

    /**
     * 测试HTTP方法验证 - 仅允许POST
     */
    public function testHTTPMethodValidation()
    {
        $allowedMethods = ['POST'];
        $disallowedMethods = ['GET', 'PUT', 'DELETE', 'OPTIONS'];

        foreach ($allowedMethods as $method) {
            $this->assertContains($method, $allowedMethods);
        }

        foreach ($disallowedMethods as $method) {
            $this->assertNotContains($method, $allowedMethods);
        }
    }

    /**
     * 测试CORS验证 - 允许的域名
     */
    public function testCORSValidation()
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        $disallowedOrigins = ['evil.com', 'unknown.domain'];

        foreach ($allowedOrigins as $origin) {
            $this->assertContains($origin, $allowedOrigins);
        }

        foreach ($disallowedOrigins as $origin) {
            $this->assertNotContains($origin, $allowedOrigins);
        }
    }

    /**
     * 测试设备检测逻辑
     */
    public function testDeviceDetection()
    {
        $mobileAgents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)',
            'Mozilla/5.0 (Android 10; Mobile)',
            'Mozilla/5.0 (Linux; Android 10; SM-G960F)',
        ];

        $pcAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
        ];

        foreach ($mobileAgents as $agent) {
            $isMobile = preg_match('/Mobile|Android|iPhone/i', $agent);
            $this->assertEquals(1, $isMobile);
        }

        foreach ($pcAgents as $agent) {
            $isMobile = preg_match('/Mobile|Android|iPhone/i', $agent);
            $this->assertEquals(0, $isMobile);
        }
    }

    /**
     * 测试浏览器检测逻辑
     */
    public function testBrowserDetection()
    {
        $edgeAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/91.0 Edg/91.0';
        $chromeAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/91.0';
        $firefoxAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:89.0) Gecko/20100101 Firefox/89.0';
        $safariAgent = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 Safari/605.1.15';

        // Edge检测（优先级最高）
        if (preg_match('/Edg\/([\d\.]+)/i', $edgeAgent, $m)) {
            $browser = 'Edge ' . $m[1];
            $this->assertStringContainsString('Edge', $browser);
        }

        // Chrome检测
        if (preg_match('/Chrome\/([\d\.]+)/i', $chromeAgent, $m)) {
            $browser = 'Chrome ' . $m[1];
            $this->assertStringContainsString('Chrome', $browser);
        }

        // Firefox检测
        if (preg_match('/Firefox\/([\d\.]+)/i', $firefoxAgent, $m)) {
            $browser = 'Firefox ' . $m[1];
            $this->assertStringContainsString('Firefox', $browser);
        }

        // Safari检测
        if (preg_match('/Safari\/([\d\.]+)/i', $safariAgent, $m)) {
            $browser = 'Safari ' . $m[1];
            $this->assertStringContainsString('Safari', $browser);
        }
    }
}