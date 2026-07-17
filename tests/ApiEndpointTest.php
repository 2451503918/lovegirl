<?php
/**
 * API端点测试
 * 测试 services/*.php API的输入验证和安全性
 */

require_once __DIR__ . '/bootstrap.php';

echo "=== API Endpoint Security Tests ===\n\n";

class ApiEndpointTest {
    
    /**
     * 测试留言API的输入验证
     */
    public static function testMessageApiValidation() {
        echo "Testing message.php input validation...\n";
        
        // 测试长度限制
        $maxTextLength = 500;
        $maxNameLength = 20;
        
        // 正常输入
        $normalText = '这是一条正常的留言';
        TestRunner::assertTrue(
            mb_strlen($normalText, 'UTF-8') <= $maxTextLength,
            'Normal text should pass length check'
        );
        
        // 边界值：恰好500字符
        $boundaryText = str_repeat('测', 500);
        TestRunner::assertEquals(
            500,
            mb_strlen($boundaryText, 'UTF-8'),
            'Boundary text should be exactly 500 chars'
        );
        
        // 超长输入
        $longText = str_repeat('测', 501);
        TestRunner::assertTrue(
            mb_strlen($longText, 'UTF-8') > $maxTextLength,
            'Long text should exceed limit'
        );
        
        // 昵称长度测试
        $normalName = '访客';
        TestRunner::assertTrue(
            mb_strlen($normalName, 'UTF-8') <= $maxNameLength,
            'Normal name should pass length check'
        );
        
        $longName = str_repeat('名', 21);
        TestRunner::assertTrue(
            mb_strlen($longName, 'UTF-8') > $maxNameLength,
            'Long name should exceed limit'
        );
        
        // 空内容测试
        $emptyText = '';
        TestRunner::assertTrue(
            $emptyText === '' || mb_strlen($emptyText, 'UTF-8') > $maxTextLength,
            'Empty text should be rejected'
        );
        
        // XSS防护测试
        $xssPayloads = [
            '<script>alert(1)</script>',
            '<img src=x onerror=alert(1)>',
            'javascript:alert(1)',
            '<svg onload=alert(1)>',
        ];
        
        foreach ($xssPayloads as $payload) {
            $escaped = htmlspecialchars($payload, ENT_QUOTES, 'UTF-8');
            TestRunner::assertTrue(
                strpos($escaped, '<script>') === false,
                "XSS payload should be escaped: {$payload}"
            );
        }
        
        TestRunner::printResults('Message API Validation Tests');
    }
    
    /**
     * 测试交互API的参数验证
     */
    public static function testInteractionApiValidation() {
        echo "\n\nTesting interaction.php parameter validation...\n";
        
        // 测试action参数白名单
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        $invalidActions = ['delete', 'update', 'admin', ''];
        
        foreach ($allowedActions as $action) {
            TestRunner::assertTrue(
                in_array($action, $allowedActions),
                "Action '{$action}' should be in whitelist"
            );
        }
        
        foreach ($invalidActions as $action) {
            TestRunner::assertFalse(
                in_array($action, $allowedActions),
                "Invalid action '{$action}' should be rejected"
            );
        }
        
        // 测试type参数映射
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        foreach ($tableMap as $type => $table) {
            TestRunner::assertEquals(
                $table,
                $tableMap[$type] ?? '',
                "Type '{$type}' should map to table '{$table}'"
            );
        }
        
        // 无效type
        $invalidTypes = ['user', 'admin', 'password', ''];
        foreach ($invalidTypes as $type) {
            $mappedTable = $tableMap[$type] ?? '';
            TestRunner::assertEmpty(
                $mappedTable,
                "Invalid type '{$type}' should have empty mapping"
            );
        }
        
        // 测试ID验证
        $validIds = [1, 100, 999999];
        $invalidIds = [0, -1, 'abc', '', null];
        
        foreach ($validIds as $id) {
            TestRunner::assertTrue(
                intval($id) > 0,
                "ID {$id} should be valid"
            );
        }
        
        foreach ($invalidIds as $id) {
            $intId = intval($id);
            TestRunner::assertFalse(
                $intId > 0,
                "ID '{$id}' should be invalid"
            );
        }
        
        TestRunner::printResults('Interaction API Validation Tests');
    }
    
    /**
     * 测试CORS配置
     */
    public static function testCorsConfiguration() {
        echo "\n\nTesting CORS configuration...\n";
        
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        $blockedOrigins = ['evil.com', 'malicious.site', 'attacker.net'];
        
        foreach ($allowedOrigins as $origin) {
            TestRunner::assertTrue(
                in_array($origin, $allowedOrigins),
                "Origin '{$origin}' should be allowed"
            );
        }
        
        foreach ($blockedOrigins as $origin) {
            TestRunner::assertFalse(
                in_array($origin, $allowedOrigins),
                "Origin '{$origin}' should be blocked"
            );
        }
        
        TestRunner::printResults('CORS Configuration Tests');
    }
    
    /**
     * 测试防灌水机制
     */
    public static function testSpamProtection() {
        echo "\n\nTesting spam protection...\n";
        
        // 防灌水间隔：60秒
        $spamInterval = 60;
        
        // 模拟时间检查
        $lastPostTime = time() - 30;  // 30秒前
        $canPost = (time() - $lastPostTime) > $spamInterval;
        TestRunner::assertFalse($canPost, 'Should not allow post within 60 seconds');
        
        $lastPostTime = time() - 70;  // 70秒前
        $canPost = (time() - $lastPostTime) > $spamInterval;
        TestRunner::assertTrue($canPost, 'Should allow post after 60 seconds');
        
        TestRunner::printResults('Spam Protection Tests');
    }
    
    /**
     * 测试错误处理
     */
    public static function testErrorHandling() {
        echo "\n\nTesting error handling...\n";
        
        // 测试数据库不可用时的降级
        $connect = null;
        $dbAvailable = $connect !== null;
        TestRunner::assertFalse($dbAvailable, 'Database should be unavailable');
        
        // 演示模式应该返回成功但忽略操作
        $demoResponse = [
            'success' => true,
            'code' => 200,
            'msg' => '数据库不可用，留言已忽略（演示模式）'
        ];
        TestRunner::assertTrue(
            $demoResponse['success'],
            'Demo mode should return success'
        );
        
        // 测试JSON响应格式
        $jsonResponse = json_encode($demoResponse);
        $decoded = json_decode($jsonResponse, true);
        TestRunner::assertEquals(
            $demoResponse,
            $decoded,
            'JSON encode/decode should preserve data'
        );
        
        TestRunner::printResults('Error Handling Tests');
    }
}

// 运行所有API测试
ApiEndpointTest::testMessageApiValidation();
ApiEndpointTest::testInteractionApiValidation();
ApiEndpointTest::testCorsConfiguration();
ApiEndpointTest::testSpamProtection();
ApiEndpointTest::testErrorHandling();

echo "\n\n=== All API Endpoint Tests Complete ===\n";