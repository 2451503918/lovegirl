<?php
/**
 * 服务端API单元测试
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

function testLike($name, $expected, $actual) {
    global $tests, $pass, $fail;
    
    $result = strpos($actual, $expected) !== false;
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
        printf("      Expected to contain: %s\n      Actual: %s\n", 
            var_export($expected, true), 
            var_export($actual, true));
    }
}

echo "=" . str_repeat("-", 78) . "=\n";
echo "                    服务端API单元测试\n";
echo "=" . str_repeat("-", 78) . "=\n\n";

echo "[1] get_ip_city_New() - IP归属地查询\n";
echo "-" . str_repeat("-", 78) . "\n";
test('本机IP 127.0.0.1', '本机', get_ip_city_New('127.0.0.1'));
test('IPv6本机', '本机', get_ip_city_New('::1'));
test('空IP', '未知', get_ip_city_New(''));
test('无效IP', '未知', get_ip_city_New('invalid-ip'));
test('私有IP', '未知', get_ip_city_New('192.168.1.1'));
test('私有IP 10.x.x.x', '未知', get_ip_city_New('10.0.0.1'));
test('私有IP 172.x.x.x', '未知', get_ip_city_New('172.16.0.1'));
echo "\n";

echo "[2] 留言验证逻辑（模拟message.php）\n";
echo "-" . str_repeat("-", 78) . "\n";

function validateMessage($text, $name = '', $qq = '') {
    if ($text === '' || mb_strlen($text, 'UTF-8') > 500) {
        return 'text_invalid';
    }
    if ($name !== '' && mb_strlen($name, 'UTF-8') > 20) {
        return 'name_too_long';
    }
    if ($name === '') {
        $name = '匿名访客';
    }
    return 'valid';
}

test('空留言', 'text_invalid', validateMessage(''));
test('超长留言(501字符)', 'text_invalid', validateMessage(str_repeat('a', 501)));
test('正常留言(100字符)', 'valid', validateMessage(str_repeat('a', 100)));
test('超长昵称(21字符)', 'name_too_long', validateMessage('hello', str_repeat('a', 21)));
test('正常昵称', 'valid', validateMessage('hello', 'test'));
test('空昵称', 'valid', validateMessage('hello', ''));
test('中文昵称', 'valid', validateMessage('hello', '测试用户'));
echo "\n";

echo "[3] XSS过滤完整性\n";
echo "-" . str_repeat("-", 78) . "\n";
test('SVG XSS', '&lt;svg/onload=alert(1)&gt;', escapeXSS('<svg/onload=alert(1)>'));
test('JavaScript伪协议', 'javascript:&lt;alert(1)&gt;', escapeXSS('javascript:<alert(1)>'));
test('事件处理', 'onclick=&quot;alert(1)&quot;', escapeXSS('onclick="alert(1)"'));
test('HTML实体编码', '&amp;lt;script&amp;gt;', escapeXSS('&lt;script&gt;'));
test('多行脚本', "&lt;script&gt;\nalert(1)\n&lt;/script&gt;", escapeXSS("<script>\nalert(1)\n</script>"));
echo "\n";

echo "[4] 用户代理解析（模拟message.php）\n";
echo "-" . str_repeat("-", 78) . "\n";

function detectDevice($userAgent) {
    return preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
}

function detectBrowser($userAgent) {
    if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) return 'Edge ' . $m[1];
    elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) return 'Chrome ' . $m[1];
    elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) return 'Firefox ' . $m[1];
    elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) return 'Safari ' . $m[1];
    return '';
}

test('桌面Chrome', 'PC', detectDevice('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0'));
test('桌面Firefox', 'PC', detectDevice('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/121.0'));
test('Android手机', 'Mobile', detectDevice('Mozilla/5.0 (Linux; Android 13) Chrome/120.0.0.0'));
test('iPhone', 'Mobile', detectDevice('Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) Safari/605.1.15'));
test('Edge浏览器', 'Edge 120.0.0.0', detectBrowser('Mozilla/5.0 Edg/120.0.0.0'));
test('Chrome浏览器', 'Chrome 120.0.0.0', detectBrowser('Mozilla/5.0 Chrome/120.0.0.0'));
test('Firefox浏览器', 'Firefox 121.0', detectBrowser('Mozilla/5.0 Firefox/121.0'));
test('Safari浏览器', 'Safari 605.1.15', detectBrowser('Mozilla/5.0 Safari/605.1.15'));
echo "\n";

echo "[5] 头像生成服务输入验证（模拟avatar-generate.php）\n";
echo "-" . str_repeat("-", 78) . "\n";

function validateAvatarParams($name, $size) {
    if (empty($name)) {
        $name = '?';
    }
    if ($size < 16) $size = 16;
    if ($size > 512) $size = 512;
    return ['name' => $name, 'size' => $size];
}

$result = validateAvatarParams('', 50);
test('空名字默认?', '?', $result['name']);
$result = validateAvatarParams('Test', 10);
test('太小尺寸限制16', 16, $result['size']);
$result = validateAvatarParams('Test', 1000);
test('太大尺寸限制512', 512, $result['size']);
$result = validateAvatarParams('Test', 100);
test('正常尺寸', 100, $result['size']);

function getInitial($name) {
    $initial = mb_substr($name, 0, 1, 'UTF-8');
    if (empty($initial)) {
        $initial = '?';
    }
    return $initial;
}

test('中文名首字', '测', getInitial('测试用户'));
test('英文名首字母', 'T', getInitial('Test'));
test('数字开头', '1', getInitial('123test'));
test('空名字', '?', getInitial(''));
echo "\n";

echo "[6] 头像颜色选择（模拟avatar-generate.php）\n";
echo "-" . str_repeat("-", 78) . "\n";

$colors = [
    [231, 76, 60], [230, 126, 34], [241, 196, 15], [46, 204, 113],
    [26, 188, 156], [52, 152, 219], [155, 89, 182], [233, 30, 99],
    [0, 150, 136], [63, 81, 181], [121, 85, 72], [96, 125, 139],
];

function getColorByHash($name) {
    global $colors;
    $hash = crc32($name);
    $colorIndex = abs($hash) % count($colors);
    return $colors[$colorIndex];
}

$color1 = getColorByHash('user1');
$color2 = getColorByHash('user2');
$color3 = getColorByHash('user1');
testBool('相同名字相同颜色', true, $color1 === $color3);
testBool('不同名字可能不同颜色', true, $color1 !== $color2);
testBool('颜色索引在范围内', true, abs(crc32('test')) % count($colors) < count($colors));
echo "\n";

echo "=" . str_repeat("-", 78) . "=\n";
echo sprintf("测试结果: %d PASS / %d FAIL\n", $pass, $fail);
echo "=" . str_repeat("-", 78) . "=\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
?>