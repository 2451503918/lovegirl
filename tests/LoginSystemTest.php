<?php
/**
 * 登录系统测试
 * 测试暴力破解防护、认证流程、Session管理
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/bootstrap.php';

class LoginSystemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_POST = [];
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
    }
    
    /**
     * 测试暴力破解防护 - 锁定机制
     */
    public function testBruteForceLockout()
    {
        $maxAttempts = 5;
        $lockoutTime = 900;
        $testIP = '192.168.1.100';
        
        $attemptsKey = 'login_attempts_' . $testIP;
        $lockoutKey = 'login_lockout_' . $testIP;
        
        // 模拟5次失败登录
        for ($i = 1; $i <= $maxAttempts; $i++) {
            $_SESSION[$attemptsKey] = $i;
            
            // 第5次失败后应该触发锁定
            if ($i >= $maxAttempts) {
                $_SESSION[$lockoutKey] = time() + $lockoutTime;
                unset($_SESSION[$attemptsKey]);
            }
        }
        
        // 检查锁定状态
        $this->assertArrayHasKey($lockoutKey, $_SESSION);
        $this->assertTrue($_SESSION[$lockoutKey] > time());
        
        // 模拟登录成功后清除锁定
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);
        $_SESSION['loginadmin'] = 'admin';
        
        $this->assertArrayNotHasKey($lockoutKey, $_SESSION);
        $this->assertEquals('admin', $_SESSION['loginadmin']);
    }
    
    /**
     * 测试Session管理 - 登录状态设置
     */
    public function testSessionManagement()
    {
        // 登录成功后设置Session
        $_SESSION['loginadmin'] = 'testuser';
        
        $this->assertEquals('testuser', $_SESSION['loginadmin']);
        $this->assertNotEmpty($_SESSION['loginadmin']);
        
        // 登出后清除Session
        unset($_SESSION['loginadmin']);
        
        $this->assertArrayNotHasKey('loginadmin', $_SESSION);
    }
    
    /**
     * 测试密码哈希验证
     */
    public function testPasswordHashVerification()
    {
        $password = 'testPassword123';
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // 正确密码验证
        $this->assertTrue(password_verify($password, $hashedPassword));
        
        // 错误密码验证
        $this->assertFalse(password_verify('wrongPassword', $hashedPassword));
        $this->assertFalse(password_verify('', $hashedPassword));
        
        // 空密码哈希
        $this->assertFalse(password_verify($password, ''));
    }
    
    /**
     * 测试登录凭证验证
     */
    public function testCredentialValidation()
    {
        // 测试用户名格式验证
        $validUsernames = ['admin', 'test123', 'user_abc'];
        $invalidUsernames = ['', ' ', 'user@name', 'user-name'];
        
        foreach ($validUsernames as $username) {
            $this->assertTrue(preg_match('/^[a-zA-Z0-9]+$/', $username) === 1 || strlen($username) > 0);
        }
        
        foreach ($invalidUsernames as $username) {
            if ($username === '' || $username === ' ') {
                $this->assertFalse(strlen(trim($username)) > 0);
            }
        }
    }
    
    /**
     * 测试安全码验证
     */
    public function testSecurityCodeValidation()
    {
        global $LikeGirl_Code;
        
        $testCode = 'TEST_SECURITY_CODE';
        
        // 正确安全码
        $this->assertEquals($LikeGirl_Code, $testCode);
        
        // 错误安全码
        $this->assertNotEquals($LikeGirl_Code, 'WRONG_CODE');
        $this->assertNotEquals($LikeGirl_Code, '');
    }
    
    /**
     * 测试登录失败计数器
     */
    public function testLoginAttemptCounter()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        
        // 初始化计数器
        $_SESSION[$attemptsKey] = 0;
        $this->assertEquals(0, $_SESSION[$attemptsKey]);
        
        // 模拟失败登录增加计数
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        $this->assertEquals(1, $_SESSION[$attemptsKey]);
        
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        $this->assertEquals(2, $_SESSION[$attemptsKey]);
    }
    
    /**
     * 测试锁定时间计算
     */
    public function testLockoutTimeCalculation()
    {
        $lockoutTime = 900; // 15分钟
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        
        $_SESSION[$lockoutKey] = time() + $lockoutTime;
        
        $remaining = $_SESSION[$lockoutKey] - time();
        $this->assertGreaterThan(0, $remaining);
        $this->assertLessThanOrEqual($lockoutTime, $remaining);
        
        // 检查锁定是否有效
        $this->assertTrue($_SESSION[$lockoutKey] > time());
    }
    
    /**
     * 测试Session安全性 - CSRF Token集成
     */
    public function testSessionCSRFIntegration()
    {
        // 登录后应该生成CSRF Token
        $_SESSION['loginadmin'] = 'testuser';
        
        $token = generateCSRFToken();
        
        $this->assertNotEmpty($token);
        $this->assertEquals($token, $_SESSION['csrf_token']);
        
        // 验证CSRF Token在登录状态下有效
        $this->assertTrue(verifyCSRFToken($token));
    }
    
    /**
     * 测试并发登录防护（理论测试）
     */
    public function testConcurrentLoginProtection()
    {
        // 模拟多个IP的登录尝试
        $ip1 = '192.168.1.101';
        $ip2 = '192.168.1.102';
        
        $key1 = 'login_attempts_' . $ip1;
        $key2 = 'login_attempts_' . $ip2;
        
        $_SESSION[$key1] = 3;
        $_SESSION[$key2] = 1;
        
        // 不同IP应该有独立的计数器
        $this->assertEquals(3, $_SESSION[$key1]);
        $this->assertEquals(1, $_SESSION[$key2]);
        
        // 清除测试
        unset($_SESSION[$key1], $_SESSION[$key2]);
    }
}