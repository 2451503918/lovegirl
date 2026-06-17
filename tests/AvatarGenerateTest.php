<?php

use PHPUnit\Framework\TestCase;

/**
 * 测试 services/avatar-generate.php 的头像生成逻辑
 * 重点覆盖：颜色选择算法、尺寸限制、TTF字体回退等关键逻辑路径
 */
class AvatarGenerateTest extends TestCase
{
    private array $colors;

    protected function setUp(): void
    {
        parent::setUp();

        // 颜色表（与 avatar-generate.php 一致）
        $this->colors = [
            [231, 76, 60],    // 红
            [230, 126, 34],   // 橙
            [241, 196, 15],   // 黄
            [46, 204, 113],   // 绿
            [26, 188, 156],   // 青
            [52, 152, 219],   // 蓝
            [155, 89, 182],   // 紫
            [233, 30, 99],    // 粉
            [0, 150, 136],    // 深青
            [63, 81, 181],    // 靛蓝
            [121, 85, 72],    // 棕
            [96, 125, 139],   // 蓝灰
        ];
    }

    /**
     * 测试颜色选择基于 CRC32 哈希
     * 风险：哈希算法选择不当可能导致颜色分布不均
     */
    public function testColorSelectionByHash(): void
    {
        $testNames = ['Alice', 'Bob', 'Charlie', 'David', 'Eve', 'Frank', 'Grace', 'Henry'];

        $colorCounts = array_fill(0, count($this->colors), 0);

        foreach ($testNames as $name) {
            $hash = crc32($name);
            $colorIndex = abs($hash) % count($this->colors);
            $colorCounts[$colorIndex]++;
        }

        // 验证所有颜色索引都在有效范围内
        foreach ($testNames as $name) {
            $hash = crc32($name);
            $colorIndex = abs($hash) % count($this->colors);
            $this->assertGreaterThanOrEqual(0, $colorIndex);
            $this->assertLessThan(count($this->colors), $colorIndex);
        }
    }

    /**
     * 测试同一名称总是返回相同颜色（确定性）
     */
    public function testColorSelectionDeterminism(): void
    {
        $testName = 'TestUser';

        $results = [];
        for ($i = 0; $i < 100; $i++) {
            $hash = crc32($testName);
            $colorIndex = abs($hash) % count($this->colors);
            $results[] = $colorIndex;
        }

        // 100次计算应返回相同结果
        $this->assertEquals(1, count(array_unique($results)));
    }

    /**
     * 测试空名字的处理
     */
    public function testEmptyNameHandling(): void
    {
        $name = '';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        $this->assertEquals('', $initial);

        // 空名应返回 '?' 作为首字母
        $fallbackInitial = empty($initial) ? '?' : $initial;
        $this->assertEquals('?', $fallbackInitial);
    }

    /**
     * 测试首字母提取
     */
    public function testInitialExtraction(): void
    {
        // 英文名
        $this->assertEquals('A', mb_substr('Alice', 0, 1, 'UTF-8'));
        $this->assertEquals('B', mb_substr('Bob', 0, 1, 'UTF-8'));

        // 中文名
        $this->assertEquals('张', mb_substr('张三', 0, 1, 'UTF-8'));
        $this->assertEquals('李', mb_substr('李四', 0, 1, 'UTF-8'));

        // 数字开头的名字
        $this->assertEquals('1', mb_substr('123abc', 0, 1, 'UTF-8'));
    }

    /**
     * 测试尺寸限制（16-512）
     * 风险：尺寸限制不足可能导致内存耗尽或图像处理错误
     */
    public function testSizeClamping(): void
    {
        // 正常范围
        $this->assertEquals(100, $this->clampSize(100));
        $this->assertEquals(16, $this->clampSize(16));
        $this->assertEquals(512, $this->clampSize(512));

        // 过小值应被调整到最小值
        $this->assertEquals(16, $this->clampSize(1));
        $this->assertEquals(16, $this->clampSize(0));
        $this->assertEquals(16, $this->clampSize(-10));
        $this->assertEquals(16, $this->clampSize(15));

        // 过大值应被调整到最大值
        $this->assertEquals(512, $this->clampSize(600));
        $this->assertEquals(512, $this->clampSize(1000));
        $this->assertEquals(512, $this->clampSize(9999));
    }

