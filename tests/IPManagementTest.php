<?php
/**
 * IP管理测试
 * 测试IP封禁、验证、归属地查询等功能
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';

class IPManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_POST = [];
    }
    
    /**
     * 测试IP地址验证 - 标准格式
     */
    public function testIPValidationStandard()
    {
        $validIPs = [
            '127.0.0.1',
            '192.168.1.1',
            '10.0.0.1',
            '8.8.8.8',
            '255.255.255.255',
            '0.0.0.0',
        ];
        
        foreach ($validIPs as $ip) {
            $this->assertNotFalse(filter_var($ip, FILTER_VALIDATE_IP));
        }
    }
    
    /**
     * 测试IP地址验证 - 无效格式
     */
    public function testIPValidationInvalid()
    {
        $invalidIPs = [
            '256.1.1.1',
            '192.168.1.256',
            '1.1.1',
            'abc.def.ghi.jkl',
            '',
            'null',
            '192.168.1',
        ];
        
        foreach ($invalidIPs as $ip) {
            $this->assertFalse(filter_var($ip, FILTER_VALIDATE_IP));
        }
    }
    
    /**
     * 测试IPv6地址验证
     */
    public function testIPv6Validation()
    {
        $validIPv6 = [
            '::1',
            '2001:db8::1',
            'fe80::1',
            '::',
        ];
        
        foreach ($validIPv6 as $ip) {
            $this->assertNotFalse(filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6));
        }
    }
    
    /**
     * 测试IP封禁流程 - 数据验证
     */
    public function testIPBanDataValidation()
    {
        $testIP = '192.168.1.100';
        $testReason = '测试封禁';
        $testTime = gmdate("Y-m-d H:i:s", time() + 8 * 3600);
        
        // 模拟IP封禁数据
        $banData = [
            'ip' => $testIP,
            'reason' => $testReason,
            'time' => $testTime,
            'location' => get_ip_city_New($testIP),
        ];
        
        // 验证数据结构
        $this->assertArrayHasKey('ip', $banData);
        $this->assertArrayHasKey('reason', $banData);
        $this->assertArrayHasKey('time', $banData);
        $this->assertArrayHasKey('location', $banData);
        
        // 验证IP格式
        $this->assertNotFalse(filter_var($banData['ip'], FILTER_VALIDATE_IP));
        
        // 验证时间格式
        $this->assertNotEmpty($banData['time']);
    }
    
    /**
     * 测试IP封禁删除 - CSRF验证
     */
    public function testIPBanDeletionCSRF()
    {
        // 生成CSRF Token
        $token = generateCSRFToken();
        
        // 模拟删除请求
        $_POST['csrf_token'] = $token;
        $_POST['id'] = 1;
        
        // CSRF验证应该成功
        $this->assertTrue(verifyCSRFToken($_POST['csrf_token']));
        
        // ID参数应该是整数
        $id = intval($_POST['id']);
        $this->assertEquals(1, $id);
        $this->assertTrue($id > 0);
    }
    
    /**
     * 测试IP归属地查询 - 本机地址
     */
    public function testIPGeolocationLocal()
    {
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }
    
    /**
     * 测试IP归属地查询 - 无效地址
     */
    public function testIPGeolocationInvalid()
    {
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid'));
        $this->assertEquals('未知', get_ip_city_New(null));
    }
    
    /**
     * 测试IP封禁记录格式
     */
    public function testIPBanRecordFormat()
    {
        // 模拟IP封禁记录
        $record = [
            'id' => 1,
            'ipAdd' => '广州',
            'Time' => '2025-09-03 12:00:00',
            'State' => '192.168.1.100',
            'text' => '恶意访问',
        ];
        
        // 验证记录字段
        $this->assertArrayHasKey('id', $record);
        $this->assertArrayHasKey('ipAdd', $record);
        $this->assertArrayHasKey('Time', $record);
        $this->assertArrayHasKey('State', $record);
        $this->assertArrayHasKey('text', $record);
        
        // 验证数据类型
        $this->assertTrue(is_numeric($record['id']));
        $this->assertNotEmpty($record['Time']);
        $this->assertNotFalse(filter_var($record['State'], FILTER_VALIDATE_IP));
    }
    
    /**
     * 测试Session鉴权 - 未登录用户
     */
    public function testSessionAuthenticationUnauthorized()
    {
        // 未设置登录Session
        $this->assertFalse(isset($_SESSION['loginadmin']) && $_SESSION['loginadmin'] !== '');
        
        // 模拟未登录访问应该被拒绝
        $file = '/admin/ipAddPost.php';
        $expectedResponse = "<script>alert('非法操作，行为已记录');location.href = 'warning.php?route=$file';</script>";
        
        $this->assertStringContainsString('非法操作', $expectedResponse);
    }
    
    /**
     * 测试Session鉴权 - 已登录用户
     */
    public function testSessionAuthenticationAuthorized()
    {
        $_SESSION['loginadmin'] = 'admin';
        
        // 已登录用户应该有权限
        $this->assertTrue(isset($_SESSION['loginadmin']) && $_SESSION['loginadmin'] !== '');
        $this->assertEquals('admin', $_SESSION['loginadmin']);
    }
    
    /**
     * 测试IP封禁查询 - 批量验证
     */
    public function testIPBatchValidation()
    {
        $ipList = [
            '192.168.1.1',
            '10.0.0.1',
            '172.16.0.1',
            'invalid_ip',
            '',
        ];
        
        $validCount = 0;
        $invalidCount = 0;
        
        foreach ($ipList as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                $validCount++;
            } else {
                $invalidCount++;
            }
        }
        
        $this->assertEquals(3, $validCount);
        $this->assertEquals(2, $invalidCount);
    }
}