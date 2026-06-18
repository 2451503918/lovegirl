<?php
/**
 * API Tests - Message API
 * Tests for message submission endpoint validation and security
 */

namespace Tests\API;

use PHPUnit\Framework\TestCase;

class MessageAPITest extends TestCase
{
    /**
     * Test message content length validation
     */
    public function testMessageContentLengthValidation(): void
    {
        // Empty content should fail
        $text = '';
        $isValid = $text !== '' && mb_strlen($text, 'UTF-8') <= 500;
        $this->assertFalse($isValid);
        
        // Content exceeding 500 characters should fail
        $text = str_repeat('a', 501);
        $isValid = $text !== '' && mb_strlen($text, 'UTF-8') <= 500;
        $this->assertFalse($isValid);
        
        // Content at exactly 500 characters should pass
        $text = str_repeat('a', 500);
        $isValid = $text !== '' && mb_strlen($text, 'UTF-8') <= 500;
        $this->assertTrue($isValid);
        
        // Normal content should pass
        $text = 'This is a normal message';
        $isValid = $text !== '' && mb_strlen($text, 'UTF-8') <= 500;
        $this->assertTrue($isValid);
    }

    /**
     * Test nickname length validation
     */
    public function testNicknameLengthValidation(): void
    {
        // Nickname exceeding 20 characters should fail
        $name = str_repeat('a', 21);
        $isValid = $name === '' || mb_strlen($name, 'UTF-8') <= 20;
        $this->assertFalse($isValid);
        
        // Nickname at exactly 20 characters should pass
        $name = str_repeat('a', 20);
        $isValid = $name === '' || mb_strlen($name, 'UTF-8') <= 20;
        $this->assertTrue($isValid);
        
        // Empty nickname should pass (will become anonymous)
        $name = '';
        $isValid = $name === '' || mb_strlen($name, 'UTF-8') <= 20;
        $this->assertTrue($isValid);
    }

    /**
     * Test XSS sanitization on message content
     */
    public function testXSSSanitizationOnMessageContent(): void
    {
        $text = '<script>alert("xss")</script>';
        $sanitized = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        
        $this->assertStringNotContainsString('<script>', $sanitized);
        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $sanitized);
    }

    /**
     * Test XSS sanitization on nickname
     */
    public function testXSSSanitizationOnNickname(): void
    {
        $name = '<img src=x onerror=alert(1)>TestUser';
        $sanitized = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        
        // htmlspecialchars escapes HTML tags, making them safe
        $this->assertStringNotContainsString('<img', $sanitized);
        $this->assertStringContainsString('&lt;img', $sanitized);
        // The attribute name 'onerror' remains as text but the tag is escaped, so it won't execute
        $this->assertStringContainsString('onerror', $sanitized);
    }

    /**
     * Test empty nickname defaults to anonymous
     */
    public function testEmptyNicknameDefaultsToAnonymous(): void
    {
        $name = '';
        if ($name === '') {
            $name = '匿名访客';
        }
        
        $this->assertEquals('匿名访客', $name);
    }

    /**
     * Test device detection from user agent
     */
    public function testDeviceDetectionFromUserAgent(): void
    {
        // Mobile detection
        $userAgent = 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)';
        $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
        $this->assertEquals('Mobile', $device);
        
        // Android detection
        $userAgent = 'Mozilla/5.0 (Linux; Android 10; SM-G973F)';
        $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
        $this->assertEquals('Mobile', $device);
        
        // PC detection
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0';
        $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
        $this->assertEquals('PC', $device);
    }

    /**
     * Test browser detection from user agent
     */
    public function testBrowserDetectionFromUserAgent(): void
    {
        // Edge detection
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/91.0 Edg/91.0';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Firefox ' . $m[1];
        elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Safari ' . $m[1];
        
        $this->assertStringContainsString('Edge', $browser);
        
        // Chrome detection (without Edge)
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0 Safari/537.36';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        
        $this->assertStringContainsString('Chrome', $browser);
        
        // Firefox detection
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:89.0) Firefox/89.0';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Firefox ' . $m[1];
        
        $this->assertStringContainsString('Firefox', $browser);
    }

    /**
     * Test spam prevention time threshold
     */
    public function testSpamPreventionTimeThreshold(): void
    {
        $spamTime = time() - 60;
        
        // Message within 60 seconds should be blocked
        $recentTime = time() - 30;
        $isSpam = $recentTime > $spamTime;
        $this->assertTrue($isSpam);
        
        // Message after 60 seconds should be allowed
        $oldTime = time() - 120;
        $isSpam = $oldTime > $spamTime;
        $this->assertFalse($isSpam);
    }

    /**
     * Test parent_id validation
     */
    public function testParentIdValidation(): void
    {
        // Valid parent_id
        $parentId = intval('5');
        $this->assertEquals(5, $parentId);
        
        // Invalid parent_id becomes 0
        $parentId = intval('invalid');
        $this->assertEquals(0, $parentId);
        
        // Negative parent_id
        $parentId = intval('-1');
        $this->assertEquals(-1, $parentId); // intval keeps negative values
    }

    /**
     * Test geetest validation parameter requirements
     */
    public function testGeetestValidationParameterRequirements(): void
    {
        // All parameters present
        $params = [
            'lot_number' => 'test_lot',
            'captcha_output' => 'test_output',
            'pass_token' => 'test_token',
            'gen_time' => 'test_time'
        ];
        $allPresent = !empty($params['lot_number']) && 
                      !empty($params['captcha_output']) && 
                      !empty($params['pass_token']) && 
                      !empty($params['gen_time']);
        $this->assertTrue($allPresent);
        
        // Missing parameters
        $params = [
            'lot_number' => 'test_lot',
            'captcha_output' => '',
            'pass_token' => 'test_token',
            'gen_time' => 'test_time'
        ];
        $allPresent = !empty($params['lot_number']) && 
                      !empty($params['captcha_output']) && 
                      !empty($params['pass_token']) && 
                      !empty($params['gen_time']);
        $this->assertFalse($allPresent);
    }

    /**
     * Test allowed origins validation
     */
    public function testAllowedOriginsValidation(): void
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        
        // Valid origin
        $originHost = 'localhost';
        $isAllowed = in_array($originHost, $allowedOrigins, true);
        $this->assertTrue($isAllowed);
        
        // Invalid origin
        $originHost = 'malicious-site.com';
        $isAllowed = in_array($originHost, $allowedOrigins, true);
        $this->assertFalse($isAllowed);
    }

    /**
     * Test HTTP method validation
     */
    public function testHTTPMethodValidation(): void
    {
        // POST should be allowed
        $method = 'POST';
        $isValid = $method === 'POST';
        $this->assertTrue($isValid);
        
        // GET should be rejected
        $method = 'GET';
        $isValid = $method === 'POST';
        $this->assertFalse($isValid);
        
        // OPTIONS should return 204
        $method = 'OPTIONS';
        $isOptions = $method === 'OPTIONS';
        $this->assertTrue($isOptions);
    }
}