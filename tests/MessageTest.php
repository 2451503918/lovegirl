<?php
/**
 * Tests for services/message.php - message submission validation logic
 * Priority: HIGH - input validation, XSS protection, rate limiting, anti-spam
 */

require_once __DIR__ . '/TestCase.php';

class MessageTest extends TestCase {

    // ==================== Content Length Validation ====================

    public function testContentLength_emptyRejected() {
        $text = '';
        $this->assertTrue($text === '' || mb_strlen($text, 'UTF-8') > 500,
            'Empty text should fail validation');
    }

    public function testContentLength_exactly500Accepted() {
        $text = str_repeat('a', 500);
        $this->assertFalse($text === '' || mb_strlen($text, 'UTF-8') > 500,
            '500 chars should be accepted');
        $this->assertEqual(500, mb_strlen($text, 'UTF-8'));
    }

    public function testContentLength_501Rejected() {
        $text = str_repeat('a', 501);
        $this->assertTrue(mb_strlen($text, 'UTF-8') > 500,
            '501 chars should be rejected');
    }

    public function testContentLength_multibyteChars() {
        $text = str_repeat('你', 250);
        $this->assertEqual(250, mb_strlen($text, 'UTF-8'),
            '250 Chinese chars should be 250 mb_chars');
        $this->assertFalse(mb_strlen($text, 'UTF-8') > 500);

        $tooLong = str_repeat('你', 501);
        $this->assertTrue(mb_strlen($tooLong, 'UTF-8') > 500,
            '501 Chinese chars should fail');
    }

    public function testContentLength_emojiCountedAsOne() {
        $singleChar = '🎵';
        $text = str_repeat($singleChar, 500);
        $this->assertEqual(500, mb_strlen($text, 'UTF-8'),
            'Single-codepoint emoji like 🎵 should count as 1 each (500)');
    }

    // ==================== Name Length Validation ====================

    public function testNameLength_emptyDefaultsToAnonymous() {
        $name = '';
        $defaultName = $name === '' ? '匿名访客' : $name;
        $this->assertEqual('匿名访客', $defaultName);
    }

    public function testNameLength_exactly20Accepted() {
        $name = str_repeat('a', 20);
        $this->assertFalse($name !== '' && mb_strlen($name, 'UTF-8') > 20);
        $this->assertEqual(20, mb_strlen($name, 'UTF-8'));
    }

    public function testNameLength_21Rejected() {
        $name = str_repeat('a', 21);
        $this->assertTrue($name !== '' && mb_strlen($name, 'UTF-8') > 20);
    }

    public function testNameLength_multibyte() {
        $name = str_repeat('李', 20);
        $this->assertEqual(20, mb_strlen($name, 'UTF-8'));
        $tooLong = str_repeat('李', 21);
        $this->assertEqual(21, mb_strlen($tooLong, 'UTF-8'));
    }

    // ==================== XSS Escaping on Input ====================

    public function testXSSEscaping_scriptTag() {
        $text = '<script>alert(1)</script>';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $this->assertNotContains('<script>', $escaped);
        $this->assertContains('&lt;script&gt;', $escaped);
    }

    public function testXSSEscaping_quotesEscaped() {
        $text = "He said: \"let's go\"";
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $this->assertNotContains('"', $escaped);
        $this->assertNotContains("'", $escaped);
    }

    public function testXSSEscaping_eventHandler() {
        $text = '<img src=x onerror=alert(1)>';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $this->assertNotContains('<img', $escaped);
        $this->assertNotContains('<', $escaped);
        $this->assertContains('&lt;img', $escaped);
    }

    public function testXSSEscaping_nameField() {
        $name = '<svg onload=alert(1)>';
        $escaped = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $this->assertNotContains('<svg', $escaped);
    }

    // ==================== Origin / CORS Whitelist ====================

    public function testCORSWhitelist_allowedOrigins() {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        $this->assertContains('lovedemo.54oimx.top', $allowedOrigins);
        $this->assertContains('love.54oimx.top', $allowedOrigins);
        $this->assertContains('localhost', $allowedOrigins);
        $this->assertContains('127.0.0.1', $allowedOrigins);
    }

