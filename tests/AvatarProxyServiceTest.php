<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/avatar-proxy.php.
 *
 * Avatar proxy is invoked for every comment author, message poster, and
 * photo uploader. A regression here manifests as broken images site-wide.
 */
final class AvatarProxyServiceTest extends TestCase
{
    protected $backupGlobals = false;


    public function testUnknownTypeFallsBackToDefaultAvatar(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'mystery']
        );
        $this->assertNotEmpty($result['output'], 'default avatar must produce output');
        // PNG magic header is "\x89PNG\r\n\x1a\n"
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
        // Content-Type header is set to image/png via the default fallback
        $this->assertNotEmpty($result['headers']);
        $this->assertStringContainsString(
            'image/png',
            implode("\n", $result['headers'])
        );
    }

    public function testQqTypeWithInvalidInputFallsBackToDefault(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'qq', 'qq' => 'not-a-number']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testQqTypeWithEmptyInputFallsBackToDefault(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'qq', 'qq' => '']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testQqTypeWithMissingCacheFallsBackToDefault(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'qq', 'qq' => '12345']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testGravatarTypeWithEmptyInputFallsBackToDefault(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'gravatar', 'email' => '']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testGravatarTypeWithMissingCacheFallsBackToDefault(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'gravatar', 'email' => 'nobody@example.com']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testInitialsTypeProducesPngImage(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'initials', 'name' => 'Alice']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testInitialsTypeWithEmptyNameFallsBackGracefully(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'initials', 'name' => '']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testInitialsTypeWithChineseNameProducesPng(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-proxy.php',
            ['type' => 'initials', 'name' => '小明']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testQqRegexIsStrictlyNumeric(): void
    {
        $source = file_get_contents(__DIR__ . '/../services/avatar-proxy.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString("preg_match('/^\\d+\$/', \$qq)", $source);
    }
}
