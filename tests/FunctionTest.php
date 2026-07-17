<?php
/**
 * 安全函数单元测试
 * 测试 admin/Function.php 中的关键安全函数
 */

require_once __DIR__ . '/bootstrap.php';

// 模拟session_start已在bootstrap中完成

// 包含被测试的文件
require_once ROOT_DIR . '/admin/Function.php';

echo "=== Security Functions Unit Tests ===\n\n";

// ========== 测试 checkQQ 函数 ==========
echo "Testing checkQQ()...\n";

// 有效QQ号测试
TestRunner::assertTrue(checkQQ('12345'), 'checkQQ should accept 12345');
TestRunner::assertTrue(checkQQ('10000'), 'checkQQ should accept 10000');
TestRunner::assertTrue(checkQQ('10001'), 'checkQQ should accept 10001');
TestRunner::assertTrue(checkQQ('9999999999'), 'checkQQ should accept large QQ number');

// 无效QQ号测试
TestRunner::assertFalse(checkQQ(''), 'checkQQ should reject empty string');
TestRunner::assertFalse(checkQQ('01234'), 'checkQQ should reject leading zero');
TestRunner::assertFalse(checkQQ('1234'), 'checkQQ should reject too short number');
TestRunner::assertFalse(checkQQ('abcde'), 'checkQQ should reject letters');
TestRunner::assertFalse(checkQQ('1234abc'), 'checkQQ should reject mixed alphanumeric');
TestRunner::assertFalse(checkQQ('123'), 'checkQQ should reject 3-digit number');

TestRunner::printResults('checkQQ() Tests');

// ========== 测试 replaceSpecialChar 函数 ==========
echo "\n\nTesting replaceSpecialChar()...\n";

TestRunner::assertEquals('test', replaceSpecialChar('test'), 'Normal string unchanged');
TestRunner::assertEquals('test123', replaceSpecialChar('test123'), 'Alphanumeric unchanged');
TestRunner::assertEquals('test value', replaceSpecialChar('test value'), 'Spaces preserved');
TestRunner::assertEquals('test', replaceSpecialChar('test\''), 'Single quote removed');
TestRunner::assertEquals('test', replaceSpecialChar('test"'), 'Double quote removed');
TestRunner::assertEquals('test', replaceSpecialChar('test;'), 'Semicolon removed');
TestRunner::assertEquals('test', replaceSpecialChar('test`'), 'Backtick removed');
TestRunner::assertEquals('test', replaceSpecialChar('test\\'), 'Backslash removed');
TestRunner::assertEquals('', replaceSpecialChar('\'";`\\'), 'All special chars removed');

TestRunner::printResults('replaceSpecialChar() Tests');

// ========== 测试 escapeXSS 函数 ==========
echo "\n\nTesting escapeXSS()...\n";

TestRunner::assertEquals('&lt;script&gt;', escapeXSS('<script>'), 'HTML tags escaped');
TestRunner::assertEquals('&amp;test', escapeXSS('&test'), 'Ampersand escaped');
TestRunner::assertEquals('&quot;test&quot;', escapeXSS('"test"'), 'Double quotes escaped');
TestRunner::assertEquals('&#039;test&#039;', escapeXSS("'test'"), 'Single quotes escaped');
TestRunner::assertEquals('normal text', escapeXSS('normal text'), 'Normal text unchanged');
TestRunner::assertEquals('&lt;img src=x onerror=alert(1)&gt;', escapeXSS('<img src=x onerror=alert(1)>'), 'XSS payload escaped');

TestRunner::printResults('escapeXSS() Tests');

// ========== 测试 CSRF Token 函数 ==========
echo "\n\nTesting CSRF Token Functions...\n";

// 生成token
$token1 = generateCSRFToken();
TestRunner::assertNotEmpty($token1, 'Generated token should not be empty');
TestRunner::assertEquals(64, strlen($token1), 'Token should be 64 chars (32 bytes hex)');

// 同一session中再次生成应该返回相同token
$token2 = generateCSRFToken();
TestRunner::assertEquals($token1, $token2, 'Same token returned in same session');

// 验证正确token
TestRunner::assertTrue(verifyCSRFToken($token1), 'Valid token should verify');

// 验证错误token
TestRunner::assertFalse(verifyCSRFToken('invalid_token'), 'Invalid token should not verify');
TestRunner::assertFalse(verifyCSRFToken(''), 'Empty token should not verify');

// 空session时验证应该失败
$oldToken = $_SESSION['csrf_token'];
unset($_SESSION['csrf_token']);
TestRunner::assertFalse(verifyCSRFToken($token1), 'Should fail with empty session');
$_SESSION['csrf_token'] = $oldToken;

TestRunner::printResults('CSRF Token Tests');

// ========== 测试 time_tran 函数 ==========
echo "\n\nTesting time_tran()...\n";

// 测试各种时间差
$now = time();
TestRunner::assertMatchesRegex('/^\d+秒前$/', time_tran($now), 'Current time shows seconds');
TestRunner::assertMatchesRegex('/^\d+分钟前$/', time_tran($now - 120), '2 minutes ago');
TestRunner::assertMatchesRegex('/^\d+小时前$/', time_tran($now - 7200), '2 hours ago');
TestRunner::assertMatchesRegex('/^\d+天前$/', time_tran($now - 172800), '2 days ago');
TestRunner::assertEquals('', time_tran(0), 'Zero time returns empty');
TestRunner::assertMatchesRegex('/^\d{4}-\d{2}-\d{2}$/', time_tran($now + 100), 'Future time shows date');

TestRunner::printResults('time_tran() Tests');

// ========== 测试 get_ip_city_New 函数 ==========
echo "\n\nTesting get_ip_city_New()...\n";

// 空IP
TestRunner::assertEquals('未知', get_ip_city_New(''), 'Empty IP returns 未知');
TestRunner::assertEquals('未知', get_ip_city_New('invalid'), 'Invalid IP returns 未知');

// 本地IP
TestRunner::assertEquals('本机', get_ip_city_New('127.0.0.1'), 'Loopback returns 本机');
TestRunner::assertEquals('本机', get_ip_city_New('::1'), 'IPv6 loopback returns 本机');

// 公网IP (可能因网络问题返回未知，所以只检查不报错)
$result = get_ip_city_New('8.8.8.8');
TestRunner::assertTrue($result !== false, 'Public IP query should not fail');

TestRunner::printResults('get_ip_city_New() Tests');

echo "\n\n=== All Security Function Tests Complete ===\n";