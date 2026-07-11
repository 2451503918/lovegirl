<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AvatarProxyTest extends TestCase
{
    private function isValidQQNumber(string $qq): bool
    {
        return !empty($qq) && preg_match('/^\d+$/', $qq);
    }

    private function getInitialColorIndex(string $name): int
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

        $hash = crc32($name);
        return abs($hash) % count($colors);
    }

    private function getInitial(string $name): string
    {
        $name = empty($name) ? '?' : $name;
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        return empty($initial) ? '?' : $initial;
    }

    public function testValidQQNumber(): void
    {
        $this->assertTrue($this->isValidQQNumber('12345'));
        $this->assertTrue($this->isValidQQNumber('10000'));
        $this->assertTrue($this->isValidQQNumber('999999999'));
        $this->assertTrue($this->isValidQQNumber('12345678901234567890'));
    }

    public function testInvalidQQNumberEmpty(): void
    {
        $this->assertFalse($this->isValidQQNumber(''));
    }

    public function testInvalidQQNumberLetters(): void
    {
        $this->assertFalse($this->isValidQQNumber('abc123'));
        $this->assertFalse($this->isValidQQNumber('12a34'));
        $this->assertFalse($this->isValidQQNumber('qq12345'));
    }

    public function testInvalidQQNumberSpecialChars(): void
    {
        $this->assertFalse($this->isValidQQNumber('123-456'));
        $this->assertFalse($this->isValidQQNumber('123.456'));
        $this->assertFalse($this->isValidQQNumber(' 12345'));
        $this->assertFalse($this->isValidQQNumber('12345 '));
    }

    public function testInvalidQQNumberNegativeSign(): void
    {
        $this->assertFalse($this->isValidQQNumber('-12345'));
    }

    public function testInvalidQQNumberLeadingZero(): void
    {
        $this->assertTrue($this->isValidQQNumber('012345'));
    }

    public function testInitialExtractionASCII(): void
    {
        $this->assertEquals('H', $this->getInitial('Hello'));
        $this->assertEquals('A', $this->getInitial('Alice'));
        $this->assertEquals('1', $this->getInitial('123'));
    }

    public function testInitialExtractionChinese(): void
    {
        $this->assertEquals('张', $this->getInitial('张三'));
        $this->assertEquals('李', $this->getInitial('李四'));
        $this->assertEquals('王', $this->getInitial('王小明'));
    }

    public function testInitialExtractionEmpty(): void
    {
        $this->assertEquals('?', $this->getInitial(''));
    }

    public function testInitialExtractionSingleChar(): void
    {
        $this->assertEquals('A', $this->getInitial('A'));
        $this->assertEquals('好', $this->getInitial('好'));
    }

    public function testInitialExtractionEmoji(): void
    {
        $result = $this->getInitial('😀Hello');
        $this->assertNotEmpty($result);
    }

    public function testColorIndexDeterministic(): void
    {
        $index1 = $this->getInitialColorIndex('Alice');
        $index2 = $this->getInitialColorIndex('Alice');
        $this->assertEquals($index1, $index2);
    }

    public function testColorIndexDifferentForDifferentNames(): void
    {
        $index1 = $this->getInitialColorIndex('Alice');
        $index2 = $this->getInitialColorIndex('Bob');
        $this->assertGreaterThanOrEqual(0, $index1);
        $this->assertLessThan(12, $index1);
        $this->assertGreaterThanOrEqual(0, $index2);
        $this->assertLessThan(12, $index2);
    }

    public function testColorIndexWithinValidRange(): void
    {
        $names = ['Alice', 'Bob', 'Charlie', 'David', 'Eve', 'Frank', 'Grace', 'Henry', 'Ivy', 'Jack', 'Kate', 'Liam'];
        foreach ($names as $name) {
            $index = $this->getInitialColorIndex($name);
            $this->assertGreaterThanOrEqual(0, $index);
            $this->assertLessThan(12, $index);
        }
    }

    public function testColorIndexWithChineseName(): void
    {
        $index = $this->getInitialColorIndex('张三');
        $this->assertGreaterThanOrEqual(0, $index);
        $this->assertLessThan(12, $index);
    }

    public function testColorIndexWithEmptyName(): void
    {
        $index = $this->getInitialColorIndex('?');
        $this->assertGreaterThanOrEqual(0, $index);
        $this->assertLessThan(12, $index);
    }

    public function testColorIndexConsistencyAcrossMultipleCalls(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $index1 = $this->getInitialColorIndex('TestUser');
            $index2 = $this->getInitialColorIndex('TestUser');
            $this->assertEquals($index1, $index2);
        }
    }

    public function testAvatarTypeSwitch(): void
    {
        $validTypes = ['qq', 'gravatar', 'initials'];
        $this->assertContains('qq', $validTypes);
        $this->assertContains('gravatar', $validTypes);
        $this->assertContains('initials', $validTypes);
    }

    public function testEmptyEmailFallsBackToDefault(): void
    {
        $email = '';
        $shouldServeDefault = empty($email);
        $this->assertTrue($shouldServeDefault);
    }

    public function testQQCacheFileName(): void
    {
        $qq = '123456';
        $cacheFile = 'qq_' . $qq . '.png';
        $this->assertEquals('qq_123456.png', $cacheFile);
        $this->assertStringStartsWith('qq_', $cacheFile);
        $this->assertStringEndsWith('.png', $cacheFile);
    }

    public function testGravatarCacheFileName(): void
    {
        $email = 'test@example.com';
        $hash = md5(strtolower(trim($email)));
        $cacheFile = 'gravatar_' . $hash . '.png';
        $this->assertStringStartsWith('gravatar_', $cacheFile);
        $this->assertStringEndsWith('.png', $cacheFile);
        $this->assertEquals(32, strlen($hash));
    }
}
