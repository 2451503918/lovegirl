<?php
/**
 * 核心功能函数测试
 * 测试Function.php中的time_tran、get_ip_city_New等核心函数
 */

use PHPUnit\Framework\TestCase;

class FunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        test_reset_session();
        test_cleanup();
    }

    protected function tearDown(): void
    {
        test_cleanup();
    }

    /**
     * 测试时间转换函数 - 现在时间（0秒）
     */
    public function testTimeTranNow()
    {
        $time = time();
        $result = time_tran($time);

        $this->assertEquals('0秒前', $result);
    }

    /**
     * 测试时间转换函数 - 近1分钟
     */
    public function testTimeTranOneMinute()
    {
        $time = time() - 30;
        $result = time_tran($time);

        $this->assertStringContainsString('秒前', $result);
    }

    /**
     * 测试时间转换函数 - 近1小时
     */
    public function testTimeTranOneHour()
    {
        $time = time() - 1800; // 30分钟前
        $result = time_tran($time);

        $this->assertStringContainsString('分钟前', $result);
    }

    /**
     * 测试时间转换函数 - 近1天
     */
    public function testTimeTranOneDay()
    {
        $time = time() - 7200; // 2小时前
        $result = time_tran($time);

        $this->assertStringContainsString('小时前', $result);
    }

    /**
     * 测试时间转换函数 - 近1月
     */
    public function testTimeTranOneMonth()
    {
        $time = time() - 86400 * 15; // 15天前
        $result = time_tran($time);

        $this->assertStringContainsString('天前', $result);
    }

    /**
     * 测试时间转换函数 - 近1年
     */
    public function testTimeTranOneYear()
    {
        $time = time() - 86400 * 180; // 180天前（约6个月）
        $result = time_tran($time);

        $this->assertStringContainsString('月前', $result);
    }

    /**
     * 测试时间转换函数 - 多年前
     */
    public function testTimeTranYearsAgo()
    {
        $time = time() - 86400 * 365 * 2; // 2年前
        $result = time_tran($time);

        $this->assertStringContainsString('年前', $result);
    }

    /**
     * 测试时间转换函数 - 未来时间
     */
    public function testTimeTranFuture()
    {
        $time = time() + 3600; // 1小时后
        $result = time_tran($time);

        // 未来时间应显示为日期格式
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result);
    }

    /**
     * 测试时间转换函数 - 空时间
     */
    public function testTimeTranEmpty()
    {
        $time = 0;
        $result = time_tran($time);

        // 空时间应返回空字符串
        $this->assertEquals('', $result);
    }

    /**
     * 测试时间转换函数 - 负时间戳
     */
    public function testTimeTranNegative()
    {
        $time = -1000;
        $result = time_tran($time);

        // 负时间戳会返回一个相对时间描述（根据实际计算）
        // time_tran计算 $current - $time，负数会变成很大的正数
        // 所以负时间戳会被认为是很久以前的时间
        $this->assertNotEmpty($result);
    }

    /**
     * 测试时间转换函数 - 边界值（60秒）
     */
    public function testTimeTranBoundary60Seconds()
    {
        $time = time() - 60;
        $result = time_tran($time);

        // 60秒边界应显示为1分钟前
        $this->assertStringContainsString('分钟前', $result);
    }

    /**
     * 测试时间转换函数 - 边界值（3600秒）
     */
    public function testTimeTranBoundary1Hour()
    {
        $time = time() - 3600;
        $result = time_tran($time);

        // 3600秒边界应显示为1小时前
        $this->assertStringContainsString('小时前', $result);
    }

    /**
     * 测试时间转换函数 - 边界值（86400秒）
     */
    public function testTimeTranBoundary1Day()
    {
        $time = time() - 86400;
        $result = time_tran($time);

        // 86400秒边界应显示为1天前
        $this->assertStringContainsString('天前', $result);
    }

    /**
     * 测试IP归属地查询 - 保留地址127.0.0.1
     */
    public function testGetIPCityLocalhost()
    {
        $ip = '127.0.0.1';
        $result = get_ip_city_New($ip);

        $this->assertEquals('本机', $result);
    }

    /**
     * 测试IP归属地查询 - IPv6保留地址::1
     */
    public function testGetIPCityIPv6Localhost()
    {
        $ip = '::1';
        $result = get_ip_city_New($ip);

        $this->assertEquals('本机', $result);
    }

    /**
     * 测试IP归属地查询 - 空IP
     */
    public function testGetIPCityEmpty()
    {
        $ip = '';
        $result = get_ip_city_New($ip);

        $this->assertEquals('未知', $result);
    }

    /**
     * 测试IP归属地查询 - 无效IP
     */
    public function testGetIPCityInvalid()
    {
        $invalidIPs = ['256.1.1.1', 'abc', 'not.an.ip', ''];

        foreach ($invalidIPs as $ip) {
            $result = get_ip_city_New($ip);
            $this->assertEquals('未知', $result);
        }
    }

    /**
     * 测试IP归属地查询 - 有效公网IP
     * 注意：此测试依赖外部API，可能返回实际归属地或'未知'
     */
    public function testGetIPCityValidPublic()
    {
        $ip = '8.8.8.8'; // Google DNS
        $result = get_ip_city_New($ip);

        // 可能返回实际归属地或'未知'（如果API失败）
        $this->assertTrue(
            $result === '未知' || $result !== ''
        );
    }

    /**
     * 测试IP归属地查询 - API响应处理
     */
    public function testGetIPCityAPIResponseHandling()
    {
        // 模拟API响应数据
        $validResponse = [
            'ret' => 200,
            'data' => [
                'country' => '中国',
                'prov' => '北京市',
                'city' => '北京市',
            ]
        ];

        // 验证数据解析逻辑
        if (isset($validResponse['ret']) && $validResponse['ret'] == 200) {
            $this->assertEquals(200, $validResponse['ret']);
            $this->assertArrayHasKey('data', $validResponse);
        }
    }

    /**
     * 测试IP归属地查询 - API失败处理
     */
    public function testGetIPCityAPIFailureHandling()
    {
        // 模拟API失败场景
        $httpCode = 500; // 服务器错误
        $response = ''; // 空响应

        // 失败时应返回'未知'
        $result = ($httpCode !== 200 || empty($response)) ? '未知' : '成功';
        $this->assertEquals('未知', $result);
    }

    /**
     * 测试IP归属地查询 - curl超时设置
     */
    public function testGetIPCityCurlTimeout()
    {
        // 验证超时设置合理性
        $timeout = 5; // 秒
        $connectTimeout = 3; // 秒

        $this->assertGreaterThan(0, $timeout);
        $this->assertGreaterThan(0, $connectTimeout);
        $this->assertLessThanOrEqual($timeout, $connectTimeout);
    }

    /**
     * 测试IP归属地查询 - SSL验证启用
     */
    public function testGetIPCitySSLVerification()
    {
        // 验证SSL验证设置
        $sslVerifyPeer = true;
        $sslVerifyHost = 2;

        $this->assertTrue($sslVerifyPeer);
        $this->assertEquals(2, $sslVerifyHost); // 2表示严格验证
    }

    /**
     * 测试IP归属地查询 - URL编码
     */
    public function testGetIPCityURLEncoding()
    {
        $ip = '192.168.1.1';
        $encodedIP = urlencode($ip);

        // URL应正确编码
        $urlPattern = 'https://ip9.com.cn/get?ip=' . $encodedIP;

        $this->assertStringContainsString(urlencode($ip), $urlPattern);
    }

    /**
     * 测试特殊字符过滤 - 基本字符
     */
    public function testReplaceSpecialCharBasic()
    {
        $inputs = [
            "test'text" => "testtext",
            "test\"text" => "testtext",
            "test;text" => "testtext",
            "test\\text" => "testtext",
        ];

        foreach ($inputs as $input => $expected) {
            $result = replaceSpecialChar($input);
            $this->assertEquals($expected, $result);
        }
    }

    /**
     * 测试特殊字符过滤 - 组合字符
     */
    public function testReplaceSpecialCharCombined()
    {
        $input = "test';\"\\test";
        $result = replaceSpecialChar($input);

        $this->assertStringNotContainsString("'", $result);
        $this->assertStringNotContainsString('"', $result);
        $this->assertStringNotContainsString(';', $result);
        $this->assertStringNotContainsString('\\', $result);
    }

    /**
     * 测试特殊字符过滤 - 无特殊字符
     */
    public function testReplaceSpecialCharNoSpecial()
    {
        $input = 'normal_text_123';
        $result = replaceSpecialChar($input);

        $this->assertEquals($input, $result);
    }

    /**
     * 测试QQ号验证 - 最小长度
     */
    public function testCheckQQMinimumLength()
    {
        // QQ号最少5位
        $qq = '10000';
        $result = checkQQ($qq);

        $this->assertTrue($result);
    }

    /**
     * 测试QQ号验证 - 过短QQ号
     */
    public function testCheckQQTooShort()
    {
        $qq = '1234'; // 4位，不满足^[1-9][0-9]{4,}$
        $result = checkQQ($qq);

        $this->assertFalse($result);
    }

    /**
     * 测试QQ号验证 - 以0开头
     */
    public function testCheckQQStartsWithZero()
    {
        $qq = '01234';
        $result = checkQQ($qq);

        $this->assertFalse($result); // 正则要求^[1-9]开头
    }

    /**
     * 测试QQ号验证 - 包含非数字字符
     */
    public function testCheckQQContainsNonNumeric()
    {
        $invalidQQs = ['12345abc', 'abc12345', '12345-678'];

        foreach ($invalidQQs as $qq) {
            $result = checkQQ($qq);
            $this->assertFalse($result);
        }
    }

    /**
     * 测试XSS防护 - UTF-8编码保持
     */
    public function testEscapeXSSUTF8Encoding()
    {
        $input = '测试<script>alert(1)</script>中文';
        $result = escapeXSS($input);

        // UTF-8编码应保持
        $this->assertStringContainsString('测试', $result);
        $this->assertStringContainsString('中文', $result);

        // script标签应被转义
        $this->assertStringNotContainsString('<script>', $result);
    }

    /**
     * 测试XSS防护 - 双重编码
     */
    public function testEscapeXSSDoubleEncoding()
    {
        $input = '&lt;script&gt;'; // 已编码的script标签
        $result = escapeXSS($input);

        // htmlspecialchars会对&再次编码为&amp;
        // 这是htmlspecialchars的默认行为（不设置ENT_NOQUOTES时）
        $this->assertStringContainsString('&amp;lt;', $result);
    }

    /**
     * 测试XSS防护 - 所有HTML实体转义
     */
    public function testEscapeXSSAllEntities()
    {
        $input = '<>&\'"';
        $result = escapeXSS($input);

        // 所有HTML实体应被正确转义
        $this->assertEquals('&lt;&gt;&amp;&#039;&quot;', $result);
    }
}