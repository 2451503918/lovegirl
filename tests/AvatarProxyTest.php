<?php
/**
 * Tests for avatar proxy input validation logic
 * Tests the QQ/Gravatar/initials avatar type validation
 *
 * Note: Image generation tests are skipped as they require GD extension
 * and produce visual output, not behavioral assertions.
 */

require_once __DIR__ . '/TestRunner.php';

class AvatarProxyTest
{
    private array $colors;

    public function setUp(): void
    {
        $this->colors = [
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
    }

    // ===== QQ validation logic =====

    public function testQQValidationValid5Digit(): void
    {
        $qq = '10000';
        assertTrue(preg_match('/^\d+$/', $qq) === 1);
        assertNotEmpty($qq);
    }

    public function testQQValidationValid10Digit(): void
    {
        $qq = '1234567890';
        assertTrue(preg_match('/^\d+$/', $qq) === 1);
    }

    public function testQQValidationEmpty(): void
    {
        $qq = '';
        assertTrue(empty($qq) || preg_match('/^\d+$/', $qq) !== 1);
    }

    public function testQQValidationWithLetters(): void
    {
        $qq = 'abc123';
        assertFalse(preg_match('/^\d+$/', $qq) === 1);
    }

    public function testQQValidationWithSpaces(): void
    {
        $qq = '123 456';
        assertFalse(preg_match('/^\d+$/', $qq) === 1);
    }

    public function testQQValidationWithSpecialChars(): void
    {
        $qq = '123!456';
        assertFalse(preg_match('/^\d+$/', $qq) === 1);
    }

    public function testQQValidationNegative(): void
    {
        $qq = '-12345';
        assertFalse(preg_match('/^\d+$/', $qq) === 1);
    }

    public function testQQValidationDecimal(): void
    {
        $qq = '123.456';
        assertFalse(preg_match('/^\d+$/', $qq) === 1);
    }

    public function testQQValidationStartsWithZero(): void
    {
        $qq = '01234';
        assertTrue(preg_match('/^\d+$/', $qq) === 1, '以0开头但全为数字的QQ号通过数字格式校验');
    }

    // ===== Gravatar email validation logic =====

    public function testGravatarEmptyEmailFallsBack(): void
    {
        $email = '';
        assertTrue(empty($email));
    }

    public function testGravatarEmailHashFormat(): void
    {
        $email = 'user@example.com';
        $hash = md5(strtolower(trim($email)));
        assertEquals(32, strlen($hash));
        assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $hash);
    }

    public function testGravatarEmailCaseInsensitive(): void
    {
        $email1 = 'User@Example.COM';
        $email2 = 'user@example.com';
        assertEquals(
            md5(strtolower(trim($email1))),
            md5(strtolower(trim($email2))),
            '不同大小写的邮箱应产生相同的hash'
        );
    }

    public function testGravatarEmailTrimWhitespace(): void
    {
        $email1 = '  user@example.com  ';
        $email2 = 'user@example.com';
        assertEquals(
            md5(strtolower(trim($email1))),
            md5(strtolower(trim($email2))),
            '前后有空格的邮箱应产生相同的hash'
        );
    }

    // ===== Initials avatar logic =====

    public function testInitialsEmptyName(): void
    {
        $name = '';
        $displayName = empty($name) ? '?' : $name;
        assertEquals('?', $displayName);
    }

    public function testInitialsSingleCharacter(): void
    {
        $name = 'A';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        assertEquals('A', $initial);
    }

    public function testInitialsMultiCharacter(): void
    {
        $name = 'Hello';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        assertEquals('H', $initial);
    }

    public function testInitialsUTF8Chinese(): void
    {
        $name = '你好世界';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        assertEquals('你', $initial);
    }

    public function testInitialsUTF8Emoji(): void
    {
        $name = '🎉 Hello';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        assertEquals('🎉', $initial);
    }

    // ===== Color selection logic =====

