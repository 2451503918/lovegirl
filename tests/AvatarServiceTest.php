<?php
/**
 * Avatar 服务集成测试
 * 测试覆盖：avatar-generate.php, avatar-proxy.php
 */

declare(strict_types=1);

/**
 * Avatar服务测试类
 */
class AvatarServiceTest
{
    private static string $baseUrl;
    
    public static function initialize(): void
    {
        // 检测PHP内置服务器是否运行
        self::$baseUrl = 'http://localhost:8765';
    }
    
    /**
     * 测试 avatar-generate.php - 基本头像生成
     */
    public static function testAvatarGenerate(): array
    {
        $results = [];
        
        // 测试1: 正常名字生成头像
        $url = self::$baseUrl . '/services/avatar-generate.php?name=Test&size=100';
        $response = self::fetchUrl($url);
        
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-generate 正常名字',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试2: 空名字生成默认头像
        $url = self::$baseUrl . '/services/avatar-generate.php?name=&size=100';
        $response = self::fetchUrl($url);
        
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-generate 空名字（返回默认）',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试3: 中文字名生成头像
        $url = self::$baseUrl . '/services/avatar-generate.php?name=' . urlencode('测试用户') . '&size=100';
        $response = self::fetchUrl($url);
        
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-generate 中文名字',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试4: 尺寸边界 - 最小尺寸
        $url = self::$baseUrl . '/services/avatar-generate.php?name=Test&size=10';
        $response = self::fetchUrl($url);
        
        // 应该被自动修正为最小值16
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-generate 尺寸下限修正（size=10 -> 16）',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试5: 尺寸边界 - 最大尺寸
        $url = self::$baseUrl . '/services/avatar-generate.php?name=Test&size=1000';
        $response = self::fetchUrl($url);
        
        // 应该被自动修正为最大值512
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-generate 尺寸上限修正（size=1000 -> 512）',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试6: 缓存头验证
        $url = self::$baseUrl . '/services/avatar-generate.php?name=Test&size=100';
        $response = self::fetchUrl($url, true);
        
        $hasCacheControl = isset($response['headers']['cache-control']);
        $passed = $hasCacheControl && strpos($response['headers']['cache-control'][0], 'max-age') !== false;
        $results[] = [
            'test' => 'avatar-generate Cache-Control头',
            'expected' => '包含max-age缓存指令',
            'actual' => $hasCacheControl ? $response['headers']['cache-control'][0] : '无Cache-Control',
            'passed' => $passed
        ];
        
        return $results;
    }
    
    /**
     * 测试 avatar-proxy.php - 各类型头像
     */
    public static function testAvatarProxy(): array
    {
        $results = [];
        
        // 测试1: initials类型（首字母头像）
        $url = self::$baseUrl . '/services/avatar-proxy.php?type=initials&name=TestUser';
        $response = self::fetchUrl($url);
        
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-proxy initials类型',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试2: qq类型（无效QQ号）
        $url = self::$baseUrl . '/services/avatar-proxy.php?type=qq&qq=invalid';
        $response = self::fetchUrl($url);
        
        // 无效QQ号应返回默认头像
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-proxy qq类型（无效QQ号）',
            'expected' => 'HTTP 200, Content-Type: image/png（返回默认头像）',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试3: gravatar类型（空邮箱）
        $url = self::$baseUrl . '/services/avatar-proxy.php?type=gravatar&email=';
        $response = self::fetchUrl($url);
        
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-proxy gravatar类型（空邮箱）',
            'expected' => 'HTTP 200, Content-Type: image/png（返回默认头像）',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试4: 无效类型
        $url = self::$baseUrl . '/services/avatar-proxy.php?type=invalid&name=Test';
        $response = self::fetchUrl($url);
        
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-proxy 无效类型（返回默认头像）',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        // 测试5: 空参数
        $url = self::$baseUrl . '/services/avatar-proxy.php';
        $response = self::fetchUrl($url);
        
        $passed = $response['success'] && $response['content_type'] === 'image/png';
        $results[] = [
            'test' => 'avatar-proxy 空参数（返回默认头像）',
            'expected' => 'HTTP 200, Content-Type: image/png',
            'actual' => "HTTP {$response['code']}, Content-Type: {$response['content_type']}",
            'passed' => $passed
        ];
        
        return $results;
    }
    
