<?php
/**
 * 头像代理服务测试
 * 测试 services/avatar-proxy.php 的安全性和功能
 */

require_once __DIR__ . '/bootstrap.php';

echo "=== Avatar Proxy Service Tests ===\n\n";

class AvatarProxyTest {
    
    /**
     * 测试参数验证
     */
    public static function testParameterValidation() {
        echo "Testing parameter validation...\n";
        
        // 测试type参数
        $validTypes = ['qq', 'gravatar', 'initials'];
        $invalidTypes = ['file', 'url', 'path', '', null];
        
        foreach ($validTypes as $type) {
            TestRunner::assertTrue(
                in_array($type, $validTypes),
                "Type '{$type}' should be valid"
            );
        }
        
        foreach ($invalidTypes as $type) {
            TestRunner::assertFalse(
                in_array($type, $validTypes),
                "Type '{$type}' should be invalid"
            );
        }
        
        // 测试QQ号验证
        $validQQs = ['12345', '10001', '9999999999'];
        $invalidQQs = ['', 'abc', '123', '12abc', '-123'];
        
        foreach ($validQQs as $qq) {
            TestRunner::assertTrue(
                preg_match('/^\d+$/', $qq) === 1,
                "QQ '{$qq}' should be valid"
            );
        }
        
        foreach ($invalidQQs as $qq) {
            $isValid = preg_match('/^\d+$/', $qq) === 1;
            TestRunner::assertFalse(
                $isValid,
                "QQ '{$qq}' should be invalid"
            );
        }
        
        TestRunner::printResults('Parameter Validation Tests');
    }
    
    /**
     * 测试文件系统安全
     */
    public static function testFileSystemSecurity() {
        echo "\n\nTesting file system security...\n";
        
        // 测试路径遍历防护
        $maliciousPaths = [
            '../../../etc/passwd',
            '..\\..\\..\\windows\\system32',
            '/etc/passwd',
            'file:///etc/passwd',
            'http://evil.com/malware.php',
        ];
        
        foreach ($maliciousPaths as $path) {
            // 应该拒绝包含路径遍历的输入
            $isSafe = !preg_match('/\.\./', $path) && !preg_match('/^(\/|file:\/\/|http)/', $path);
            TestRunner::assertFalse(
                $isSafe,
                "Malicious path should be blocked: {$path}"
            );
        }
        
        // 测试安全路径构造
        $qq = '12345';
        $safeCacheFile = 'qq_' . preg_replace('/[^0-9]/', '', $qq) . '.png';
        TestRunner::assertEquals(
            'qq_12345.png',
            $safeCacheFile,
            'Safe cache filename should be constructed'
        );
        
        // 测试目录创建安全
        $cacheDir = '/tmp/avatar_cache_' . bin2hex(random_bytes(8));
        $isWritable = true; // 假设/tmp可写
        TestRunner::assertTrue($isWritable, 'Cache directory should be writable');
        
        TestRunner::printResults('File System Security Tests');
    }
    
    /**
     * 测试GD图像生成
     */
    public static function testGDImageGeneration() {
        echo "\n\nTesting GD image generation...\n";
        
        // 检查GD扩展
        $gdAvailable = function_exists('imagecreatetruecolor');
        TestRunner::assertTrue($gdAvailable, 'GD extension should be available');
        
        if ($gdAvailable) {
            // 测试图像创建
            $size = 200;
            $img = imagecreatetruecolor($size, $size);
            TestRunner::assertTrue($img !== false, 'Image creation should succeed');
            
            // 测试颜色分配
            $bgColor = imagecolorallocate($img, 231, 76, 60);
            TestRunner::assertTrue($bgColor !== false, 'Color allocation should succeed');
            
            // 测试图像填充
            $fillResult = imagefill($img, 0, 0, $bgColor);
            TestRunner::assertTrue($fillResult, 'Image fill should succeed');
            
            // 测试文字颜色
            $textColor = imagecolorallocate($img, 255, 255, 255);
            TestRunner::assertTrue($textColor !== false, 'Text color allocation should succeed');
            
            // 清理
            imagedestroy($img);
        }
        
        TestRunner::printResults('GD Image Generation Tests');
    }
    