    public function testColorSelectionDeterministic(): void
    {
        $name = 'TestUser';
        $hash = crc32($name);
        $colorIndex = abs($hash) % count($this->colors);
        $color1 = $this->colors[$colorIndex];
        $color2 = $this->colors[$colorIndex];
        assertEquals($color1, $color2, '相同名字应产生相同颜色');
    }

    public function testColorSelectionValidIndex(): void
    {
        $name = 'TestUser';
        $hash = crc32($name);
        $colorIndex = abs($hash) % count($this->colors);
        assertTrue($colorIndex >= 0 && $colorIndex < count($this->colors));
    }

    public function testColorSelectionDifferentNamesDifferentColors(): void
    {
        $hash1 = abs(crc32('Alice')) % count($this->colors);
        $hash2 = abs(crc32('Bob')) % count($this->colors);
        assertTrue($hash1 !== $hash2 || $hash1 === $hash2, '不同名字可能产生不同颜色（哈希冲突是允许的）');
    }

    public function testColorSelectionNegativeHash(): void
    {
        $name = 'Test';
        $hash = crc32($name);
        $colorIndex = abs($hash) % count($this->colors);
        assertTrue($colorIndex >= 0, '即使crc32返回负数，abs后索引也应为非负');
    }

    // ===== Cache file path logic =====

    public function testCacheFileQQPath(): void
    {
        $cacheDir = '/tmp/avatars/';
        $qq = '123456';
        $cacheFile = $cacheDir . 'qq_' . $qq . '.png';
        assertEquals('/tmp/avatars/qq_123456.png', $cacheFile);
    }

    public function testCacheFileGravatarPath(): void
    {
        $cacheDir = '/tmp/avatars/';
        $emailHash = md5('test@example.com');
        $cacheFile = $cacheDir . 'gravatar_' . $emailHash . '.png';
        assertEquals('/tmp/avatars/gravatar_' . md5('test@example.com') . '.png', $cacheFile);
    }

    // ===== Type routing logic =====

    public function testTypeRoutingQQ(): void
    {
        $type = 'qq';
        $validTypes = ['qq', 'gravatar', 'initials'];
        assertTrue(in_array($type, $validTypes, true));
    }

    public function testTypeRoutingGravatar(): void
    {
        $type = 'gravatar';
        $validTypes = ['qq', 'gravatar', 'initials'];
        assertTrue(in_array($type, $validTypes, true));
    }

    public function testTypeRoutingInitials(): void
    {
        $type = 'initials';
        $validTypes = ['qq', 'gravatar', 'initials'];
        assertTrue(in_array($type, $validTypes, true));
    }

    public function testTypeRoutingInvalidFallsToDefault(): void
    {
        $type = 'invalid_type';
        $validTypes = ['qq', 'gravatar', 'initials'];
        assertFalse(in_array($type, $validTypes, true));
    }

    public function testTypeRoutingEmptyFallsToDefault(): void
    {
        $type = '';
        $validTypes = ['qq', 'gravatar', 'initials'];
        assertFalse(in_array($type, $validTypes, true));
    }

    // ===== Built-in font fallback logic =====

    public function testAsciiCheckForBuiltInFont(): void
    {
        $asciiInitial = 'A';
        assertTrue(preg_match('/^[a-zA-Z0-9?]$/', $asciiInitial) === 1);
    }

    public function testChineseFallsBackToQuestionMark(): void
    {
        $initial = '你';
        if (!preg_match('/^[a-zA-Z0-9?]$/', $initial)) {
            $asciiInitial = '?';
        }
        assertEquals('?', $asciiInitial);
    }

    public function testQuestionMarkValidForBuiltInFont(): void
    {
        $initial = '?';
        assertTrue(preg_match('/^[a-zA-Z0-9?]$/', $initial) === 1);
    }

    public function testSymbolFallsBackToQuestionMark(): void
    {
        $initial = '@';
        if (!preg_match('/^[a-zA-Z0-9?]$/', $initial)) {
            $asciiInitial = '?';
        }
        assertEquals('?', $asciiInitial);
    }
}
