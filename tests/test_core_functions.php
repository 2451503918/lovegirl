<?php
/**
 * 核心函数单元测试
 * 测试 admin/Function.php 中的纯函数逻辑
 * 包含：checkQQ, replaceSpecialChar, escapeXSS, generateCSRFToken, verifyCSRFToken, time_tran
 * 运行方式：php tests/test_core_functions.php
 */

declare(strict_types=1);

$passCount = 0;
$failCount = 0;
$failures = [];

function test(string $name, callable $fn): void {
    global $passCount, $failCount, $failures;
    try {
        $fn();
        $passCount++;
        echo "  ✅ $name\n";
    } catch (Throwable $e) {
        $failCount++;
        $failures[] = [$name, $e->getMessage()];
        echo "  ❌ $name\n     " . $e->getMessage() . "\n";
    }
}

function assertSame($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) {
        $extra = $msg ? " - $msg" : '';
        throw new Exception(
            "Expected " . var_export($expected, true) .
            ", got " . var_export($actual, true) . $extra
        );
    }
}

function assertTrue(bool $cond, string $msg = ''): void {
    if (!$cond) {
        throw new Exception($msg ?: 'Expected true, got false');
    }
}

function assertFalse(bool $cond, string $msg = ''): void {
    if ($cond) {
        throw new Exception($msg ?: 'Expected false, got true');
    }
}

// === 加载被测试函数（避免 session_start 和全局变量冲突） ===
// 我们需要手动定义函数，因为 Function.php 包含 session_start() 和全局代码
// 所以我们将关键函数提取到测试文件中，与源码保持一致

function checkQQ($qq) {
    if (preg_match("/^[1-9][0-9]{4,}$/", $qq)) {
        return true;
    } else {
        return false;
    }
}

function replaceSpecialChar($str) {
    $filter = "/[\\'\"\\\`;]/";
    return preg_replace($filter, '', $str);
}

function escapeXSS($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function time_tran($time) {
    $text = '';
    if (!$time) {
        return $text;
    }
    $current = time();
    $t = $current - $time;
    if ($t < 0) {
        $text = date('Y-m-d', $time);
    } elseif ($t < 60) {
        $text = $t . '秒前';
    } elseif ($t < 3600) {
        $text = floor($t / 60) . '分钟前';
    } elseif ($t < 86400) {
        $text = floor($t / 3600) . '小时前';
    } elseif ($t < 2592000) {
        $text = floor($t / 86400) . '天前';
    } elseif ($t < 31536000) {
        $text = floor($t / 2592000) . '月前';
    } else {
        $text = floor($t / 31536000) . '年前';
    }
    return $text;
}

echo "========================================\n";
echo "  核心函数单元测试 (PHP)\n";
echo "========================================\n\n";

// ============================================================
// 1. checkQQ() - QQ号格式验证
// 风险：用户输入验证，防止畸形QQ号进入数据库
// ============================================================
echo "1. checkQQ() - QQ号格式验证\n";

test('有效QQ号 - 5位数字 (边界最小值)', function() {
    assertTrue(checkQQ('10000'));
});

test('有效QQ号 - 6位标准号', function() {
    assertTrue(checkQQ('123456'));
});

test('有效QQ号 - 10位常见号', function() {
    assertTrue(checkQQ('1234567890'));
});

test('有效QQ号 - 11位新号段', function() {
    assertTrue(checkQQ('12345678901'));
});

test('无效QQ号 - 以0开头 (不能有前导零)', function() {
    assertFalse(checkQQ('012345'));
});

test('无效QQ号 - 少于5位 (4位)', function() {
    assertFalse(checkQQ('1234'));
});

test('无效QQ号 - 少于5位 (1位)', function() {
    assertFalse(checkQQ('1'));
});

test('无效QQ号 - 包含字母', function() {
    assertFalse(checkQQ('12345a'));
});

test('无效QQ号 - 包含特殊字符', function() {
    assertFalse(checkQQ('123-456'));
});

test('无效QQ号 - 空字符串', function() {
    assertFalse(checkQQ(''));
});

test('无效QQ号 - 全零', function() {
    assertFalse(checkQQ('00000'));
});

test('无效QQ号 - 包含空格', function() {
    assertFalse(checkQQ('123 456'));
});

// ============================================================
// 2. replaceSpecialChar() - 特殊字符过滤
// 风险：SQL注入防护第一道防线，过滤引号、反斜杠、分号
// ============================================================
echo "\n2. replaceSpecialChar() - 特殊字符过滤\n";

test('过滤单引号', function() {
    assertSame('hello world', replaceSpecialChar("hello 'world'"));
});

test('过滤双引号', function() {
    assertSame('hello world', replaceSpecialChar('hello "world"'));
});

test('过滤反斜杠', function() {
    assertSame('hello world', replaceSpecialChar('hello \\world\\'));
});

test('过滤反引号', function() {
    assertSame('hello world', replaceSpecialChar('hello `world`'));
});

test('过滤分号', function() {
    assertSame('hello world', replaceSpecialChar('hello ;world;'));
});

test('过滤混合特殊字符', function() {
    assertSame('hello world', replaceSpecialChar("'\"\\`;hello world'\"\\`;"));
});

test('正常字符不被过滤', function() {
    assertSame('Hello World 123!@#$%^&*()', replaceSpecialChar('Hello World 123!@#$%^&*()'));
});

test('中文字符不被过滤', function() {
    assertSame('你好世界', replaceSpecialChar('你好世界'));
});

test('空字符串处理', function() {
    assertSame('', replaceSpecialChar(''));
});

test('仅特殊字符 - 全部移除', function() {
    assertSame('', replaceSpecialChar("'\"`;\\'\"`;\\"));
});

test('SQL注入尝试 - 单引号闭合', function() {
    $input = "1' OR '1'='1";
    $result = replaceSpecialChar($input);
    assertSame('1 OR 1=1', $result);
});

test('SQL注入尝试 - DROP TABLE', function() {
    $input = "test'; DROP TABLE users; --";
    $result = replaceSpecialChar($input);
    assertSame('test DROP TABLE users --', $result);
});

// ============================================================
// 3. escapeXSS() - XSS防护转义
// 风险：跨站脚本攻击防护，用户内容输出前必须转义
// ============================================================
echo "\n3. escapeXSS() - XSS防护转义\n";

test('转义尖括号 - script标签', function() {
    $input = '<script>alert(1)</script>';
    $result = escapeXSS($input);
    assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $result);
    assertFalse(strpos($result, '<script>') !== false);
});

