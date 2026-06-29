<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class MessageValidationTest extends TestCase
{
    public function testTextValidation()
    {
        $testCases = [
            ['', false],
            ['a', true],
            ['test message', true],
            [str_repeat('a', 500), true],
            [str_repeat('a', 501), false],
            ['<script>alert(1)</script>', true],
        ];

        foreach ($testCases as [$text, $shouldPass]) {
            $isValid = ($text !== '' && mb_strlen($text, 'UTF-8') <= 500);
            $this->assertEquals($shouldPass, $isValid);
        }
    }

    public function testNameValidation()
    {
        $testCases = [
            ['', true],
            ['test', true],
            ['anonymous', true],
            [str_repeat('a', 20), true],
            [str_repeat('a', 21), false],
            ['test name', true],
        ];

        foreach ($testCases as [$name, $shouldPass]) {
            $isValid = ($name === '' || mb_strlen($name, 'UTF-8') <= 20);
            $this->assertEquals($shouldPass, $isValid);
        }
    }

    public function testNameDefaultsToAnonymous()
    {
        $name = '';
        if ($name === '') {
            $name = '匿名访客';
        }
        $this->assertEquals('匿名访客', $name);
    }

    public function testHTMLSpecialCharsEscaping()
    {
        $testCases = [
            ['<script>alert("xss")</script>', '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;'],
            ['<div>content</div>', '&lt;div&gt;content&lt;/div&gt;'],
            ['"quoted"', '&quot;quoted&quot;'],
            ["'single'", '&#039;single&#039;'],
            ['normal', 'normal'],
        ];

        foreach ($testCases as [$input, $expected]) {
            $escaped = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            $this->assertEquals($expected, $escaped);
        }
    }

    public function testIPValidation()
    {
        $testCases = [
            ['127.0.0.1', true],
            ['192.168.1.1', true],
            ['10.0.0.1', true],
            ['255.255.255.255', true],
            ['0.0.0.0', true],
            ['256.0.0.1', false],
            ['abc', false],
            ['', false],
            ['::1', true],
            ['2001:0db8:85a3:0000:0000:8a2e:0370:7334', true],
        ];

        foreach ($testCases as [$ip, $shouldBeValid]) {
            $isValid = filter_var($ip, FILTER_VALIDATE_IP);
            $this->assertEquals($shouldBeValid, (bool)$isValid);
        }
    }

    public function testUserAgentParsing()
    {
        $testCases = [
            ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36', 'Chrome 120.0.0.0', 'PC'],
            ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Edg/120.0.0.0', 'Edge 120.0.0.0', 'PC'],
            ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:121.0) Gecko/20100101 Firefox/121.0', 'Firefox 121.0', 'PC'],
            ['Mozilla/5.0 (iPhone; CPU iPhone OS 16_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.6 Mobile/15E148 Safari/604.1', 'Safari 604.1', 'Mobile'],
            ['Mozilla/5.0 (Linux; Android 13; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.144 Mobile Safari/537.36', 'Chrome 120.0.6099.144', 'Mobile'],
            ['unknown agent', '', 'PC'],
            ['', '', 'PC'],
        ];

        foreach ($testCases as [$userAgent, $expectedBrowser, $expectedDevice]) {
            $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
            
            $browser = '';
            if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
            elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
            elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Firefox ' . $m[1];
            elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Safari ' . $m[1];

            $this->assertEquals($expectedBrowser, $browser);
            $this->assertEquals($expectedDevice, $device);
        }
    }

    public function testSpamPreventionTimeWindow()
    {
        $spamWindow = 60;
        $now = time();
        
        $testCases = [
            [$now - 30, true],
            [$now - 59, true],
            [$now - 60, false],
            [$now - 61, false],
            [$now - 120, false],
        ];

        foreach ($testCases as [$messageTime, $shouldBeBlocked]) {
            $spamTime = time() - $spamWindow;
            $isBlocked = ($messageTime > $spamTime);
            $this->assertEquals($shouldBeBlocked, $isBlocked);
        }
    }

    public function testHTTPMethodValidation()
    {
        $testCases = [
            ['POST', true],
            ['OPTIONS', true],
            ['GET', false],
            ['PUT', false],
            ['DELETE', false],
            ['PATCH', false],
        ];

        foreach ($testCases as [$method, $shouldBeAllowed]) {
            $isAllowed = in_array($method, ['POST', 'OPTIONS']);
            $this->assertEquals($shouldBeAllowed, $isAllowed);
        }
    }
}