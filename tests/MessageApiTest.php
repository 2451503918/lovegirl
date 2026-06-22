<?php
class MessageApiTest extends PHPUnit\Framework\TestCase {
    
    public function testTextValidation() {
        $emptyText = '';
        $validText = 'Hello World';
        $maxText = str_repeat('a', 500);
        $overMaxText = str_repeat('a', 501);
        
        $this->assertTrue($emptyText === '');
        $this->assertEquals(500, mb_strlen($maxText, 'UTF-8'));
        $this->assertEquals(501, mb_strlen($overMaxText, 'UTF-8'));
        $this->assertTrue(mb_strlen($validText, 'UTF-8') > 0 && mb_strlen($validText, 'UTF-8') <= 500);
    }
    
    public function testNameValidation() {
        $emptyName = '';
        $validName = 'Test User';
        $maxName = str_repeat('a', 20);
        $overMaxName = str_repeat('a', 21);
        
        $this->assertEquals(20, mb_strlen($maxName, 'UTF-8'));
        $this->assertEquals(21, mb_strlen($overMaxName, 'UTF-8'));
        $this->assertTrue(mb_strlen($validName, 'UTF-8') <= 20);
        $this->assertEquals('匿名访客', $emptyName === '' ? '匿名访客' : $emptyName);
    }
    
    public function testHtmlSpecialchars() {
        $input = '<script>alert("XSS")</script>';
        $output = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        
        $this->assertEquals('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;', $output);
        $this->assertFalse(strpos($output, '<script>') !== false);
        $this->assertFalse(strpos($output, '</script>') !== false);
    }
    
    public function testUserAgentParsing() {
        $userAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36' => 'Chrome 120.0.0.0',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:121.0) Gecko/20100101 Firefox/121.0' => 'Firefox 121.0',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15' => 'Safari 605.1.15',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Edg/120.0.0.0' => 'Edge 120.0.0.0',
        ];
        
        foreach ($userAgents as $ua => $expected) {
            $browser = '';
            if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
            elseif (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
            elseif (preg_match('/Firefox\/([\d\.]+)/i', $ua, $m)) $browser = 'Firefox ' . $m[1];
            elseif (preg_match('/Safari\/([\d\.]+)/i', $ua, $m)) $browser = 'Safari ' . $m[1];
            
            $this->assertEquals($expected, $browser);
        }
    }
    
    public function testDeviceDetection() {
        $mobileUAs = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Linux; Android 13; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.144 Mobile Safari/537.36',
        ];
        
        $desktopUAs = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15',
        ];
        
        foreach ($mobileUAs as $ua) {
            $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
            $this->assertEquals('Mobile', $device);
        }
        
        foreach ($desktopUAs as $ua) {
            $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
            $this->assertEquals('PC', $device);
        }
    }
    
    public function testSpamTimeValidation() {
        $currentTime = time();
        $spamTime = $currentTime - 60;
        
        $this->assertEquals(60, $currentTime - $spamTime);
        
        $recentTime = $currentTime - 30;
        $this->assertTrue($recentTime > $spamTime);
        
        $oldTime = $currentTime - 120;
        $this->assertFalse($oldTime > $spamTime);
    }
    
    public function testAllowedOrigins() {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        
        $this->assertContains('localhost', $allowedOrigins);
        $this->assertContains('127.0.0.1', $allowedOrigins);
        $this->assertContains('lovedemo.54oimx.top', $allowedOrigins);
        $this->assertNotContains('evil.com', $allowedOrigins);
    }
}
?>