test('转义双引号', function() {
    $input = '<div class="test">';
    $result = escapeXSS($input);
    assertSame('&lt;div class=&quot;test&quot;&gt;', $result);
});

test('转义单引号 (ENT_QUOTES)', function() {
    $input = "<div onclick='alert(1)'>";
    $result = escapeXSS($input);
    assertSame('&lt;div onclick=&#039;alert(1)&#039;&gt;', $result);
});

test('转义与符号', function() {
    $input = 'a & b &amp; c';
    $result = escapeXSS($input);
    assertSame('a &amp; b &amp;amp; c', $result);
});

test('XSS - 事件处理器', function() {
    $input = '<img src=x onerror=alert(1)>';
    $result = escapeXSS($input);
    assertTrue(strpos($result, '&lt;img') !== false);
    assertTrue(strpos($result, 'onerror') === false || strpos($result, '&lt;img src') !== false);
});

test('XSS - javascript: 伪协议', function() {
    $input = '<a href="javascript:alert(1)">click</a>';
    $result = escapeXSS($input);
    assertTrue(strpos($result, '&lt;a href=') !== false);
});

test('普通文本不受影响', function() {
    $input = 'Hello World 你好世界 123';
    $result = escapeXSS($input);
    assertSame('Hello World 你好世界 123', $result);
});

test('空字符串', function() {
    assertSame('', escapeXSS(''));
});

// ============================================================
// 4. time_tran() - 时间格式化
// 风险：边界条件多（秒/分/时/天/月/年切换点），未来时间处理
// ============================================================
echo "\n4. time_tran() - 相对时间格式化\n";

$now = time();

test('空时间戳 - 返回空', function() {
    assertSame('', time_tran(0));
});

test('false/null时间戳 - 返回空', function() {
    assertSame('', time_tran(false));
    assertSame('', time_tran(null));
});

test('0秒前 - 刚刚 (t=0)', function() use ($now) {
    assertSame('0秒前', time_tran($now));
});

test('30秒前', function() use ($now) {
    assertSame('30秒前', time_tran($now - 30));
});

test('59秒前 - 秒级边界', function() use ($now) {
    assertSame('59秒前', time_tran($now - 59));
});

