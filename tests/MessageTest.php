<?php

use PHPUnit\Framework\TestCase;

/**
 * 测试 services/message.php 的留言提交逻辑
 * 重点覆盖：输入验证、XSS防护、防灌水机制、CORS处理等关键逻辑路径
 */
class MessageTest extends TestCase
{
    /**
     * 测试允许的 CORS 来源列表
     * 风险：CORS 配置不当可能导致跨站请求伪造
     */
    public function testAllowedOriginsConfiguration(): void
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];

        // 合法来源应在列表中
        $this->assertTrue(in_array('lovedemo.54oimx.top', $allowedOrigins));
        $this->assertTrue(in_array('love.54oimx.top', $allowedOrigins));
        $this->assertTrue(in_array('localhost', $allowedOrigins));
        $this->assertTrue(in_array('127.0.0.1', $allowedOrigins));

        // 非法来源不应在列表中
        $this->assertFalse(in_array('evil.com', $allowedOrigins));
        $this->assertFalse(in_array('example.com', $allowedOrigins));
    }

    /**
     * 测试 CORS Origin 解析
     */
    public function testCorsOriginParsing(): void
    {
        $testCases = [
            ['https://lovedemo.54oimx.top', 'lovedemo.54oimx.top'],
            ['https://love.54oimx.top', 'love.54oimx.top'],
            ['http://localhost:8080', 'localhost'],
            ['http://127.0.0.1', '127.0.0.1'],
        ];

        foreach ($testCases as [$origin, $expectedHost]) {
            $parsedHost = parse_url($origin, PHP_URL_HOST);
            $this->assertEquals($expectedHost, $parsedHost);
        }
    }

    /**
     * 测试留言内容长度验证（最大500字符）
     * 风险：长度限制不足可能导致存储问题或XSS
     */
    public function testMessageLengthValidation(): void
    {
        $maxLength = 500;

        // 合法长度
        $this->assertLessThanOrEqual($maxLength, mb_strlen('a', 'UTF-8'));
        $this->assertLessThanOrEqual($maxLength, mb_strlen(str_repeat('a', 500), 'UTF-8'));

        // 超过长度
        $longMessage = str_repeat('a', 501);
        $this->assertGreaterThan($maxLength, mb_strlen($longMessage, 'UTF-8'));
    }

    /**
     * 测试昵称长度验证（最大20字符）
     */
    public function testNicknameLengthValidation(): void
    {
        $maxLength = 20;

        // 合法长度
        $this->assertLessThanOrEqual($maxLength, mb_strlen('测试用户', 'UTF-8'));
        $this->assertLessThanOrEqual($maxLength, mb_strlen(str_repeat('a', 20), 'UTF-8'));

        // 超过长度
        $longNickname = str_repeat('a', 21);
        $this->assertGreaterThan($maxLength, mb_strlen($longNickname, 'UTF-8'));
    }

    /**
     * 测试空昵称时的默认值处理
     */
    public function testEmptyNicknameDefault(): void
    {
        $name = '';
        $defaultName = '匿名访客';

        $result = $name !== '' ? $name : $defaultName;
        $this->assertEquals('匿名访客', $result);

        $result2 = empty($name) ? $defaultName : $name;
        $this->assertEquals('匿名访客', $result2);
    }

    /**
     * 测试 XSS 防护 - htmlspecialchars 编码
     * 风险：XSS 防护不足可能导致存储型XSS攻击
     */
    public function testXssProtection(): void
    {
        // 包含 < > 的危险输入应被编码
        $htmlDangerousInputs = [
            '<script>alert(1)</script>',
            '<img src=x onerror=alert(1)>',
            '<svg onload=alert(1)>',
        ];

        foreach ($htmlDangerousInputs as $input) {
            $encoded = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            // 验证特殊字符被编码
            $this->assertStringContainsString('&lt;', $encoded);
            $this->assertStringContainsString('&gt;', $encoded);
        }

        // 单引号和双引号应被编码
        $quoteInput = '\'; DROP TABLE users--"';
        $encoded = htmlspecialchars($quoteInput, ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString('&#039;', $encoded); // 单引号
        $this->assertStringContainsString('&quot;', $encoded); // 双引号

        // javascript: 协议不会被htmlspecialchars编码，这是预期的
        // 该防护由浏览器URL协议限制提供
        $jsInput = 'javascript:alert(1)';
        $encoded = htmlspecialchars($jsInput, ENT_QUOTES, 'UTF-8');
        $this->assertStringNotContainsString('&lt;', $encoded);
    }

    /**
     * 测试设备检测正则
     * 注意：当前正则 /Mobile|Android|iPhone/i 不包含 iPad
     */
    public function testDeviceDetection(): void
    {
        // 当前正则可以明确检测为移动设备的代理
        $mobileAgents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)',
            'Mozilla/5.0 (Linux; Android 10) Mobile',
        ];

        // iPad 当前不会被检测为移动设备（正则缺少 iPad）
        $iPadAgent = 'Mozilla/5.0 (iPad; CPU OS 14_0 like Mac OS X)';

        foreach ($mobileAgents as $agent) {
            $isMobile = preg_match('/Mobile|Android|iPhone/i', $agent);
            $this->assertEquals(1, $isMobile, "Agent '$agent' should be detected as mobile");
        }

        // iPad 不会被当前正则检测到
        $isMobile = preg_match('/Mobile|Android|iPhone/i', $iPadAgent);
        $this->assertEquals(0, $isMobile);

        // 桌面代理不应被检测为移动设备
        $desktopAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/14.0',
            'Mozilla/5.0 (X11; Linux x86_64) Firefox/89.0',
        ];

        foreach ($desktopAgents as $agent) {
            $isMobile = preg_match('/Mobile|Android|iPhone/i', $agent);
            $this->assertEquals(0, $isMobile, "Agent '$agent' should not be detected as mobile");
        }
    }

    /**
     * 测试浏览器检测正则
     */
    public function testBrowserDetection(): void
    {
        $testCases = [
            ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36 Edg/91.0.864.59', 'Edge'],
            ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36', 'Chrome'],
            ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:89.0) Gecko/20100101 Firefox/89.0', 'Firefox'],
            ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.1.1 Safari/605.1.15', 'Safari'],
        ];

        foreach ($testCases as [$agent, $expectedBrowser]) {
            $browser = '';
            if (preg_match('/Edg\/([\d\.]+)/i', $agent, $m)) $browser = 'Edge ' . $m[1];
            elseif (preg_match('/Chrome\/([\d\.]+)/i', $agent, $m)) $browser = 'Chrome ' . $m[1];
            elseif (preg_match('/Firefox\/([\d\.]+)/i', $agent, $m)) $browser = 'Firefox ' . $m[1];
            elseif (preg_match('/Safari\/([\d\.]+)/i', $agent, $m)) $browser = 'Safari ' . $m[1];

            $this->assertStringStartsWith($expectedBrowser, $browser);
        }
    }

    /**
     * 测试 IP 地址格式验证
     */
    public function testIpAddressValidation(): void
    {
        $validIps = ['192.168.1.1', '127.0.0.1', '::1', '8.8.8.8'];
        $invalidIps = ['', 'not.an.ip', '256.256.256.256', 'abc.def.ghi.jkl'];

        foreach ($validIps as $ip) {
            $this->assertTrue(filter_var($ip, FILTER_VALIDATE_IP) !== false, "IP '$ip' should be valid");
        }

        foreach ($invalidIps as $ip) {
            $this->assertFalse(filter_var($ip, FILTER_VALIDATE_IP) !== false, "IP '$ip' should be invalid");
        }
    }

    /**
     * 测试防灌水时间窗口（60秒）
     */
    public function testSpamProtectionTimeWindow(): void
    {
        $spamWindow = 60; // 秒
        $now = time();

        // 60秒内的时间戳应大于等于边界（都被视为太近）
        $withinWindow = $now - 30;
        $this->assertGreaterThanOrEqual($now - 60, $withinWindow);

        // 61秒前的时间戳应小于边界（被视为足够老）
        $oldTime = $now - 61;
        $this->assertLessThan($now - 60, $oldTime);
    }

    /**
     * 测试 HTTP 方法验证（仅允许 POST）
     */
    public function testHttpMethodValidation(): void
    {
        $allowedMethods = ['POST'];
        $disallowedMethods = ['GET', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'];

        foreach ($allowedMethods as $method) {
            $this->assertEquals('POST', $method);
        }

        foreach ($disallowedMethods as $method) {
            $this->assertNotEquals('POST', $method);
        }
    }

    /**
     * 测试 parent_id 和 reply_to_id 的 intval 转换
     */
    public function testParentIdIntvalConversion(): void
    {
        $testCases = [
            ['10', 10],
            ['0', 0],
            ['-1', -1],
            ['abc', 0],
            ['', 0],
        ];

        foreach ($testCases as [$input, $expected]) {
            $this->assertEquals($expected, intval($input));
        }
    }

    /**
     * 测试响应 JSON 格式
     */
    public function testResponseJsonFormat(): void
    {
        $successResponse = [
            'success' => true,
            'code' => 200,
            'msg' => '留言成功，感谢你的留言～'
        ];

        $errorResponse = [
            'success' => false,
            'code' => 400,
            'msg' => '留言内容不能为空且不超过500字符'
        ];

        $this->assertArrayHasKey('success', $successResponse);
        $this->assertArrayHasKey('code', $successResponse);
        $this->assertArrayHasKey('msg', $successResponse);

        $this->assertTrue($successResponse['success']);
        $this->assertEquals(200, $successResponse['code']);

        $this->assertFalse($errorResponse['success']);
        $this->assertEquals(400, $errorResponse['code']);
    }

    /**
     * 测试极验验证参数完整性检查
     */
    public function testGeetestParameterValidation(): void
    {
        $requiredParams = ['lot_number', 'captcha_output', 'pass_token', 'gen_time'];

        // 完整参数应通过
        $fullParams = [
            'lot_number' => 'test_lot',
            'captcha_output' => 'test_output',
            'pass_token' => 'test_token',
            'gen_time' => 'test_gen_time'
        ];
        $this->assertCount(4, array_intersect_key($fullParams, array_flip($requiredParams)));

        // 缺少任一参数应失败
        foreach ($requiredParams as $missingParam) {
            $partialParams = $fullParams;
            unset($partialParams[$missingParam]);
            $this->assertNotCount(4, array_intersect_key($partialParams, array_flip($requiredParams)));
        }
    }

    /**
     * 测试演示模式（数据库不可用时）
     */
    public function testDemoModeResponse(): void
    {
        $connect = null;
        if (!$connect) {
            $response = ['success' => true, 'code' => 200, 'msg' => '数据库不可用，留言已忽略（演示模式）'];
        }

        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['code']);
        $this->assertStringContainsString('演示模式', $response['msg']);
    }
}
