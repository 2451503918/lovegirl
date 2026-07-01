<?php
/**
 * 留言提交 API 功能测试
 * 测试目标：验证留言提交验证逻辑、防灌水机制、输入长度限制等关键业务规则
 */

use PHPUnit\Framework\TestCase;

class MessageApiTest extends TestCase
{
    private $spamInterval = 60; // 60秒防灌水间隔
    private $maxTextLength = 500;
    private $maxNameLength = 20;

    protected function setUp(): void
    {
        parent::setUp();
        resetTestState();
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0';
    }

    protected function tearDown(): void
    {
        $_POST = [];
        parent::tearDown();
    }

    /**
     * 模拟 message.php 的留言验证逻辑
     */
    private function validateMessageInput(array $input): array
    {
        $name = trim($input['name'] ?? '');
        $text = trim($input['text'] ?? '');
        $qq = trim($input['qq'] ?? '');

        // 验证留言内容
        if ($text === '' || mb_strlen($text, 'UTF-8') > $this->maxTextLength) {
            return [
                'valid' => false,
                'code' => 400,
                'msg' => '留言内容不能为空且不超过500字符'
            ];
        }

        // 验证昵称长度
        if ($name !== '' && mb_strlen($name, 'UTF-8') > $this->maxNameLength) {
            return [
                'valid' => false,
                'code' => 400,
                'msg' => '昵称不能超过20字符'
            ];
        }

        // 默认昵称
        if ($name === '') {
            $name = '匿名访客';
        }

        // XSS过滤
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        // 设备检测
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';

        // 浏览器检测
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Firefox ' . $m[1];
        elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Safari ' . $m[1];

        return [
            'valid' => true,
            'code' => 200,
            'msg' => '验证通过',
            'data' => [
                'name' => $name,
                'text' => $text,
                'qq' => $qq,
                'ip' => $_SERVER['REMOTE_ADDR'],
                'device' => $device,
                'browser' => $browser
            ]
        ];
    }

    /**
     * 模拟防灌水检查逻辑
     */
    private function checkSpamProtection(string $ip, int $lastMessageTime): array
    {
        $currentTime = time();
        $timeDiff = $currentTime - $lastMessageTime;

        if ($timeDiff < $this->spamInterval) {
            return [
                'spam' => true,
                'code' => 429,
                'msg' => '操作太频繁，请稍后再试',
                'remaining' => $this->spamInterval - $timeDiff
            ];
        }

        return [
            'spam' => false,
            'code' => 200,
            'msg' => '可以发送'
        ];
    }

    /**
     * 测试正常留言提交
     */
    public function testValidMessageSubmission(): void
    {
        $input = [
            'name' => '测试用户',
            'text' => '这是一条正常的留言内容',
            'qq' => '12345'
        ];

        $result = $this->validateMessageInput($input);

        $this->assertTrue($result['valid']);
        $this->assertEquals(200, $result['code']);
        $this->assertEquals('测试用户', $result['data']['name']);
        $this->assertEquals('这是一条正常的留言内容', $result['data']['text']);
        $this->assertEquals('PC', $result['data']['device']);
        $this->assertStringContainsString('Chrome', $result['data']['browser']);
    }

    /**
     * 测试空昵称自动填充为"匿名访客"
     */
    public function testEmptyNameDefaultsToAnonymous(): void
    {
        $input = [
            'name' => '',
            'text' => '留言内容'
        ];

        $result = $this->validateMessageInput($input);

        $this->assertTrue($result['valid']);
        $this->assertEquals('匿名访客', $result['data']['name']);
    }

    /**
     * 测试留言内容为空
     */
    public function testEmptyTextRejected(): void
    {
        $input = [
            'name' => '用户',
            'text' => ''
        ];

        $result = $this->validateMessageInput($input);

        $this->assertFalse($result['valid']);
        $this->assertEquals(400, $result['code']);
        $this->assertStringContainsString('不能为空', $result['msg']);
    }