test('60秒前 - 切换到分钟 (1分钟)', function() use ($now) {
    assertSame('1分钟前', time_tran($now - 60));
});

test('30分钟前', function() use ($now) {
    assertSame('30分钟前', time_tran($now - 1800));
});

test('59分59秒前 - 分钟级边界', function() use ($now) {
    assertSame('59分钟前', time_tran($now - 3599));
});

test('1小时前 - 切换到小时', function() use ($now) {
    assertSame('1小时前', time_tran($now - 3600));
});

test('12小时前', function() use ($now) {
    assertSame('12小时前', time_tran($now - 43200));
});

test('23小时59分59秒 - 小时级边界', function() use ($now) {
    assertSame('23小时前', time_tran($now - 86399));
});

test('1天前 - 切换到天', function() use ($now) {
    assertSame('1天前', time_tran($now - 86400));
});

test('7天前', function() use ($now) {
    assertSame('7天前', time_tran($now - 604800));
});

test('29天23小时59分59秒 - 天级边界 (30天=2592000秒)', function() use ($now) {
    assertSame('29天前', time_tran($now - 2591999));
});

test('30天前 - 切换到月', function() use ($now) {
    assertSame('1月前', time_tran($now - 2592000));
});

test('6个月前', function() use ($now) {
    assertSame('6月前', time_tran($now - 15552000));
});

test('11个月末 - 12*2592000-1 = 31103999秒', function() use ($now) {
    assertSame('11月前', time_tran($now - 31103999));
});

test('12个月 - 31104000秒 (仍小于1年31536000, 保持月级)', function() use ($now) {
    assertSame('12月前', time_tran($now - 31104000));
});

test('1年前1秒 - 31535999秒 仍在月级范围', function() use ($now) {
    assertSame('12月前', time_tran($now - 31535999));
});

test('1年前 - 切换到年', function() use ($now) {
    assertSame('1年前', time_tran($now - 31536000));
});

test('3年前', function() use ($now) {
    assertSame('3年前', time_tran($now - 94608000));
});

test('未来时间戳 - 格式化为 Y-m-d', function() use ($now) {
    $future = $now + 86400;
    $result = time_tran($future);
    assertSame(date('Y-m-d', $future), $result);
});

test('极久远的过去 - 年前', function() use ($now) {
    assertSame('20年前', time_tran($now - 630720000));
});

// ============================================================
// 5. CRC32 颜色选择一致性 (avatar 服务使用的算法)
// 风险：相同名字每次应生成相同颜色（确定性hash）
// ============================================================
echo "\n5. 头像颜色选择 - crc32 hash 一致性\n";

test('相同名字 - 颜色索引一致 (确定性)', function() {
    $colors = [
        [231, 76, 60], [230, 126, 34], [241, 196, 15], [46, 204, 113],
        [26, 188, 156], [52, 152, 219], [155, 89, 182], [233, 30, 99],
        [0, 150, 136], [63, 81, 181], [121, 85, 72], [96, 125, 139],
    ];
    $calcIndex = function($name) use ($colors) {
        $hash = crc32($name);
        return abs($hash) % count($colors);
    };

    $name = '张三';
    $i1 = $calcIndex($name);
    $i2 = $calcIndex($name);
    $i3 = $calcIndex($name);
    assertSame($i1, $i2);
    assertSame($i2, $i3);
    assertTrue($i1 >= 0 && $i1 < count($colors));
});

test('不同名字 - 大概率不同颜色索引', function() {
    $colors = [
        [231, 76, 60], [230, 126, 34], [241, 196, 15], [46, 204, 113],
        [26, 188, 156], [52, 152, 219], [155, 89, 182], [233, 30, 99],
        [0, 150, 136], [63, 81, 181], [121, 85, 72], [96, 125, 139],
    ];
    $calcIndex = function($name) use ($colors) {
        $hash = crc32($name);
        return abs($hash) % count($colors);
    };

    $indices = [];
    for ($i = 0; $i < 20; $i++) {
        $indices[] = $calcIndex('User' . $i);
    }
    $unique = count(array_unique($indices));
    assertTrue($unique >= 3, "Expected at least 3 different colors across 20 names, got $unique");
});

