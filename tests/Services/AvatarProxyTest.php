<?php

namespace Tests\Services;

use PHPUnit\Framework\TestCase;

class AvatarProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_GET = [];
    }

    protected function tearDown(): void
    {
        $_GET = [];
        parent::tearDown();
    }

    private function includeAvatarProxy()
    {
        static $included = false;
        if (!$included) {
            ob_start();
            include __DIR__ . '/../../services/avatar-proxy.php';
            ob_get_clean();
            $included = true;
        }
    }

    public function testServeQQAvatarValid()
    {
        $_GET['type'] = 'qq';
        $_GET['qq'] = '123456789';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testServeQQAvatarInvalid()
    {
        $_GET['type'] = 'qq';
        $_GET['qq'] = 'invalid';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testServeQQAvatarEmpty()
    {
        $_GET['type'] = 'qq';
        $_GET['qq'] = '';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testServeGravatarAvatar()
    {
        $_GET['type'] = 'gravatar';
        $_GET['email'] = md5('test@example.com');

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testServeGravatarAvatarEmpty()
    {
        $_GET['type'] = 'gravatar';
        $_GET['email'] = '';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testServeInitialsAvatar()
    {
        $_GET['type'] = 'initials';
        $_GET['name'] = '张三';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testServeInitialsAvatarEmpty()
    {
        $_GET['type'] = 'initials';
        $_GET['name'] = '';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testServeDefaultAvatar()
    {
        $_GET['type'] = 'unknown';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testNoTypeParameter()
    {
        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith(chr(0x89) . 'PNG', $output);
    }

    public function testAvatarOutputIsValidPng()
    {
        $_GET['type'] = 'initials';
        $_GET['name'] = 'Test';

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-proxy.php';
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertNotEmpty($output);
        
        $imageInfo = @getimagesizefromstring($output);
        $this->assertNotNull($imageInfo);
        $this->assertEquals(IMAGETYPE_PNG, $imageInfo[2]);
    }
}