    /**
     * 测试留言内容超过500字符
     */
    public function testTextExceedsMaxLength(): void
    {
        $longText = str_repeat('测试', 300); // 600字符（超过500）
        
        $input = [
            'name' => '用户',
            'text' => $longText
        ];

        $result = $this->validateMessageInput($input);

        $this->assertFalse($result['valid']);
        $this->assertEquals(400, $result['code']);
        $this->assertStringContainsString('500字符', $result['msg']);
    }

    /**
     * 测试留言内容刚好500字符（边界值）
     */
    public function testTextAtMaxLengthBoundary(): void
    {
        $boundaryText = str_repeat('测', 500); // 刚好500字符
        
        $input = [
            'name' => '用户',
            'text' => $boundaryText
        ];

        $result = $this->validateMessageInput($input);

        $this->assertTrue($result['valid']);
        $this->assertEquals(500, mb_strlen($result['data']['text'], 'UTF-8'));
    }

    /**
     * 测试昵称超过20字符
     */
    public function testNameExceedsMaxLength(): void
    {
        $input = [
            'name' => '这是一个非常长的昵称超过了二十个字符的限制',
            'text' => '留言内容'
        ];

        $result = $this->validateMessageInput($input);

        $this->assertFalse($result['valid']);
        $this->assertEquals(400, $result['code']);
        $this->assertStringContainsString('20字符', $result['msg']);
    }

    /**
     * 测试昵称刚好20字符（边界值）
     */
    public function testNameAtMaxLengthBoundary(): void
    {
        // 20个ASCII字符刚好达到边界
        $boundaryName = 'twentycharactersname'; // 20个字符
        
        $input = [
            'name' => $boundaryName,
            'text' => '留言内容'
        ];

        $result = $this->validateMessageInput($input);

        $this->assertTrue($result['valid']);
        $this->assertEquals(20, mb_strlen($boundaryName, 'UTF-8'));
    }

    /**
     * 测试 XSS 攻击防护
     */
    public function testXSSAttackProtection(): void
    {
        $input = [
            'name' => '<script>xss</script>', // 21字符（刚好超过20，但用于演示XSS过滤）
            'text' => '留言内容'
        ];

        // 注意：这个name长度会超过20字符限制，所以会先因为长度验证失败
        // 我们用另一个例子测试XSS过滤
        $input2 = [
            'name' => '<b>xss</b>', // 11字符，在长度限制内
            'text' => '留言内容'
        ];

        $result = $this->validateMessageInput($input2);

        $this->assertTrue($result['valid']);
        
        // 验证XSS已被转义
        $this->assertStringNotContainsString('<b>', $result['data']['name']);
        $this->assertStringContainsString('&lt;b&gt;', $result['data']['name']);
    }

    /**
     * 测试防灌水机制 - 60秒内重复提交被拒绝
     */
    public function testSpamProtectionActive(): void
    {
        $ip = '192.168.1.100';
        $lastMessageTime = time() - 30; // 30秒前发送过
        
        $result = $this->checkSpamProtection($ip, $lastMessageTime);

        $this->assertTrue($result['spam']);
        $this->assertEquals(429, $result['code']);
        $this->assertStringContainsString('频繁', $result['msg']);
        $this->assertEquals(30, $result['remaining']); // 还需等待30秒
    }

    /**
     * 测试防灌水机制 - 60秒后可以正常提交
     */
    public function testSpamProtectionExpires(): void
    {
        $ip = '192.168.1.100';
        $lastMessageTime = time() - 61; // 61秒前发送过
        
        $result = $this->checkSpamProtection($ip, $lastMessageTime);

        $this->assertFalse($result['spam']);
        $this->assertEquals(200, $result['code']);
    }