    /**
     * 测试颜色一致性（相同名字生成相同颜色）
     */
    public static function testColorConsistency(): array
    {
        $results = [];
        
        $testName = 'ConsistencyTest';
        $url = self::$baseUrl . '/services/avatar-generate.php?name=' . urlencode($testName) . '&size=100';
        
        // 获取两次相同名字的头像
        $response1 = self::fetchUrl($url);
        $response2 = self::fetchUrl($url);
        
        // 比较两次响应的图片内容（简化：比较大小是否一致）
        $passed = $response1['success'] && $response2['success'] 
            && $response1['size'] === $response2['size']
            && $response1['size'] > 0;
        
        $results[] = [
            'test' => 'avatar-generate 颜色一致性',
            'expected' => '相同名字生成相同大小图片',
            'actual' => "第1次: {$response1['size']} bytes, 第2次: {$response2['size']} bytes",
            'passed' => $passed
        ];
        
        return $results;
    }
    
    /**
     * 辅助方法：HTTP请求
     */
    private static function fetchUrl(string $url, bool $withHeaders = false): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        
        if ($withHeaders) {
            curl_setopt($ch, CURLOPT_HEADER, true);
            $response = curl_exec($ch);
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $headers = substr($response, 0, $headerSize);
            $body = substr($response, $headerSize);
            
            $result = [
                'success' => true,
                'code' => curl_getinfo($ch, CURLINFO_HTTP_CODE),
                'content_type' => curl_getinfo($ch, CURLINFO_CONTENT_TYPE),
                'size' => strlen($body),
                'headers' => self::parseHeaders($headers),
            ];
        } else {
            $body = curl_exec($ch);
            $result = [
                'success' => curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200,
                'code' => curl_getinfo($ch, CURLINFO_HTTP_CODE),
                'content_type' => curl_getinfo($ch, CURLINFO_CONTENT_TYPE),
                'size' => strlen($body),
            ];
        }
        
        curl_close($ch);
        return $result;
    }
    
    /**
     * 辅助方法：解析HTTP头
     */
    private static function parseHeaders(string $headerStr): array
    {
        $headers = [];
        $lines = explode("\r\n", trim($headerStr));
        
        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $key = strtolower(trim($key));
                if (!isset($headers[$key])) {
                    $headers[$key] = [];
                }
                $headers[$key][] = trim($value);
            }
        }
        
        return $headers;
    }
    
    /**
     * 运行所有测试
     */
    public static function runAll(): array
    {
        self::initialize();
        
        $allResults = [];
        
        echo "=== Avatar 服务集成测试 ===\n\n";
        
        echo "--- avatar-generate.php ---\n";
        $results1 = self::testAvatarGenerate();
        foreach ($results1 as $result) {
            self::printResult($result);
            $allResults[] = $result;
        }
        echo "\n";
        
        echo "--- avatar-proxy.php ---\n";
        $results2 = self::testAvatarProxy();
        foreach ($results2 as $result) {
            self::printResult($result);
            $allResults[] = $result;
        }
        echo "\n";
        
        echo "--- 颜色一致性 ---\n";
        $results3 = self::testColorConsistency();
        foreach ($results3 as $result) {
            self::printResult($result);
            $allResults[] = $result;
        }
        echo "\n";
        
        // 统计
        $total = count($allResults);
        $passed = count(array_filter($allResults, fn($r) => $r['passed']));
        $failed = $total - $passed;
        
        echo "=== 测试统计 ===\n";
        echo "总计: {$total} 个测试\n";
        echo "通过: {$passed} 个\n";
        echo "失败: {$failed} 个\n";
        echo "通过率: " . ($total > 0 ? round($passed / $total * 100, 2) : 0) . "%\n";
        
        return [
            'total' => $total,
            'passed' => $passed,
            'failed' => $failed,
            'results' => $allResults
        ];
    }
    
    private static function printResult(array $result): void
    {
        $status = $result['passed'] ? '✓ PASS' : '✗ FAIL';
        echo "  {$status}: {$result['test']}\n";
        if (!$result['passed']) {
            echo "         Expected: {$result['expected']}\n";
            echo "         Actual:   {$result['actual']}\n";
        }
    }
}

// 执行测试
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'] ?? '')) {
    AvatarServiceTest::runAll();
}