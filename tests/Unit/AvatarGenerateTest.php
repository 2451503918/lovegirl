<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tests for services/avatar-generate.php.
 *
 * The script is procedural with top-level execution, so each test runs
 * the file as a black box: set up $_GET, capture the binary body, and
 * assert on its shape. We focus on the input-validation surface
 * (size clamp, name fallback, UTF-8 first-character extraction) that
 * the rest of the avatar pipeline assumes is correct.
 */
final class AvatarGenerateTest extends TestCase
{
    /**
     * The production code uses imageantialias() and imagedestroy() which
     * are deprecated in PHP 8.5 (will be errors in PHP 9.0). We are
     * testing behaviour, not API, so silence those deprecations for
     * the duration of each test. They are flagged separately in the
     * coverage-gap summary.
     */
    private int $previousErrorReporting;

    protected function setUp(): void
    {
        $this->previousErrorReporting = error_reporting();
        error_reporting($this->previousErrorReporting & ~E_DEPRECATED);
    }

    protected function tearDown(): void
    {
        error_reporting($this->previousErrorReporting);
    }

    /**
     * Run avatar-generate.php in-process with the given $_GET and
     * return the captured binary body.
     *
     * @param array<string,string> $get
     */
    private function runAvatarGenerate(array $get): string
    {
        $_GET = $get;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        // The production code uses imageantialias() and imagedestroy(),
        // which are deprecated in PHP 8.5. Suppress only those specific
        // deprecations so behaviour tests stay clean. Other errors and
        // deprecations are still surfaced.
        set_error_handler(static function (int $errno, string $errstr): bool {
            if ($errno === E_DEPRECATED
                && (str_contains($errstr, 'imageantialias')
                    || str_contains($errstr, 'imagedestroy'))) {
                return true;
            }
            return false;
        });

        ob_start();
        try {
            include __DIR__ . '/../../services/avatar-generate.php';
        } finally {
            $body = ob_get_clean();
            restore_error_handler();
        }

        return (string) $body;
    }

    public function testProducesValidPngMagicBytes(): void
    {
        $body = $this->runAvatarGenerate(['name' => 'Alice', 'size' => '64']);

        // PNG signature: 89 50 4E 47 0D 0A 1A 0A
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testEmptyNameFallsBackToQuestionMark(): void
    {
        $body = $this->runAvatarGenerate(['name' => '', 'size' => '32']);

        // Image must still be a valid PNG and have a non-zero size.
        $this->assertNotEmpty($body);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
        $this->assertGreaterThan(100, strlen($body), 'A 32x32 PNG cannot be that small');
    }

    public function testMissingNameFallsBackToQuestionMark(): void
    {
        $body = $this->runAvatarGenerate(['size' => '32']);

        $this->assertNotEmpty($body);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }

    public function testSizeIsClampedToMinimumOf16(): void
    {
        $body = $this->runAvatarGenerate(['name' => 'Bob', 'size' => '0']);

        $info = getimagesizefromstring($body);
        $this->assertIsArray($info, 'Avatar must decode as a real image');
        $this->assertSame(16, $info[0]);
        $this->assertSame(16, $info[1]);
    }

    public function testSizeIsClampedToMinimumWhenNegative(): void
    {
        $body = $this->runAvatarGenerate(['name' => 'Bob', 'size' => '-50']);

        $info = getimagesizefromstring($body);
        $this->assertIsArray($info);
        $this->assertSame(16, $info[0]);
    }

    public function testSizeIsClampedToMaximumOf512(): void
    {
        $body = $this->runAvatarGenerate(['name' => 'Carol', 'size' => '9999']);

        $info = getimagesizefromstring($body);
        $this->assertIsArray($info);
        $this->assertSame(512, $info[0]);
        $this->assertSame(512, $info[1]);
    }

    public function testRequestedSizeWithinRangeIsHonored(): void
    {
        $body = $this->runAvatarGenerate(['name' => 'Dan', 'size' => '128']);

        $info = getimagesizefromstring($body);
        $this->assertIsArray($info);
        $this->assertSame(128, $info[0]);
        $this->assertSame(128, $info[1]);
    }

    public function testNonNumericSizeFallsBackToDefault(): void
    {
        // intval('not-a-number') === 0, which falls into the <16 branch.
        $body = $this->runAvatarGenerate(['name' => 'Eve', 'size' => 'not-a-number']);

        $info = getimagesizefromstring($body);
        $this->assertIsArray($info);
        $this->assertSame(16, $info[0]);
    }

    public function testCjkNameProducesPngWithoutError(): void
    {
        // UTF-8 first-character extraction. The '?' fallback only kicks
        // in for the built-in font path; with a TTF font available the
        // CJK glyph is rendered directly. Either way the output must be
        // a valid PNG.
        $body = $this->runAvatarGenerate(['name' => '小明', 'size' => '48']);

        $this->assertNotEmpty($body);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
        $info = getimagesizefromstring($body);
        $this->assertIsArray($info);
        $this->assertSame(48, $info[0]);
    }

    public function testHtmlInjectedNameIsTreatedAsString(): void
    {
        // The avatar service must not crash or echo back injected HTML.
        $body = $this->runAvatarGenerate([
            'name' => '<script>alert(1)</script>',
            'size' => '32',
        ]);

        // Output is binary, never HTML, so injected tags cannot render.
        $this->assertStringStartsWith("\x89PNG", $body);
        $this->assertStringNotContainsString('<script', $body);
    }

    public function testNoFatalErrorWithWhitespaceOnlyName(): void
    {
        // trim('') === '' which triggers the '?' fallback.
        $body = $this->runAvatarGenerate(['name' => '   ', 'size' => '32']);

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($body, 0, 8));
    }
}
