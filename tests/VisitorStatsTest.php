<?php

use PHPUnit\Framework\TestCase;

class VisitorStatsTest extends TestCase
{
    public function testGetClientIP()
    {
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
        $this->assertEquals('192.168.1.1', $this->getClientIP());

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $this->assertEquals('127.0.0.1', $this->getClientIP());

        $_SERVER['REMOTE_ADDR'] = '::1';
        $this->assertEquals('::1', $this->getClientIP());

        $_SERVER['REMOTE_ADDR'] = '2001:0db8:85a3:0000:0000:8a2e:0370:7334';
        $this->assertEquals('2001:0db8:85a3:0000:0000:8a2e:0370:7334', $this->getClientIP());

        $_SERVER['REMOTE_ADDR'] = 'invalid-ip';
        $this->assertEquals('0.0.0.0', $this->getClientIP());

        $_SERVER['REMOTE_ADDR'] = '256.256.256.256';
        $this->assertEquals('0.0.0.0', $this->getClientIP());

        $_SERVER['REMOTE_ADDR'] = '';
        $this->assertEquals('0.0.0.0', $this->getClientIP());
    }

    public function testIsValidIP()
    {
        $this->assertTrue($this->isValidIP('192.168.1.1'));
        $this->assertTrue($this->isValidIP('127.0.0.1'));
        $this->assertTrue($this->isValidIP('::1'));
        $this->assertTrue($this->isValidIP('2001:0db8:85a3::8a2e:0370:7334'));
        $this->assertTrue($this->isValidIP('8.8.8.8'));
        $this->assertFalse($this->isValidIP('256.256.256.256'));
        $this->assertFalse($this->isValidIP('192.168.1'));
        $this->assertFalse($this->isValidIP('invalid'));
        $this->assertFalse($this->isValidIP(''));
    }

    public function testTodayDate()
    {
        $today = date('Y-m-d');
        $this->assertEquals($today, $this->getTodayDate());
    }

    private function getClientIP()
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        return '0.0.0.0';
    }

    private function isValidIP($ip)
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    private function getTodayDate()
    {
        return date('Y-m-d');
    }
}