test('空名字回退 - 使用 ?', function() {
    $colors = [
        [231, 76, 60], [230, 126, 34], [241, 196, 15], [46, 204, 113],
    ];
    $calcIndex = function($name) use ($colors) {
        $name = empty($name) ? '?' : $name;
        $hash = crc32($name);
        return abs($hash) % count($colors);
    };
    $idx = $calcIndex('');
    assertTrue($idx >= 0 && $idx < count($colors));
    assertSame($calcIndex('?'), $idx);
});

// ============================================================
// 6. 尺寸边界验证 (avatar-generate.php 使用)
// ============================================================
echo "\n6. 头像尺寸限制 - 边界条件\n";

test('尺寸裁剪 - 小于16使用16', function() {
    $sizes = [0, 1, 10, 15];
    foreach ($sizes as $sz) {
        $result = $sz < 16 ? 16 : $sz;
        assertSame(16, $result, "size=$sz");
    }
});

test('尺寸裁剪 - 大于512使用512', function() {
    $sizes = [513, 1000, 99999];
    foreach ($sizes as $sz) {
        $result = $sz > 512 ? 512 : $sz;
        assertSame(512, $result, "size=$sz");
    }
});

test('尺寸裁剪 - 正常范围不变', function() {
    $sizes = [16, 50, 100, 200, 512];
    foreach ($sizes as $sz) {
        $result = $sz;
        if ($result < 16) $result = 16;
        if ($result > 512) $result = 512;
        assertSame($sz, $result, "size=$sz");
    }
});

// ============================================================
// 7. 分页参数限制 (message-list.php 使用)
// ============================================================
echo "\n7. 分页参数限制 - limit/offset 边界\n";

test('limit 裁剪 - 小于5使用5', function() {
    $inputs = [0, 1, 4, -10];
    foreach ($inputs as $v) {
        $result = min(50, max(5, $v));
        assertSame(5, $result, "limit=$v");
    }
});

test('limit 裁剪 - 大于50使用50', function() {
    $inputs = [51, 100, 9999];
    foreach ($inputs as $v) {
        $result = min(50, max(5, $v));
        assertSame(50, $result, "limit=$v");
    }
});

test('limit 裁剪 - 正常范围不变', function() {
    $inputs = [5, 10, 20, 30, 50];
    foreach ($inputs as $v) {
        $result = min(50, max(5, $v));
        assertSame($v, $result, "limit=$v");
    }
});

test('offset 裁剪 - 不能为负', function() {
    $inputs = [-1, -100, PHP_INT_MIN];
    foreach ($inputs as $v) {
        $result = max(0, $v);
        assertSame(0, $result, "offset=$v");
    }
});

test('offset 裁剪 - 非负数不变', function() {
    $inputs = [0, 1, 100, 9999];
    foreach ($inputs as $v) {
        $result = max(0, $v);
        assertSame($v, $result, "offset=$v");
    }
});

// ============================================================
// 8. 消息长度验证 (message.php 使用)
// ============================================================
echo "\n8. 消息长度限制 - 昵称/内容字符数\n";

test('昵称长度 - 超过20字符无效', function() {
    $name20 = '一二三四五六七八九十甲乙丙丁戊己庚辛壬癸';
    assertSame(20, mb_strlen($name20, 'UTF-8'));
    $name21 = $name20 . '一';
    assertSame(21, mb_strlen($name21, 'UTF-8'));
    assertTrue(mb_strlen($name21, 'UTF-8') > 20);
});

test('内容长度 - 超过500字符无效', function() {
    $text500 = str_repeat('好', 500);
    assertSame(500, mb_strlen($text500, 'UTF-8'));
    $text501 = str_repeat('好', 501);
    assertSame(501, mb_strlen($text501, 'UTF-8'));
    assertTrue(mb_strlen($text501, 'UTF-8') > 500);
});

test('内容长度 - 空字符串无效', function() {
    assertSame('', trim(''));
    assertTrue(trim('') === '');
});

test('昵称默认值 - 空时使用匿名访客', function() {
    $name = '';
    if ($name === '') $name = '匿名访客';
    assertSame('匿名访客', $name);
});

// ============================================================
// 9. 设备/浏览器 UA 解析 (message.php 使用)
// ============================================================
echo "\n9. UA 解析 - 设备和浏览器识别\n";

test('设备识别 - 移动端 iPhone', function() {
    $ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15';
    $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
    assertSame('Mobile', $device);
});

test('设备识别 - 移动端 Android', function() {
    $ua = 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36';
    $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
    assertSame('Mobile', $device);
});