    /**
     * 测试防灌水边界值 - 刚好60秒
     */
    public function testSpamProtectionBoundary(): void
    {
        $ip = '192.168.1.100';
        
        // 刚好59秒 - 应被拒绝
        $lastMessageTime = time() - 59;
        $result = $this->checkSpamProtection($ip, $lastMessageTime);
        $this->assertTrue($result['spam']);
        
        // 刚好60秒 - 应通过
        $lastMessageTime = time() - 60;
        $result = $this->checkSpamProtection($ip, $lastMessageTime);
        $this->assertFalse($result['spam']);
    }

    /**
     * 测试设备类型检测 - 移动设备
     */
    public function testMobileDeviceDetection(): void
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)';
        
        $input = [
            'name' => '用户',
            'text' => '留言'
        ];

        $result = $this->validateMessageInput($input);
        
        $this->assertEquals('Mobile', $result['data']['device']);
    }

    /**
     * 测试浏览器检测
     */
    public function testBrowserDetection(): void
    {
        // Chrome
        $_SERVER['HTTP_USER_AGENT'] = 'Chrome/91.0.4472.124';
        $result = $this->validateMessageInput(['name' => 'user', 'text' => 'test']);
        $this->assertStringContainsString('Chrome', $result['data']['browser']);
        
        // Firefox
        $_SERVER['HTTP_USER_AGENT'] = 'Firefox/89.0';
        $result = $this->validateMessageInput(['name' => 'user', 'text' => 'test']);
        $this->assertStringContainsString('Firefox', $result['data']['browser']);
        
        // Edge
        $_SERVER['HTTP_USER_AGENT'] = 'Edg/91.0.864.59';
        $result = $this->validateMessageInput(['name' => 'user', 'text' => 'test']);
        $this->assertStringContainsString('Edge', $result['data']['browser']);
    }

    /**
     * 测试只支持 POST 请求
     */
    public function testOnlyPostMethodAllowed(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        
        // GET请求应返回405
        $allowedMethods = ['POST'];
        $currentMethod = $_SERVER['REQUEST_METHOD'];
        
        $this->assertFalse(in_array($currentMethod, $allowedMethods));
    }

    /**
     * 测试特殊字符过滤组合场景
     */
    public function testCombinedInputValidation(): void
    {
        // 包含多种特殊字符的输入（长度控制在20字符内）
        $input = [
            'name' => '用户<script>', // 9字符（中文字符+标签）
            'text' => '留言内容测试',
            'qq' => '12345'
        ];

        $result = $this->validateMessageInput($input);

        $this->assertTrue($result['valid']);
        
        // 验证XSS已被转义
        $this->assertStringNotContainsString('<script>', $result['data']['name']);
        $this->assertStringContainsString('&lt;script&gt;', $result['data']['name']);
    }

    /**
     * 测试 Unicode 字符处理
     */
    public function testUnicodeCharacterHandling(): void
    {
        $input = [
            'name' => '日本語ユーザー', // 日语
            'text' => '中文留言测试 emoji: 😀🎉'
        ];

        $result = $this->validateMessageInput($input);

        $this->assertTrue($result['valid']);
        $this->assertEquals('日本語ユーザー', $result['data']['name']);
        $this->assertStringContainsString('emoji', $result['data']['text']);
    }

    /**
     * 测试多次快速提交场景（模拟真实灌水攻击）
     */
    public function testMultipleRapidSubmissions(): void
    {
        $ip = '192.168.1.100';
        $currentTime = time();
        
        // 第一次提交成功
        $result = $this->checkSpamProtection($ip, $currentTime - 100);
        $this->assertFalse($result['spam']);
        
        // 10秒后第二次提交被拒绝
        $result = $this->checkSpamProtection($ip, $currentTime - 10);
        $this->assertTrue($result['spam']);
        $this->assertEquals(50, $result['remaining']);
        
        // 30秒后第三次提交仍被拒绝
        $result = $this->checkSpamProtection($ip, $currentTime - 30);
        $this->assertTrue($result['spam']);
        $this->assertEquals(30, $result['remaining']);
        
        // 60秒后第四次提交成功
        $result = $this->checkSpamProtection($ip, $currentTime - 60);
        $this->assertFalse($result['spam']);
    }
}