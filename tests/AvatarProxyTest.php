<?php

use PHPUnit\Framework\TestCase;

class AvatarProxyTest extends TestCase
{
    public function testQQValidation()
    {
        $this->assertTrue($this->isValidQQ('12345'));
        $this->assertTrue($this->isValidQQ('10000'));
        $this->assertTrue($this->isValidQQ('9999999999'));

        $this->assertFalse($this->isValidQQ(''));
        $this->assertFalse($this->isValidQQ('abcd'));
        $this->assertFalse($this->isValidQQ('123.45'));
        $this->assertFalse($this->isValidQQ(' 12345 '));
        $this->assertFalse($this->isValidQQ('01234'));
    }

    public function testTypeValidation()
    {
        $validTypes = ['qq', 'gravatar', 'initials'];
        foreach ($validTypes as $type) {
            $this->assertTrue($this->isValidType($type));
        }

        $invalidTypes = ['', 'QQ', 'GRAVATAR', 'unknown', '123'];
        foreach ($invalidTypes as $type) {
            $this->assertFalse($this->isValidType($type));
        }
    }

    public function testInitialsAvatarColorSelection()
    {
        $colors = [
            [231, 76, 60], [230, 126, 34], [241, 196, 15], [46, 204, 113],
            [26, 188, 156], [52, 152, 219], [155, 89, 182], [233, 30, 99],
            [0, 150, 136], [63, 81, 181], [121, 85, 72], [96, 125, 139],
        ];

        $name1 = '张三';
        $name2 = '李四';
        $name3 = '张三';

        $index1 = $this->getColorIndex($name1);
        $index2 = $this->getColorIndex($name2);
        $index3 = $this->getColorIndex($name3);

        $this->assertGreaterThanOrEqual(0, $index1);
        $this->assertLessThan(count($colors), $index1);
        $this->assertEquals($index1, $index3);
        $this->assertContains($colors[$index1], $colors);
    }

    public function testInitialsExtraction()
    {
        $this->assertEquals('张', $this->extractInitial('张三'));
        $this->assertEquals('J', $this->extractInitial('John'));
        $this->assertEquals('?', $this->extractInitial(''));
        $this->assertEquals('李', $this->extractInitial('李四'));
        $this->assertEquals('A', $this->extractInitial('ABC'));
    }

    public function testCacheDirectoryCreation()
    {
        $testDir = __DIR__ . '/../assets/img/avatars/test_cache/';
        if (is_dir($testDir)) {
            $this->deleteDirectory($testDir);
        }

        $this->assertFalse(is_dir($testDir));
        $result = mkdir($testDir, 0755, true);
        $this->assertTrue($result);
        $this->assertTrue(is_dir($testDir));

        $this->deleteDirectory($testDir);
        $this->assertFalse(is_dir($testDir));
    }

    public function testGravatarEmailValidation()
    {
        $this->assertTrue($this->isValidGravatarEmail('test@example.com'));
        $this->assertTrue($this->isValidGravatarEmail('user.name@domain.org'));
        $this->assertTrue($this->isValidGravatarEmail('1234567890abcdef1234567890abcdef'));

        $this->assertFalse($this->isValidGravatarEmail(''));
        $this->assertFalse($this->isValidGravatarEmail('not-an-email'));
    }

    private function isValidQQ($qq)
    {
        return !empty($qq) && preg_match('/^\d+$/', $qq);
    }

    private function isValidType($type)
    {
        $validTypes = ['qq', 'gravatar', 'initials'];
        return in_array($type, $validTypes);
    }

    private function getColorIndex($name)
    {
        $colors = [
            [231, 76, 60], [230, 126, 34], [241, 196, 15], [46, 204, 113],
            [26, 188, 156], [52, 152, 219], [155, 89, 182], [233, 30, 99],
            [0, 150, 136], [63, 81, 181], [121, 85, 72], [96, 125, 139],
        ];
        $hash = crc32($name);
        return abs($hash) % count($colors);
    }

    private function extractInitial($name)
    {
        $name = empty($name) ? '?' : $name;
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        return empty($initial) ? '?' : $initial;
    }

    private function isValidGravatarEmail($email)
    {
        return !empty($email);
    }

    private function deleteDirectory($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
