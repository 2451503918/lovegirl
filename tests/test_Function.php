<?php
require_once __DIR__ . '/../admin/Function.php';

$passed = 0;
$failed = 0;

function test($name, $expected, $actual) {
    global $passed, $failed;
    if ($expected === $actual) {
        echo "✓ PASS: $name\n";
        $passed++;
    } else {
        echo "✗ FAIL: $name\n";
        echo "  Expected: " . var_export($expected, true) . "\n";
        echo "  Actual: " . var_export($actual, true) . "\n";
        $failed++;
    }
}

echo "=== Testing Function.php ===\n\n";

echo "--- checkQQ() Tests ---\n";
test('Valid QQ: 12345', true, checkQQ('12345'));
test('Valid QQ: 100000', true, checkQQ('100000'));
test('Invalid QQ: 0', false, checkQQ('0'));
test('Invalid QQ: 1234', false, checkQQ('1234'));
test('Invalid QQ: abc', false, checkQQ('abc'));
test('Invalid QQ: 123abc', false, checkQQ('123abc'));

echo "\n--- escapeXSS() Tests ---\n";
test('Basic HTML', '&lt;script&gt;alert(1)&lt;/script&gt;', escapeXSS('<script>alert(1)</script>'));
test('Quotes', '&#039;test&#039;', escapeXSS("'test'"));
test('Double quotes', '&quot;test&quot;', escapeXSS('"test"'));
test('Safe text', 'hello world', escapeXSS('hello world'));

echo "\n--- replaceSpecialChar() Tests ---\n";
test('Remove single quote', 'test', replaceSpecialChar("'test"));
test('Remove double quote', 'test', replaceSpecialChar('"test'));
test('Remove backtick', 'test', replaceSpecialChar('`test'));
test('Remove semicolon', 'test', replaceSpecialChar('test;'));
test('Multiple chars', 'test', replaceSpecialChar("'\"`;test"));

echo "\n--- time_tran() Tests ---\n";
$now = time();
test('Future time', date('Y-m-d', $now + 3600), time_tran($now + 3600));
test('Just now', '0秒前', time_tran($now));
test('59 seconds ago', '59秒前', time_tran($now - 59));
test('60 seconds ago', '1分钟前', time_tran($now - 60));
test('3599 seconds ago', '59分钟前', time_tran($now - 3599));
test('3600 seconds ago', '1小时前', time_tran($now - 3600));
test('86399 seconds ago', '23小时前', time_tran($now - 86399));
test('86400 seconds ago', '1天前', time_tran($now - 86400));
test('2591999 seconds ago', '29天前', time_tran($now - 2591999));
test('2592000 seconds ago', '1月前', time_tran($now - 2592000));
test('31535999 seconds ago', '12月前', time_tran($now - 31535999));
test('31536000 seconds ago', '1年前', time_tran($now - 31536000));
test('Empty time', '', time_tran(0));

echo "\n--- generateCSRFToken() & verifyCSRFToken() Tests ---\n";
session_start();
$token = generateCSRFToken();
test('Token generated', true, !empty($token));
test('Token length', 64, strlen($token));
test('Token valid', true, verifyCSRFToken($token));
test('Invalid token', false, verifyCSRFToken('invalid-token'));
test('Empty token', false, verifyCSRFToken(''));

echo "\n=== Test Summary ===\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";

if ($failed > 0) {
    exit(1);
}
?>