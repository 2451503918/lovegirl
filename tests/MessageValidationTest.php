<?php

use PHPUnit\Framework\TestCase;

class MessageValidationTest extends TestCase
{
    public function testMessageTextValidation()
    {
        $this->assertFalse($this->isValidMessage(''));
        $this->assertFalse($this->isValidMessage(str_repeat('a', 501)));
        $this->assertTrue($this->isValidMessage('Hello'));
        $this->assertTrue($this->isValidMessage(str_repeat('a', 500)));
    }

    public function testNameValidation()
    {
        $this->assertFalse($this->isValidName(str_repeat('a', 21)));
        $this->assertTrue($this->isValidName(''));
        $this->assertTrue($this->isValidName('Test'));
        $this->assertTrue($this->isValidName(str_repeat('a', 20)));
    }

    public function testDefaultName()
    {
        $this->assertEquals('匿名访客', $this->getDefaultName(''));
        $this->assertEquals('Test', $this->getDefaultName('Test'));
        $this->assertEquals('用户', $this->getDefaultName('用户'));
    }

    public function testXSSFiltering()
    {
        $this->assertEquals('&lt;script&gt;alert(1)&lt;/script&gt;', $this->filterXSS('<script>alert(1)</script>'));
        $this->assertEquals('&lt;div class=&quot;test&quot;&gt;', $this->filterXSS('<div class="test">'));
        $this->assertEquals('Test message', $this->filterXSS('Test message'));
        $this->assertEquals('&amp;', $this->filterXSS('&'));
    }

    public function testDeviceDetection()
    {
        $this->assertEquals('Mobile', $this->detectDevice('Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)'));
        $this->assertEquals('Mobile', $this->detectDevice('Mozilla/5.0 (Linux; Android 10)'));
        $this->assertEquals('PC', $this->detectDevice('Mozilla/5.0 (iPad; CPU OS 14_0 like Mac OS X)'));
        $this->assertEquals('PC', $this->detectDevice('Mozilla/5.0 (Windows NT 10.0; Win64; x64)'));
        $this->assertEquals('PC', $this->detectDevice('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15)'));
        $this->assertEquals('PC', $this->detectDevice(''));
    }

    public function testBrowserDetection()
    {
        $this->assertEquals('Edge 120.0.0.0', $this->detectBrowser('Mozilla/5.0 Edg/120.0.0.0'));
        $this->assertEquals('Chrome 120.0.0.0', $this->detectBrowser('Mozilla/5.0 Chrome/120.0.0.0'));
        $this->assertEquals('Firefox 120.0', $this->detectBrowser('Mozilla/5.0 Firefox/120.0'));
        $this->assertEquals('Safari 16.0', $this->detectBrowser('Mozilla/5.0 Safari/16.0'));
        $this->assertEquals('', $this->detectBrowser('Mozilla/5.0'));
        $this->assertEquals('', $this->detectBrowser(''));
    }

    public function testIPValidation()
    {
        $this->assertTrue($this->isValidIP('192.168.1.1'));
        $this->assertTrue($this->isValidIP('127.0.0.1'));
        $this->assertTrue($this->isValidIP('::1'));
        $this->assertTrue($this->isValidIP('2001:0db8:85a3:0000:0000:8a2e:0370:7334'));
        $this->assertFalse($this->isValidIP('256.256.256.256'));
        $this->assertFalse($this->isValidIP('192.168.1'));
        $this->assertFalse($this->isValidIP('invalid'));
        $this->assertFalse($this->isValidIP(''));
    }

    private function isValidMessage($text)
    {
        return $text !== '' && mb_strlen($text, 'UTF-8') <= 500;
    }

    private function isValidName($name)
    {
        return $name === '' || mb_strlen($name, 'UTF-8') <= 20;
    }

    private function getDefaultName($name)
    {
        return $name === '' ? '匿名访客' : $name;
    }

    private function filterXSS($str)
    {
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }

    private function detectDevice($userAgent)
    {
        return preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
    }

    private function detectBrowser($userAgent)
    {
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) return 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) return 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) return 'Firefox ' . $m[1];
        elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) return 'Safari ' . $m[1];
        return '';
    }

    private function isValidIP($ip)
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }
}