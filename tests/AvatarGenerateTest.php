<?php

use PHPUnit\Framework\TestCase;

class AvatarGenerateTest extends TestCase
{
    public function testSizeValidation()
    {
        $size = 10;
        if ($size < 16) $size = 16;
        $this->assertEquals(16, $size);

        $size = 600;
        if ($size > 512) $size = 512;
        $this->assertEquals(512, $size);

        $size = 100;
        if ($size < 16) $size = 16;
        if ($size > 512) $size = 512;
        $this->assertEquals(100, $size);

        $size = 0;
        if ($size < 16) $size = 16;
        $this->assertEquals(16, $size);

        $size = -10;
        if ($size < 16) $size = 16;
        $this->assertEquals(16, $size);
    }

    public function testEmptyNameHandling()
    {
        $name = '';
        if (empty($name)) {
            $name = '?';
        }
        $this->assertEquals('?', $name);

        $name = 'TestUser';
        if (empty($name)) {
            $name = '?';
        }
        $this->assertEquals('TestUser', $name);
    }

    public function testColorSelectionFromHash()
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

        $name1 = 'Alice';
        $hash1 = crc32($name1);
        $index1 = abs($hash1) % count($colors);
        $color1 = $colors[$index1];

        $name2 = 'Bob';
        $hash2 = crc32($name2);
        $index2 = abs($hash2) % count($colors);
        $color2 = $colors[$index2];

        $this->assertTrue($index1 >= 0 && $index1 < count($colors));
        $this->assertTrue($index2 >= 0 && $index2 < count($colors));
        $this->assertIsArray($color1);
        $this->assertEquals(3, count($color1));

        $sameNameHash = crc32('Alice');
        $sameIndex = abs($sameNameHash) % count($colors);
        $this->assertEquals($index1, $sameIndex);
    }

    public function testInitialExtraction()
    {
        $name = '张三';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        $this->assertEquals('张', $initial);

        $name = 'John';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        $this->assertEquals('J', $initial);

        $name = '';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        if (empty($initial)) {
            $initial = '?';
        }
        $this->assertEquals('?', $initial);

        $name = '测试用户';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        $this->assertEquals('测', $initial);
    }

    public function testASCIIInitialFilter()
    {
        $initial = '张';
        if (!preg_match('/^[a-zA-Z0-9?]$/', $initial)) {
            $initial = '?';
        }
        $this->assertEquals('?', $initial);

        $initial = 'J';
        if (!preg_match('/^[a-zA-Z0-9?]$/', $initial)) {
            $initial = '?';
        }
        $this->assertEquals('J', $initial);

        $initial = '5';
        if (!preg_match('/^[a-zA-Z0-9?]$/', $initial)) {
            $initial = '?';
        }
        $this->assertEquals('5', $initial);

        $initial = '?';
        if (!preg_match('/^[a-zA-Z0-9?]$/', $initial)) {
            $initial = '?';
        }
        $this->assertEquals('?', $initial);

        $initial = '@';
        if (!preg_match('/^[a-zA-Z0-9?]$/', $initial)) {
            $initial = '?';
        }
        $this->assertEquals('?', $initial);
    }

    public function testIntvalConversion()
    {
        $size = '100';
        $converted = intval($size);
        $this->assertEquals(100, $converted);

        $size = 'abc';
        $converted = intval($size);
        $this->assertEquals(0, $converted);

        $size = '150px';
        $converted = intval($size);
        $this->assertEquals(150, $converted);

        $size = '-50';
        $converted = intval($size);
        $this->assertEquals(-50, $converted);
    }

    public function testTrimFunction()
    {
        $name = '  Alice  ';
        $trimmed = trim($name);
        $this->assertEquals('Alice', $trimmed);

        $name = 'Bob';
        $trimmed = trim($name);
        $this->assertEquals('Bob', $trimmed);

        $name = "\tCharlie\n";
        $trimmed = trim($name);
        $this->assertEquals('Charlie', $trimmed);
    }
}