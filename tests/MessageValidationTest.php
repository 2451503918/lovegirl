<?php

use PHPUnit\Framework\TestCase;

class MessageValidationTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/../admin/Function.php';
    }

    public function testTextValidationEmpty()
    {
        $text = '';
        $this->assertFalse($this->isValidText($text));

        $text = '   ';
        $this->assertFalse($this->isValidText($text));
    }

    public function testTextValidationTooLong()
    {
        $longText = str_repeat('a', 501);
        $this->assertFalse($this->isValidText($longText));

        $maxText = str_repeat('a', 500);
        $this->assertTrue($this->isValidText($maxText));

        $normalText = 'Hello, this is a normal message.';
        $this->assertTrue($this->isValidText($normalText));
    }

    public function testNameValidation()
    {
        $this->assertTrue($this->isValidName(''));

        $this->assertTrue($this->isValidName('张三'));
        $this->assertTrue($this->isValidName('John Doe'));
        $this->assertTrue($this->isValidName(str_repeat('a', 20)));

        $this->assertFalse($this->isValidName(str_repeat('a', 21)));

        $this->assertFalse($this->isValidName('   '));
    }

    public function testXSSFiltering()
    {
        $input = '<script>alert("hack")</script>';
        $output = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        $this->assertEquals('&lt;script&gt;alert(&quot;hack&quot;)&lt;/script&gt;', $output);

        $input = '<img src=x onerror=alert(1)>';
        $output = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        $this->assertEquals('&lt;img src=x onerror=alert(1)&gt;', $output);

        $input = 'normal content <b>bold</b>';
        $output = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        $this->assertEquals('normal content &lt;b&gt;bold&lt;/b&gt;', $output);
    }

    public function testIPValidation()
    {
        $this->assertTrue(filter_var('192.168.1.1', FILTER_VALIDATE_IP));
        $this->assertTrue(filter_var('10.0.0.1', FILTER_VALIDATE_IP));
        $this->assertTrue(filter_var('172.16.0.1', FILTER_VALIDATE_IP));
        $this->assertTrue(filter_var('2001:0db8:85a3:0000:0000:8a2e:0370:7334', FILTER_VALIDATE_IP));

        $this->assertFalse(filter_var('256.0.0.1', FILTER_VALIDATE_IP));
        $this->assertFalse(filter_var('192.168.1.256', FILTER_VALIDATE_IP));
        $this->assertFalse(filter_var('not-an-ip', FILTER_VALIDATE_IP));
        $this->assertFalse(filter_var('', FILTER_VALIDATE_IP));
    }

    public function testGetIPCityNew()
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));

        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid-ip'));
        $this->assertEquals('未知', get_ip_city_New('256.0.0.1'));
    }

    public function testBrowserDetection()
    {
        $uaChrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
        $this->assertStringContainsString('Chrome', $this->detectBrowser($uaChrome));

        $uaEdge = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0';
        $this->assertStringContainsString('Edge', $this->detectBrowser($uaEdge));

        $uaFirefox = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:121.0) Gecko/20100101 Firefox/121.0';
        $this->assertStringContainsString('Firefox', $this->detectBrowser($uaFirefox));

        $uaSafari = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15';
        $this->assertStringContainsString('Safari', $this->detectBrowser($uaSafari));

        $uaUnknown = 'Unknown browser';
        $this->assertEquals('', $this->detectBrowser($uaUnknown));
    }

    public function testDeviceDetection()
    {
        $this->assertEquals('Mobile', $this->detectDevice('Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15'));
        $this->assertEquals('Mobile', $this->detectDevice('Mozilla/5.0 (Linux; Android 13; SM-S918B) AppleWebKit/537.36'));
        $this->assertEquals('PC', $this->detectDevice('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'));
        $this->assertEquals('PC', $this->detectDevice('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15'));
    }

    private function isValidText($text)
    {
        $trimmed = trim($text);
        return $trimmed !== '' && mb_strlen($trimmed, 'UTF-8') <= 500;
    }

    private function isValidName($name)
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return true;
        }
        return mb_strlen($trimmed, 'UTF-8') <= 20;
    }

    private function detectBrowser($userAgent)
    {
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) {
            return 'Edge ' . $m[1];
        } elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) {
            return 'Chrome ' . $m[1];
        } elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) {
            return 'Firefox ' . $m[1];
        } elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) {
            return 'Safari ' . $m[1];
        }
        return '';
    }

    private function detectDevice($userAgent)
    {
        return preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
    }
}