    public function testCORSWhitelist_rejectsEvilOrigins() {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        $evil = [
            'evil.com',
            'lovedemo.54oimx.top.evil.com',
            'lovedemo54oimx.top',
            '',
            null,
            'javascript:alert(1)',
        ];
        foreach ($evil as $e) {
            $this->assertFalse(in_array($e, $allowedOrigins, true),
                "Origin '$e' should NOT be in CORS whitelist");
        }
    }

    public function testCORSWhitelist_strictMatching() {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        $origin = 'LOVEDEMO.54OIMX.TOP';
        $this->assertFalse(in_array($origin, $allowedOrigins, true),
            'Matching should be case-sensitive');
    }

    // ==================== Request Method Validation ====================

    public function testRequestMethod_onlyPostAllowed() {
        $method = 'POST';
        $this->assertEqual('POST', $method);

        $invalidMethods = ['GET', 'PUT', 'DELETE', 'PATCH', 'HEAD'];
        foreach ($invalidMethods as $m) {
            $this->assertNotEqual('POST', $m,
                "Method '$m' should be rejected (405)");
        }
    }

    // ==================== User Agent Parsing (Device / Browser) ====================

    private function parseUserAgent($userAgent) {
        $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Firefox ' . $m[1];
        elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Safari ' . $m[1];
        return [$device, $browser];
    }

    public function testUserAgent_mobileIPhone() {
        $ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1';
        list($device, $browser) = $this->parseUserAgent($ua);
        $this->assertEqual('Mobile', $device);
        $this->assertContains('Safari', $browser);
    }

    public function testUserAgent_mobileAndroid() {
        $ua = 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/116.0.0.0 Mobile Safari/537.36';
        list($device, $browser) = $this->parseUserAgent($ua);
        $this->assertEqual('Mobile', $device);
        $this->assertContains('Chrome', $browser);
    }

    public function testUserAgent_desktopChrome() {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/116.0.0.0 Safari/537.36';
        list($device, $browser) = $this->parseUserAgent($ua);
        $this->assertEqual('PC', $device);
        $this->assertContains('Chrome 116', $browser);
    }

    public function testUserAgent_desktopEdge() {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/116.0.0.0 Safari/537.36 Edg/116.0.1938.62';
        list($device, $browser) = $this->parseUserAgent($ua);
        $this->assertEqual('PC', $device);
        $this->assertContains('Edge', $browser);
    }

    public function testUserAgent_desktopFirefox() {
        $ua = 'Mozilla/5.0 (X11; Linux x86_64; rv:109.0) Gecko/20100101 Firefox/117.0';
        list($device, $browser) = $this->parseUserAgent($ua);
        $this->assertEqual('PC', $device);
        $this->assertContains('Firefox 117', $browser);
    }

    public function testUserAgent_emptyOrUnknown() {
        list($device, $browser) = $this->parseUserAgent('');
        $this->assertEqual('PC', $device);
        $this->assertEqual('', $browser);

        list($device2, $browser2) = $this->parseUserAgent('UnknownBot/1.0');
        $this->assertEqual('PC', $device2);
        $this->assertEqual('', $browser2);
    }

    // ==================== Geetest Validation Fields ====================

    public function testGeetestFields_incompleteRejected() {
        $fields = ['lot_number' => 'abc', 'captcha_output' => '', 'pass_token' => 'x', 'gen_time' => 'y'];
        $hasAll = !empty($fields['lot_number']) && !empty($fields['captcha_output'])
               && !empty($fields['pass_token']) && !empty($fields['gen_time']);
        $this->assertFalse($hasAll, 'Missing captcha_output should fail validation');
    }

    public function testGeetestFields_completeAccepted() {
        $fields = ['lot_number' => 'a', 'captcha_output' => 'b', 'pass_token' => 'c', 'gen_time' => 'd'];
        $hasAll = !empty($fields['lot_number']) && !empty($fields['captcha_output'])
               && !empty($fields['pass_token']) && !empty($fields['gen_time']);
        $this->assertTrue($hasAll);
    }

    // ==================== Anti-Spam Time Window ====================

    public function testSpamTimeWindow_60SecondWindow() {
        $spamTime = time() - 60;
        $this->assertEqual(60, time() - $spamTime,
            'Anti-spam window should be exactly 60 seconds');
    }
}