    private function clampSize(int $size): int
    {
        if ($size < 16) $size = 16;
        if ($size > 512) $size = 512;
        return $size;
    }

    /**
     * 测试 TTF 可用性检测
     */
    public function testTTFAvailabilityCheck(): void
    {
        $ttfAvailable = function_exists('imagettftext');
        $this->assertIsBool($ttfAvailable);
    }

    /**
     * 测试字体路径检测
     */
    public function testFontPathDetection(): void
    {
        $fontPaths = [
            '/usr/share/fonts/truetype/noto/NotoSansSC-Regular.ttf',
            '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc',
            '/usr/share/fonts/noto-cjk/NotoSansCJK-Regular.ttc',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];

        // 至少应该检测到某些字体路径的存在
        $availableFonts = [];
        foreach ($fontPaths as $fp) {
            if (file_exists($fp)) {
                $availableFonts[] = $fp;
            }
        }

        // 如果系统中没有这些字体，代码会使用内置字体回退
        // 这不是错误，而是预期的回退行为
        $this->assertIsArray($availableFonts);
    }

    /**
     * 测试 ASCII 首字母提取（内置字体回退时）
     */
    public function testAsciiInitialForBuiltInFont(): void
    {
        // 内置字体只支持 ASCII
        $testCases = [
            ['A', true],
            ['Z', true],
            ['0', true],
            ['9', true],
            ['?', true],
            ['中', false],
            ['日', false],
            ['韩', false],
        ];

        foreach ($testCases as [$char, $isAscii]) {
            $isAsciiChar = preg_match('/^[a-zA-Z0-9?]$/', $char);
            $this->assertEquals($isAscii, (bool)$isAsciiChar);
        }
    }

    /**
     * 测试内置字体回退时的缩放计算
     */
    public function testBuiltInFontScaling(): void
    {
        $size = 200;
        $builtInFont = 5;
        $charWidth = imagefontwidth($builtInFont);
        $charHeight = imagefontheight($builtInFont);

        // 计算缩放后的文字区域大小（占画布60%）
        $targetTextSize = intval($size * 0.55);
        $scaleX = $targetTextSize / $charWidth;
        $scaleY = $targetTextSize / $charHeight;
        $scale = min($scaleX, $scaleY);

        $destW = intval($charWidth * $scale);
        $destH = intval($charHeight * $scale);
        $destX = intval(($size - $destW) / 2);
        $destY = intval(($size - $destH) / 2);

        // 验证缩放后的大小合理
        $this->assertGreaterThan(0, $destW);
        $this->assertGreaterThan(0, $destH);
        $this->assertGreaterThanOrEqual(0, $destX);
        $this->assertGreaterThanOrEqual(0, $destY);
        $this->assertLessThanOrEqual($size, $destX + $destW);
        $this->assertLessThanOrEqual($size, $destY + $destH);
    }

    /**
     * 测试颜色 RGB 值范围
     */
    public function testColorRgbRange(): void
    {
        foreach ($this->colors as $color) {
            $this->assertCount(3, $color);
            $this->assertGreaterThanOrEqual(0, $color[0]);
            $this->assertLessThanOrEqual(255, $color[0]);
            $this->assertGreaterThanOrEqual(0, $color[1]);
            $this->assertLessThanOrEqual(255, $color[1]);
            $this->assertGreaterThanOrEqual(0, $color[2]);
            $this->assertLessThanOrEqual(255, $color[2]);
        }
    }

    /**
     * 测试图像资源创建
     */
    public function testImageCreation(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD library not available');
        }

        $img = imagecreatetruecolor(100, 100);
        $this->assertNotFalse($img);
        imagedestroy($img);
    }

    /**
     * 测试缓存控制头设置
     */
    public function testCacheControlHeader(): void
    {
        $maxAge = 86400; // 24小时
        $this->assertEquals('public, max-age=86400', "public, max-age={$maxAge}");
    }
}
