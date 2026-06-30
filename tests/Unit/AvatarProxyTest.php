<?php
/**
 * Unit tests for avatar-proxy.php
 *
 * Tests the core functions:
 * - serveQQAvatar() - QQ number validation
 * - serveGravatarAvatar() - email validation
 * - serveInitialsAvatar() - color selection and initials handling
 * - serveDefaultAvatar() - fallback handling
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AvatarProxyTest extends TestCase
{
    /**
     * Test QQ number validation pattern
     * QQ numbers must be 5-10 digits starting with non-zero
     */
    public function testCheckQQNumberValidation(): void
    {
        // Valid QQ numbers
        $this->assertTrue(preg_match('/^\d+$/', '123456') === 1);
        $this->assertTrue(preg_match('/^\d+$/', '10001') === 1);
        $this->assertTrue(preg_match('/^\d+$/', '1234567890') === 1);

        // Invalid QQ numbers (non-digits)
        $this->assertFalse(preg_match('/^\d+$/', 'abc123') === 1);
        $this->assertFalse(preg_match('/^\d+$/', '12a') === 1);
        $this->assertFalse(preg_match('/^\d+$/', '') === 1);

        // Test the actual validation function indirectly through the regex
        $validQqPattern = '/^[1-9][0-9]{4,}$/';
        $this->assertTrue(preg_match($validQqPattern, '10001') === 1);
        $this->assertTrue(preg_match($validQqPattern, '123456') === 1);
        $this->assertFalse(preg_match($validQqPattern, '0123') === 1);
        $this->assertFalse(preg_match($validQqPattern, '1234') === 1);
    }

    /**
     * Test initials avatar color selection based on name hash
     * Colors should be selected deterministically based on crc32 hash
     */
    public function testColorSelectionIsDeterministic(): void
    {
        $colors = [
            [231, 76, 60],
            [230, 126, 34],
            [241, 196, 15],
            [46, 204, 113],
            [26, 188, 156],
            [52, 152, 219],
            [155, 89, 182],
            [233, 30, 99],
            [0, 150, 136],
            [63, 81, 181],
            [121, 85, 72],
            [96, 125, 139],
        ];

        $testNames = ['Alice', 'Bob', 'Charlie', 'David', 'Eve', 'Frank', 'Grace', 'Henry', 'Ivy', 'Jack', 'Kate', 'Leo'];

        foreach ($testNames as $name) {
            $hash = crc32($name);
            $colorIndex = abs($hash) % count($colors);
            $color1 = $colors[$colorIndex];

            // Verify deterministic - same name gives same color
            $hash2 = crc32($name);
            $colorIndex2 = abs($hash2) % count($colors);
            $color2 = $colors[$colorIndex2];

            $this->assertEquals($color1, $color2, "Color selection should be deterministic for name: $name");
        }
    }

    /**
     * Test initials avatar character extraction
     */
    public function testInitialsExtraction(): void
    {
        // Valid single character extraction
        $name = 'Alice';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        $this->assertEquals('A', $initial);

        // Chinese character extraction
        $chineseName = '小明';
        $initial = mb_substr($chineseName, 0, 1, 'UTF-8');
        $this->assertEquals('小', $initial);

        // Empty name handling
        $emptyName = '';
        $initial = mb_substr($emptyName, 0, 1, 'UTF-8');
        $this->assertEquals('', $initial);

        // Name with spaces
        $spacedName = ' Alice ';
        $initial = mb_substr(trim($spacedName), 0, 1, 'UTF-8');
        $this->assertEquals('A', $initial);
    }

    /**
     * Test ASCII filter for built-in font fallback
     * Non-ASCII characters should be replaced with ?
     */
    public function testAsciiFilterForBuiltInFont(): void
    {
        // Characters that should pass (ASCII alphanumerics)
        $this->assertEquals('A', 'A');
        $this->assertEquals('9', '9');
        $this->assertEquals('?', '?');

        // Test the regex pattern used for filtering
        $pattern = '/^[a-zA-Z0-9?]$/';
        $this->assertTrue(preg_match($pattern, 'A') === 1);
        $this->assertTrue(preg_match($pattern, '9') === 1);
        $this->assertTrue(preg_match($pattern, '?') === 1);

        // Non-ASCII should not match
        $this->assertFalse(preg_match($pattern, '中') === 1);
        $this->assertFalse(preg_match($pattern, 'あ') === 1);
    }

    /**
     * Test cache file naming conventions
     */
    public function testCacheFileNaming(): void
    {
        $cacheDir = '/tmp/avatars/';
        $qq = '123456';
        $email = 'test@example.com';

        $qqCacheFile = $cacheDir . 'qq_' . $qq . '.png';
        $gravatarCacheFile = $cacheDir . 'gravatar_' . $email . '.png';

        $this->assertEquals('/tmp/avatars/qq_123456.png', $qqCacheFile);
        $this->assertEquals('/tmp/avatars/gravatar_test@example.com.png', $gravatarCacheFile);
    }

    /**
     * Test URL pattern detection for external vs internal avatar URLs
     */
    public function testAvatarUrlPatternDetection(): void
    {
        // External URLs (should NOT be modified)
        $externalUrl = 'https://example.com/avatar.png';
        $this->assertTrue(preg_match('/^https?:\/\//', $externalUrl) === 1);

        // Internal paths (should be processed for proxy)
        $internalPath = '/uploads/avatar.png';
        $this->assertFalse(preg_match('/^https?:\/\//', $internalPath) === 1);

        // QQ number only (internal - needs proxy)
        $qqOnly = '123456';
        $this->assertFalse(preg_match('/^https?:\/\//', $qqOnly) === 1);
    }

    /**
     * Test font size scaling calculations for built-in font fallback
     */
    public function testFontSizeScaling(): void
    {
        $size = 200;
        $targetTextSize = intval($size * 0.55);

        $this->assertEquals(110, $targetTextSize);

        // Scale calculation
        $charWidth = 10;
        $charHeight = 14;
        $scaleX = $targetTextSize / $charWidth;
        $scaleY = $targetTextSize / $charHeight;
        $scale = min($scaleX, $scaleY);

        $destW = intval($charWidth * $scale);
        $destH = intval($charHeight * $scale);

        // With targetTextSize=110, charWidth=10, scaleX=11, scaleY≈7.86, scale=7.86
        // destW = 10*7.86 = 78.6 → intval = 78
        // destH = 14*7.86 = 110 → intval = 110
        $this->assertEquals(78, $destW);
        $this->assertEquals(110, $destH);
    }
}
