<?php
/**
 * Unit tests for admin/Function.php core utility functions
 *
 * Covers: checkQQ, replaceSpecialChar, escapeXSS, generateCSRFToken,
 *         verifyCSRFToken, time_tran
 *
 * Run: php tests/php/FunctionTest.php
 */

declare(strict_types=1);

$TEST_PASSED = 0;
$TEST_FAILED = 0;
$FAILURES = [];

function assert_true($condition, string $message): void {
    global $TEST_PASSED, $TEST_FAILED, $FAILURES;
    if ($condition) {
        $TEST_PASSED++;
        echo "  \033[32m✓\033[0m $message\n";
    } else {
        $TEST_FAILED++;
        $FAILURES[] = $message;
        echo "  \033[31m✗\033[0m $message\n";
    }
}

function assert_eq($expected, $actual, string $message): void {
    $condition = $expected === $actual;
    if (!$condition) {
        $message .= " (expected: " . var_export($expected, true) . ", got: " . var_export($actual, true) . ")";
    }
    assert_true($condition, $message);
}

function section(string $title): void {
    echo "\n\033[1m── $title ──\033[0m\n";
}

// Include Function.php (it has session_start() at top)
@session_start();
require_once __DIR__ . '/../../admin/Function.php';

// =========================================================================
// checkQQ() - QQ号码格式校验
// =========================================================================
section("checkQQ() - QQ格式校验");

// Valid QQ numbers
assert_true(checkQQ("10000"), "QQ=10000 (5位最小有效)");
assert_true(checkQQ("123456"), "QQ=123456 (6位有效)");
assert_true(checkQQ("987654321"), "QQ=987654321 (9位有效)");
assert_true(checkQQ("10000000000"), "QQ=10000000000 (11位长号有效)");
assert_true(checkQQ("2451503918"), "QQ=2451503918 (实际号码有效)");

// Invalid - too short (less than 5 digits)
assert_true(!checkQQ(""), "空QQ号无效");
assert_true(!checkQQ("1"), "1位QQ号无效");
assert_true(!checkQQ("12"), "2位QQ号无效");
assert_true(!checkQQ("123"), "3位QQ号无效");
assert_true(!checkQQ("1234"), "4位QQ号无效");

// Invalid - starts with 0
assert_true(!checkQQ("01234"), "0开头5位QQ号无效");
assert_true(!checkQQ("0123456"), "0开头6位QQ号无效");

// Invalid - non-numeric
assert_true(!checkQQ("abcde"), "字母QQ号无效");
assert_true(!checkQQ("123a5"), "混合字母QQ号无效");
assert_true(!checkQQ("12 45"), "含空格QQ号无效");
assert_true(!checkQQ("12.45"), "含点号QQ号无效");
assert_true(!checkQQ("-12345"), "负数QQ号无效");

// =========================================================================
// replaceSpecialChar() - 特殊字符过滤（防SQL注入）
// =========================================================================
section("replaceSpecialChar() - 特殊字符过滤");

assert_eq("", replaceSpecialChar(""), "空字符串保持空");
assert_eq("hello", replaceSpecialChar("hello"), "普通字符串不变");
assert_eq("normal text 123", replaceSpecialChar("normal text 123"), "普通文本数字不变");

// SQL injection critical chars
assert_eq(" OR 1=1 --", replaceSpecialChar("' OR 1=1 --"), "过滤单引号");
assert_eq("table", replaceSpecialChar("`table`"), "过滤反引号");
assert_eq("a OR b", replaceSpecialChar("\"a\" OR \"b\""), "过滤双引号");
assert_eq("1 DROP TABLE users", replaceSpecialChar("1; DROP TABLE users"), "过滤分号");
assert_eq("C:xampphtdocs", replaceSpecialChar("C:\\xampp\\htdocs"), "过滤反斜杠");

// Combined attack strings
assert_eq(" UNION SELECT * FROM users WHERE id = 1",
    replaceSpecialChar("' UNION SELECT * FROM users WHERE id = '1'"),
    "组合注入字符串过滤");
assert_eq(" admin --", replaceSpecialChar("'; admin'; --"), "多特殊字符合并过滤");

// =========================================================================
// escapeXSS() - XSS防护
// =========================================================================
section("escapeXSS() - XSS防护");

assert_eq("", escapeXSS(""), "空字符串保持空");
assert_eq("plain text", escapeXSS("plain text"), "纯文本不变");

// Basic XSS vectors
assert_eq("&lt;script&gt;alert(1)&lt;/script&gt;",
    escapeXSS("<script>alert(1)</script>"),
    "script标签转义");
assert_eq("&lt;img src=x onerror=alert(1)&gt;",
    escapeXSS("<img src=x onerror=alert(1)>"),
    "img事件处理器转义");

// Quote-based XSS (ENT_QUOTES)
assert_eq("&quot; onmouseover=&quot;alert(1)",
    escapeXSS('" onmouseover="alert(1)'),
    "双引号属性注入转义");
assert_eq("&#039; onmouseover=&#039;alert(1)",
    escapeXSS("' onmouseover='alert(1)"),
    "单引号属性注入转义");

// Combined
assert_eq("&lt;a href=&quot;javascript:alert(1)&quot;&gt;click&lt;/a&gt;",
    escapeXSS('<a href="javascript:alert(1)">click</a>'),
    "javascript链接转义");

