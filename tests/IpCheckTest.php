<?php

use PHPUnit\Framework\TestCase;

class IpCheckTest extends TestCase
{
    protected function setUp(): void
    {
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $GLOBALS['connect'] = null;
    }

    protected function tearDown(): void
    {
        $_SERVER['REMOTE_ADDR'] = '';
        $GLOBALS['connect'] = null;
    }

    public function testInvalidIP()
    {
        $_SERVER['REMOTE_ADDR'] = 'invalid';
        ob_start();
        include __DIR__ . '/../ipjc.php';
        $output = ob_get_clean();
        $this->assertEquals('', $output);
    }

    public function testEmptyIP()
    {
        unset($_SERVER['REMOTE_ADDR']);
        ob_start();
        include __DIR__ . '/../ipjc.php';
        $output = ob_get_clean();
        $this->assertEquals('', $output);
    }

    public function testValidIPWithNoDatabase()
    {
        $GLOBALS['connect'] = null;
        ob_start();
        include __DIR__ . '/../ipjc.php';
        $output = ob_get_clean();
        $this->assertEquals('', $output);
    }
}