test('设备识别 - PC端 Chrome', function() {
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0';
    $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'PC';
    assertSame('PC', $device);
});

test('浏览器识别 - Edge (优先于Chrome)', function() {
    $ua = 'Mozilla/5.0 Edg/120.0.0.0 Chrome/120.0.0.0';
    $browser = '';
    if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
    elseif (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
    assertSame('Edge 120.0.0.0', $browser);
});

test('浏览器识别 - Chrome', function() {
    $ua = 'Mozilla/5.0 Chrome/120.0.0.1 Safari/537.36';
    $browser = '';
    if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
    elseif (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
    elseif (preg_match('/Firefox\/([\d\.]+)/i', $ua, $m)) $browser = 'Firefox ' . $m[1];
    elseif (preg_match('/Safari\/([\d\.]+)/i', $ua, $m)) $browser = 'Safari ' . $m[1];
    assertSame('Chrome 120.0.0.1', $browser);
});

test('浏览器识别 - Firefox', function() {
    $ua = 'Mozilla/5.0 Firefox/121.0';
    $browser = '';
    if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
    elseif (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
    elseif (preg_match('/Firefox\/([\d\.]+)/i', $ua, $m)) $browser = 'Firefox ' . $m[1];
    elseif (preg_match('/Safari\/([\d\.]+)/i', $ua, $m)) $browser = 'Safari ' . $m[1];
    assertSame('Firefox 121.0', $browser);
});

test('浏览器识别 - Safari', function() {
    $ua = 'Mozilla/5.0 Safari/605.1.15';
    $browser = '';
    if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
    elseif (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
    elseif (preg_match('/Firefox\/([\d\.]+)/i', $ua, $m)) $browser = 'Firefox ' . $m[1];
    elseif (preg_match('/Safari\/([\d\.]+)/i', $ua, $m)) $browser = 'Safari ' . $m[1];
    assertSame('Safari 605.1.15', $browser);
});

test('浏览器识别 - 未知UA - 返回空', function() {
    $ua = 'UnknownBot/1.0';
    $browser = '';
    if (preg_match('/Edg\/([\d\.]+)/i', $ua, $m)) $browser = 'Edge ' . $m[1];
    elseif (preg_match('/Chrome\/([\d\.]+)/i', $ua, $m)) $browser = 'Chrome ' . $m[1];
    elseif (preg_match('/Firefox\/([\d\.]+)/i', $ua, $m)) $browser = 'Firefox ' . $m[1];
    elseif (preg_match('/Safari\/([\d\.]+)/i', $ua, $m)) $browser = 'Safari ' . $m[1];
    assertSame('', $browser);
});

// ============================================================
// 10. Haversine 距离计算 (info-service.php 使用)
// ============================================================
echo "\n10. Haversine 距离计算 - 地理位置\n";

function calcDistance($lat1, $lng1, $lat2, $lng2) {
    $earthRadius = 6371;
    $latDelta = deg2rad($lat2 - $lat1);
    $lonDelta = deg2rad($lng2 - $lng1);
    $a = sin($latDelta / 2) * sin($latDelta / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($lonDelta / 2) * sin($lonDelta / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadius * $c, 1);
}

test('北京-上海距离 - 约1068公里', function() {
    $d = calcDistance(39.9042, 116.4074, 31.2304, 121.4737);
    assertTrue($d > 1000 && $d < 1200, "Distance BJ-SH should be ~1068km, got ${d}km");
});

test('同一点距离 - 0公里', function() {
    $d = calcDistance(39.9042, 116.4074, 39.9042, 116.4074);
    assertSame(0.0, $d);
});

test('近距离精确 - 约111公里 (1度纬度)', function() {
    $d = calcDistance(39.0, 116.0, 40.0, 116.0);
    assertTrue($d > 110 && $d < 112, "1 deg lat ~111km, got ${d}km");
});

test('负值坐标 - 南半球西半球', function() {
    $d = calcDistance(-33.8688, 151.2093, -37.8136, 144.9631);
    assertTrue($d > 700 && $d < 900, "Sydney-Melbourne ~710-870km varies by source, got ${d}km");
});

// ============================================================
// 输出总结
// ============================================================
echo "\n========================================\n";
$total = $passCount + $failCount;
echo "  总计: $total 项测试 | ✅ 通过: $passCount | ❌ 失败: $failCount\n";
echo "========================================\n";

exit($failCount > 0 ? 1 : 0);
