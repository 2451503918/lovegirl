<?php
/**
 * 核心功能单元测试
 */

require_once __DIR__ . '/admin/Function.php';

$tests = [];
$pass = 0;
$fail = 0;

function test($name, $expected, $actual) {
    global $tests, $pass, $fail;
    
    $result = $expected === $actual;
    if ($result) {
        $pass++;
        $status = 'PASS';
    } else {
        $fail++;
        $status = 'FAIL';
    }
    
    $tests[] = [
        'name' => $name,
        'expected' => $expected,
        'actual' => $actual,
        'status' => $status
    ];
    
    printf("[%s] %s\n", $status, $name);
    if (!$result) {
        printf("      Expected: %s\n      Actual: %s\n", 
            var_export($expected, true), 
            var_export($actual, true));
    }
}

function testBool($name, $expected, $actual) {
    global $tests, $pass, $fail;
    
    $result = !!$expected === !!$actual;
    if ($result) {
        $pass++;
        $status = 'PASS';
    } else {
        $fail++;
        $status = 'FAIL';
    }
    
    $tests[] = [
        'name' => $name,
        'expected' => $expected ? 'true' : 'false',
        'actual' => $actual ? 'true' : 'false',
        'status' => $status
    ];
    
    printf("[%s] %s\n", $status, $name);
    if (!$result) {
        printf("      Expected: %s, Actual: %s\n", 
            $expected ? 'true' : 'false', 
            $actual ? 'true' : 'false');
    }
}

echo "=" . str_repeat("-", 78) . "=\n";
echo "                    核心功能单元测试\n";
echo "=" . str_repeat("-", 78) . "=\n\n";

echo "[1] checkQQ() - QQ号验证\n";
echo "-" . str_repeat("-", 78) . "\n";
testBool('标准QQ号 12345', true, checkQQ('12345'));
testBool('标准QQ号 10000', true, checkQQ('10000'));
testBool('标准QQ号 999999999', true, checkQQ('999999999'));
testBool('以0开头 012345', false, checkQQ('012345'));
testBool('太短 1234', false, checkQQ('1234'));
testBool('空字符串', false, checkQQ(''));
testBool('纯数字 0', false, checkQQ('0'));
testBool('字母混合 qq123', false, checkQQ('qq123'));
testBool('带空格 123 45', false, checkQQ('123 45'));
testBool('负数 -12345', false, checkQQ('-12345'));
echo "\n";

echo "[2] escapeXSS() - XSS过滤\n";
echo "-" . str_repeat("-", 78) . "\n";
test('HTML标签 <script>', '&lt;script&gt;', escapeXSS('<script>'));
test('HTML属性引号', '&quot;test&quot;', escapeXSS('"test"'));
test('单引号', '&#039;test&#039;', escapeXSS("'test'"));
test('完整XSS payload', '&lt;script&gt;alert(1)&lt;/script&gt;', escapeXSS('<script>alert(1)</script>'));
test('无害文本', 'Hello World', escapeXSS('Hello World'));
test('中文文本', '你好世界', escapeXSS('你好世界'));
echo "\n";

echo "[3] replaceSpecialChar() - 特殊字符过滤\n";
echo "-" . str_repeat("-", 78) . "\n";
test('单引号', '', replaceSpecialChar("'"));
test('双引号', '', replaceSpecialChar('"'));
test('反斜杠', '', replaceSpecialChar('\\'));
test('反引号', '', replaceSpecialChar('`'));
test('分号', '', replaceSpecialChar(';'));
test('混合特殊字符', 'testtest', replaceSpecialChar("test'\"\\`;test"));
test('正常文本', 'Hello World', replaceSpecialChar('Hello World'));
echo "\n";

echo "[4] time_tran() - 时间转换\n";
echo "-" . str_repeat("-", 78) . "\n";
$now = time();
test('刚刚(5秒前)', '5秒前', time_tran($now - 5));
test('59秒前', '59秒前', time_tran($now - 59));
test('1分钟前', '1分钟前', time_tran($now - 60));
test('59分钟前', '59分钟前', time_tran($now - 59 * 60));
test('1小时前', '1小时前', time_tran($now - 3600));
test('23小时前', '23小时前', time_tran($now - 23 * 3600));
test('1天前', '1天前', time_tran($now - 86400));
test('29天前', '29天前', time_tran($now - 29 * 86400));
test('1月前', '1月前', time_tran($now - 2592000));
test('11月前', '11月前', time_tran($now - 11 * 2592000));
test('1年前', '1年前', time_tran($now - 31536000));
test('未来时间', date('Y-m-d', $now + 86400), time_tran($now + 86400));
test('空时间', '', time_tran(0));
test('零时间戳', '', time_tran(null));
echo "\n";

echo "[5] generateCSRFToken() / verifyCSRFToken() - CSRF Token\n";
echo "-" . str_repeat("-", 78) . "\n";
$_SESSION['csrf_token'] = null;

$token = generateCSRFToken();
testBool('生成token非空', true, !empty($token));
testBool('生成token长度64字符', true, strlen($token) === 64);
testBool('验证正确token', true, verifyCSRFToken($token));
testBool('验证错误token', false, verifyCSRFToken('wrong-token'));
testBool('验证空token', false, verifyCSRFToken(''));

$_SESSION['csrf_token'] = null;
testBool('session为空时验证失败', false, verifyCSRFToken('any-token'));

$token2 = generateCSRFToken();
testBool('重新生成新token', true, $token !== $token2);
echo "\n";

echo "=" . str_repeat("-", 78) . "=\n";
echo sprintf("测试结果: %d PASS / %d FAIL\n", $pass, $fail);
echo "=" . str_repeat("-", 78) . "=\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
?>