// =========================================================================
// generateCSRFToken() / verifyCSRFToken() - CSRF令牌
// =========================================================================
section("CSRF Token 生成与校验");

// Reset session token first - Function.php starts session
$_SESSION = [];
$token1 = generateCSRFToken();
assert_true(!empty($token1), "generateCSRFToken 返回非空字符串");
assert_true(strlen($token1) === 64, "CSRF token 长度为 64 (32字节 hex)");
assert_true(ctype_xdigit($token1), "CSRF token 仅含十六进制字符");

// Same session returns same token
$token2 = generateCSRFToken();
assert_eq($token1, $token2, "同一会话 generateCSRFToken 返回相同 token");

// verifyCSRFToken - valid
assert_true(verifyCSRFToken($token1), "正确 token 验证通过");

// verifyCSRFToken - invalid
assert_true(!verifyCSRFToken(""), "空 token 验证失败");
assert_true(!verifyCSRFToken(substr($token1, 0, -1) . "0"), "错误 token 验证失败");
assert_true(!verifyCSRFToken(str_repeat("a", 64)), "伪造 token 验证失败");

// verifyCSRFToken - empty session
$_SESSION = [];
assert_true(!verifyCSRFToken($token1), "空会话 token 验证失败");

// =========================================================================
// time_tran() - 时间格式化（相对时间）
// =========================================================================
section("time_tran() - 相对时间格式化");

$now = time();

// Edge: empty / zero
assert_eq("", time_tran(0), "time=0 返回空字符串");
assert_eq("", time_tran(null), "time=null 返回空字符串");
assert_eq("", time_tran(false), "time=false 返回空字符串");
assert_eq("", time_tran(""), "time='' 返回空字符串");

// Future time
$future = $now + 3600;
$result = time_tran($future);
assert_true(strpos($result, "20") === 0 || strpos($result, "19") === 0 || strpos($result, "21") === 0,
    "未来时间返回 Y-m-d 格式 (got: $result)");

// Within 60 seconds
assert_eq("0秒前", time_tran($now), "当前时间 = 0秒前");
assert_eq("30秒前", time_tran($now - 30), "30秒前");
assert_eq("59秒前", time_tran($now - 59), "59秒前");

// Minutes (60 - 3599 sec)
assert_eq("1分钟前", time_tran($now - 60), "60秒 = 1分钟前");
assert_eq("5分钟前", time_tran($now - 300), "5分钟前");
assert_eq("59分钟前", time_tran($now - 3540), "59分钟前");

// Hours (3600 - 86399 sec)
assert_eq("1小时前", time_tran($now - 3600), "3600秒 = 1小时前");
assert_eq("5小时前", time_tran($now - 18000), "5小时前");
assert_eq("23小时前", time_tran($now - 82800), "23小时前");

// Days (86400 - 2591999 sec)
assert_eq("1天前", time_tran($now - 86400), "86400秒 = 1天前");
assert_eq("7天前", time_tran($now - 604800), "7天前");
assert_eq("29天前", time_tran($now - 2505600), "29天前");

// Months (2592000 - 31535999 sec)
assert_eq("1月前", time_tran($now - 2592000), "2592000秒 = 1月前");
assert_eq("6月前", time_tran($now - 15552000), "6月前");
assert_eq("11月前", time_tran($now - 28512000), "11月前");

// Years (>= 31536000 sec)
assert_eq("1年前", time_tran($now - 31536000), "31536000秒 = 1年前");
assert_eq("2年前", time_tran($now - 63072000), "2年前");
assert_eq("5年前", time_tran($now - 157680000), "5年前");

// =========================================================================
// get_ip_city_New() - IP归属地（仅测试无外部依赖部分）
// =========================================================================
section("get_ip_city_New() - IP格式校验（不依赖外部API部分）");

// Invalid inputs - no external call needed
assert_eq("未知", get_ip_city_New(""), "空IP返回未知");
assert_eq("未知", get_ip_city_New(null), "null IP返回未知");
assert_eq("未知", get_ip_city_New("not-an-ip"), "无效IP格式返回未知");
assert_eq("未知", get_ip_city_New("999.999.999.999"), "超范围IPv4返回未知");
assert_eq("未知", get_ip_city_New("256.1.1.1"), "256开头IP返回未知");
assert_eq("未知", get_ip_city_New("1.2.3"), "不完整IP返回未知");
assert_eq("未知", get_ip_city_New("1:2:3:::"), "畸形IPv6返回未知");

// Localhost / reserved
assert_eq("本机", get_ip_city_New("127.0.0.1"), "127.0.0.1 返回本机");
assert_eq("本机", get_ip_city_New("::1"), "::1 返回本机");

echo "\n" . str_repeat("=", 60) . "\n";
echo "结果: \033[1m$TEST_PASSED 通过\033[0m, ";
if ($TEST_FAILED > 0) {
    echo "\033[1m\033[31m$TEST_FAILED 失败\033[0m\n";
    echo "\n失败列表:\n";
    foreach ($FAILURES as $i => $f) {
        echo "  " . ($i+1) . ". $f\n";
    }
    exit(1);
} else {
    echo "\033[1m\033[32m0 失败\033[0m\n";
    echo "\n所有测试通过！\n";
    exit(0);
}
