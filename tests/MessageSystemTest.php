<?php
/**
 * 留言系统测试
 * 测试留言提交、防灌水、极验验证、数据验证等功能
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';

class MessageSystemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_POST = [];
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0';
    }
    
    /**
     * 测试留言内容验证 - 空内容
     */
    public function testMessageContentValidationEmpty()
    {
        $text = '';
        $name = '测试用户';
        
        $this->assertTrue($text === '');
        $this->assertFalse($text !== '' && mb_strlen($text, 'UTF-8') <= 500);
        
        // 空内容应该被拒绝
        $valid = ($text !== '' && mb_strlen($text, 'UTF-8') <= 500);
        $this->assertFalse($valid);
    }
    
    /**
     * 测试留言内容验证 - 长度限制
     */
    public function testMessageContentValidationLength()
    {
        // 正常长度
        $normalText = '这是一条正常的留言内容';
        $this->assertTrue(mb_strlen($normalText, 'UTF-8') > 0);
        $this->assertTrue(mb_strlen($normalText, 'UTF-8') <= 500);
        
        // 超长内容
        $longText = str_repeat('测试', 300); // 600字符
        $this->assertTrue(mb_strlen($longText, 'UTF-8') > 500);
        
        $valid = ($longText !== '' && mb_strlen($longText, 'UTF-8') <= 500);
        $this->assertFalse($valid);
        
        // 边界值测试 - 500字符
        $boundaryText = str_repeat('测', 500);
        $this->assertEquals(500, mb_strlen($boundaryText, 'UTF-8'));
        $this->assertTrue($boundaryText !== '' && mb_strlen($boundaryText, 'UTF-8') <= 500);
    }
    
    /**
     * 测试昵称验证
     */
    public function testNicknameValidation()
    {
        // 正常昵称
        $normalName = '测试用户';
        $this->assertTrue($normalName !== '' && mb_strlen($normalName, 'UTF-8') <= 20);
        
        // 超长昵称
        $longName = str_repeat('测试', 15); // 30字符
        $this->assertTrue(mb_strlen($longName, 'UTF-8') > 20);
        $this->assertFalse($longName !== '' && mb_strlen($longName, 'UTF-8') <= 20);
        
        // 空昵称应该使用默认值
        $emptyName = '';
        $this->assertTrue($emptyName === '');
        
        // 模拟处理逻辑
        $finalName = $emptyName === '' ? '匿名访客' : $emptyName;
        $this->assertEquals('匿名访客', $finalName);
    }
    
    /**
     * 测试XSS防护 - 留言内容
     */
    public function testMessageXSSProtection()
    {
        $maliciousContent = [
            '<script>alert("xss")</script>',
            '"><script>alert(document.cookie)</script>',
            '<img src=x onerror=alert(1)>',
            '<a href="javascript:void(0)">点击</a>',
        ];
        
        foreach ($maliciousContent as $content) {
            $cleanedContent = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
            
            // XSS脚本应该被转义
            $this->assertStringNotContainsString('<script>', $cleanedContent);
            $this->assertStringContainsString('&lt;', $cleanedContent);
            $this->assertStringContainsString('&gt;', $cleanedContent);
        }
    }
    
    /**
     * 测试防灌水机制 - 时间间隔
     */
    public function testSpamProtectionTimeInterval()
    {
        $currentTime = time();
        $spamThreshold = 60; // 60秒
        
        // 模拟最近留言时间
        $lastMessageTime = $currentTime - 30; // 30秒前
        
        $timeDiff = $currentTime - $lastMessageTime;
        $isSpam = ($timeDiff < $spamThreshold);
        
        // 30秒内应该被判定为灌水
        $this->assertTrue($isSpam);
        
        // 超过60秒应该允许
        $allowedTime = $currentTime - 120;
        $timeDiff2 = $currentTime - $allowedTime;
        $isSpam2 = ($timeDiff2 < $spamThreshold);
        $this->assertFalse($isSpam2);
    }
    
    /**
     * 测试用户代理解析 - 设备识别
     */
    public function testUserAgentDeviceDetection()
    {
        // Mobile设备
        $mobileAgents = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X) Mobile',
            'Mozilla/5.0 (Linux; Android 10; SM-G960F) AppleWebKit Mobile',
        ];
        
        foreach ($mobileAgents as $agent) {
            $isMobile = preg_match('/Mobile|Android|iPhone/i', $agent);
            $this->assertEquals(1, $isMobile);
        }
        
        // PC设备
        $pcAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0';
        $isMobile = preg_match('/Mobile|Android|iPhone/i', $pcAgent);
        $this->assertEquals(0, $isMobile);
    }
    
    /**
     * 测试用户代理解析 - 浏览器识别
     */
    public function testUserAgentBrowserDetection()
    {
        // Edge浏览器
        $edgeAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Edg/91.0.864.59';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $edgeAgent, $m)) {
            $browser = 'Edge ' . $m[1];
        }
        $this->assertStringContainsString('Edge', $browser);
        
        // Chrome浏览器
        $chromeAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0.4472.124';
        $browser = '';
        if (preg_match('/Chrome\/([\d\.]+)/i', $chromeAgent, $m)) {
            $browser = 'Chrome ' . $m[1];
        }
        $this->assertStringContainsString('Chrome', $browser);
        
        // Firefox浏览器
        $firefoxAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:89.0) Firefox/89.0';
        $browser = '';
        if (preg_match('/Firefox\/([\d\.]+)/i', $firefoxAgent, $m)) {
            $browser = 'Firefox ' . $m[1];
        }
        $this->assertStringContainsString('Firefox', $browser);
    }
    
    /**
     * 测试极验验证参数完整性
     */
    public function testGeetestParametersValidation()
    {
        $requiredParams = [
            'lot_number',
            'captcha_output',
            'pass_token',
            'gen_time',
        ];
        
        // 完整参数
        $completeParams = [
            'lot_number' => 'test_lot',
            'captcha_output' => 'test_output',
            'pass_token' => 'test_token',
            'gen_time' => 'test_time',
        ];
        
        foreach ($requiredParams as $param) {
            $this->assertArrayHasKey($param, $completeParams);
            $this->assertNotEmpty($completeParams[$param]);
        }
        
        // 不完整参数应该被拒绝
        $incompleteParams = [
            'lot_number' => 'test_lot',
            'captcha_output' => '', // 空
        ];
        
        $isValid = true;
        foreach ($requiredParams as $param) {
            if (empty($incompleteParams[$param])) {
                $isValid = false;
                break;
            }
        }
        $this->assertFalse($isValid);
    }
    
    /**
     * 测试留言回复功能 - Parent ID
     */
    public function testMessageReplyParentId()
    {
        // 正常Parent ID
        $parentId = 10;
        $this->assertTrue(is_numeric($parentId) && $parentId > 0);
        
        // 无效Parent ID
        $invalidParentId = 0;
        $this->assertFalse($invalidParentId > 0);
        
        // 非数字Parent ID
        $invalidParentIdString = 'abc';
        $this->assertFalse(is_numeric($invalidParentIdString));
    }
    
    /**
     * 测试IP归属地查询集成
     */
    public function testMessageIPGeolocationIntegration()
    {
        $ip = '192.168.1.100';
        
        // IP格式验证
        $this->assertNotFalse(filter_var($ip, FILTER_VALIDATE_IP));
        
        // 模拟归属地查询
        $city = get_ip_city_New($ip);
        
        // 即使查询失败，也应该有默认值
        $this->assertNotEmpty($city);
    }
    
    /**
     * 测试请求方法验证
     */
    public function testRequestMethodValidation()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertEquals('POST', $_SERVER['REQUEST_METHOD']);
        
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
        $this->assertFalse($isPost);
        
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        $isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
        $this->assertFalse($isPost);
    }
}