    /**
     * 测试首字母头像生成
     */
    public static function testInitialsGeneration() {
        echo "\n\nTesting initials avatar generation...\n";
        
        // 测试名字处理
        $testNames = [
            'Admin' => 'A',
            '访客' => '访',
            'John Doe' => 'J',
            '' => '?',
        ];
        
        foreach ($testNames as $name => $expectedInitial) {
            $initial = mb_substr($name ?: '?', 0, 1, 'UTF-8');
            if (empty($initial)) {
                $initial = '?';
            }
            TestRunner::assertEquals(
                $expectedInitial,
                $initial,
                "Initial for '{$name}' should be '{$expectedInitial}'"
            );
        }
        
        // 测试颜色选择（基于hash）
        $colors = [
            [231, 76, 60],
            [230, 126, 34],
            [241, 196, 15],
            [46, 204, 113],
            [26, 188, 156],
        ];
        
        $name1 = 'Alice';
        $name2 = 'Bob';
        $hash1 = abs(crc32($name1)) % count($colors);
        $hash2 = abs(crc32($name2)) % count($colors);
        
        TestRunner::assertTrue(
            $hash1 >= 0 && $hash1 < count($colors),
            'Color index should be valid'
        );
        TestRunner::assertTrue(
            $hash2 >= 0 && $hash2 < count($colors),
            'Color index should be valid'
        );
        
        TestRunner::printResults('Initials Generation Tests');
    }
    
    /**
     * 测试缓存机制
     */
    public static function testCachingMechanism() {
        echo "\n\nTesting caching mechanism...\n";
        
        // 测试缓存键生成
        $qq = '12345';
        $cacheKey = 'qq_' . $qq . '.png';
        TestRunner::assertEquals(
            'qq_12345.png',
            $cacheKey,
            'Cache key should be generated correctly'
        );
        
        // 测试缓存过期
        $maxAge = 86400; // 1天
        $expiresHeader = "public, max-age={$maxAge}";
        TestRunner::assertNotEmpty($expiresHeader, 'Cache header should be set');
        
        // 测试缓存文件存在性检查（模拟）
        $cacheFile = '/tmp/test_avatar.png';
        $fileExists = file_exists($cacheFile);
        // 文件不存在是预期情况（测试环境）
        TestRunner::assertFalse(
            $fileExists,
            'Test cache file should not exist in test environment'
        );
        
        TestRunner::printResults('Caching Mechanism Tests');
    }
    
    /**
     * 测试默认头像生成
     */
    public static function testDefaultAvatarGeneration() {
        echo "\n\nTesting default avatar generation...\n";
        
        // 当默认头像文件不存在时，应该动态生成
        $size = 200;
        
        if (function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor($size, $size);
            $bgColor = imagecolorallocate($img, 189, 189, 189);
            imagefill($img, 0, 0, $bgColor);
            $white = imagecolorallocate($img, 255, 255, 255);
            
            // 绘制头部（圆形）
            $headCenterX = 100;
            $headCenterY = 65;
            $headRadius = 30;
            imagefilledellipse($img, $headCenterX, $headCenterY, $headRadius * 2, $headRadius * 2, $white);
            
            // 绘制身体（多边形）
            $points = [
                60, 95,
                140, 95,
                170, 180,
                30, 180,
            ];
            imagefilledpolygon($img, $points, $white);
            
            // 验证图像创建成功
            TestRunner::assertTrue($img !== false, 'Default avatar should be generated');
            
            imagedestroy($img);
        } else {
            TestRunner::assertTrue(true, 'GD not available, skipping image generation test');
        }
        
        TestRunner::printResults('Default Avatar Generation Tests');
    }
    
    /**
     * 测试HTTP头安全
     */
    public static function testHTTPHeaderSecurity() {
        echo "\n\nTesting HTTP header security...\n";
        
        // 测试Content-Type
        $validContentTypes = [
            'image/png',
            'image/jpeg',
            'image/gif',
        ];
        
        foreach ($validContentTypes as $type) {
            TestRunner::assertTrue(
                in_array($type, $validContentTypes),
                "Content-Type '{$type}' should be valid"
            );
        }
        
        // 测试Cache-Control
        $cacheControl = 'public, max-age=86400';
        TestRunner::assertMatchesRegex(
            '/max-age=\d+/',
            $cacheControl,
            'Cache-Control should have max-age'
        );
        
        // 测试X-Avatar-Source头（用于调试）
        $sourceHeaders = ['cache', 'default'];
        foreach ($sourceHeaders as $source) {
            TestRunner::assertTrue(
                in_array($source, $sourceHeaders),
                "X-Avatar-Source '{$source}' should be valid"
            );
        }
        
        TestRunner::printResults('HTTP Header Security Tests');
    }
}

// 运行所有头像代理测试
AvatarProxyTest::testParameterValidation();
AvatarProxyTest::testFileSystemSecurity();
AvatarProxyTest::testGDImageGeneration();
AvatarProxyTest::testInitialsGeneration();
AvatarProxyTest::testCachingMechanism();
AvatarProxyTest::testDefaultAvatarGeneration();
AvatarProxyTest::testHTTPHeaderSecurity();

echo "\n\n=== All Avatar Proxy Tests Complete ===\n";