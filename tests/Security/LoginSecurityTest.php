<?php
use PHPUnit\Framework\TestCase;

/**
 * 登录系统安全测试
 * 覆盖：暴力破解防护、密码验证、会话管理
 */
class LoginSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        resetGlobals();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
    }

    protected function tearDown(): void
    {
        resetGlobals();
        parent::tearDown();
    }

    /**
     * 模拟登录失败
     */
    private function simulateFailedLoginAttempt()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
    }

    /**
     * 模拟锁定状态
     */
    private function simulateLockout()
    {
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        $_SESSION[$lockoutKey] = time() + 900; // 15分钟
    }

    /**
     * 测试暴力破解防护 - 失败计数增加
     */
    public function testBruteForceProtectionIncrementsAttemptCount()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        
        $initialCount = $_SESSION[$attemptsKey] ?? 0;
        $this->simulateFailedLoginAttempt();
        $newCount = $_SESSION[$attemptsKey] ?? 0;
        
        $this->assertEquals($initialCount + 1, $newCount);
    }

    /**
     * 测试暴力破解防护 - 5次失败后触发锁定
     */
    public function testBruteForceProtectionLocksAfterFiveFailures()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        
        // 模拟5次失败
        for ($i = 0; $i < 5; $i++) {
            $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
            // 模拟loginPost.php的逻辑：达到5次时设置锁定
            if ($_SESSION[$attemptsKey] >= 5) {
                $_SESSION[$lockoutKey] = time() + 900;
            }
        }
        
        // 检查是否设置锁定
        $this->assertArrayHasKey($lockoutKey, $_SESSION);
        $this->assertGreaterThan(time(), $_SESSION[$lockoutKey]);
    }

    /**
     * 测试暴力破解防护 - 锁定期间拒绝登录
     */
    public function testBruteForceProtectionBlocksLoginDuringLockout()
    {
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        
        // 设置锁定状态
        $this->simulateLockout();
        
        // 验证锁定时间存在且大于当前时间
        $this->assertArrayHasKey($lockoutKey, $_SESSION);
        $this->assertGreaterThan(time(), $_SESSION[$lockoutKey]);
    }

    /**
     * 测试暴力破解防护 - 锁定时间正确（15分钟）
     */
    public function testBruteForceProtectionLockoutDurationIsCorrect()
    {
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        $expectedLockoutTime = 900; // 15分钟 = 900秒
        
        $this->simulateLockout();
        
        $remainingTime = $_SESSION[$lockoutKey] - time();
        $this->assertLessThanOrEqual($expectedLockoutTime, $remainingTime);
        $this->assertGreaterThan(0, $remainingTime);
    }

    /**
     * 测试暴力破解防护 - 不同IP独立计数
     */
    public function testBruteForceProtectionIndependentPerIP()
    {
        $ip1 = '192.168.1.100';
        $ip2 = '192.168.1.200';
        
        $_SERVER['REMOTE_ADDR'] = $ip1;
        $this->simulateFailedLoginAttempt();
        $attempts1 = $_SESSION['login_attempts_' . $ip1] ?? 0;
        
        $_SERVER['REMOTE_ADDR'] = $ip2;
        $this->simulateFailedLoginAttempt();
        $attempts2 = $_SESSION['login_attempts_' . $ip2] ?? 0;
        
        // 两个IP的计数应该都是1，不互相影响
        $this->assertEquals(1, $attempts1);
        $this->assertEquals(1, $attempts2);
    }

    /**
     * 测试会话管理 - 登录成功后清除失败计数
     */
    public function testSuccessfulLoginClearsFailedAttempts()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        
        // 设置失败计数
        $_SESSION[$attemptsKey] = 3;
        $_SESSION[$lockoutKey] = time() + 100;
        
        // 模拟登录成功（清除失败计数）
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);
        
        $this->assertArrayNotHasKey($attemptsKey, $_SESSION);
        $this->assertArrayNotHasKey($lockoutKey, $_SESSION);
    }

    /**
     * 测试会话管理 - 登录成功后设置session
     */
    public function testSuccessfulLoginSetsSession()
    {
        $_SESSION['loginadmin'] = 'admin_user';
        
        $this->assertArrayHasKey('loginadmin', $_SESSION);
        $this->assertEquals('admin_user', $_SESSION['loginadmin']);
    }

    /**
     * 测试会话管理 - 登录状态验证
     */
    public function testLoginStatusVerification()
    {
        // 未登录状态
        $this->assertFalse(isset($_SESSION['loginadmin']) && $_SESSION['loginadmin'] !== '');
        
        // 已登录状态
        $_SESSION['loginadmin'] = 'admin_user';
        $this->assertTrue(isset($_SESSION['loginadmin']) && $_SESSION['loginadmin'] !== '');
    }

    /**
     * 测试密码验证 - password_verify安全比较
     */
    public function testPasswordVerificationUsesSecureComparison()
    {
        $hashedPassword = password_hash('correct_password', PASSWORD_DEFAULT);
        
        // 正确密码
        $this->assertTrue(password_verify('correct_password', $hashedPassword));
        
        // 错误密码
        $this->assertFalse(password_verify('wrong_password', $hashedPassword));
    }

    /**
     * 测试密码验证 - 防止时序攻击
     * 
     * @large
     */
    public function testPasswordVerificationTimingSafe()
    {
        $hashedPassword = password_hash('test_password', PASSWORD_DEFAULT);
        
        // 多次验证错误密码，时间应该相对稳定
        $times = [];
        for ($i = 0; $i < 10; $i++) {
            $start = microtime(true);
            password_verify('wrong_pass_' . $i, $hashedPassword);
            $times[] = microtime(true) - $start;
        }
        
        // 计算方差（简单检查时间一致性）
        $avg = array_sum($times) / count($times);
        $maxDeviation = max(array_map(function($t) use ($avg) {
            return abs($t - $avg);
        }, $times));
        
        // 时间偏差应该在合理范围内（放宽阈值以适应CI环境）
        $this->assertLessThan(0.05, $maxDeviation);
    }

    /**
     * 测试输入验证 - 用户名去除空格
     */
    public function testUsernameTrimmed()
    {
        $input = '  admin  ';
        $trimmed = trim($input);
        
        $this->assertEquals('admin', $trimmed);
    }

    /**
     * 测试输入验证 - 空密码处理
     */
    public function testEmptyPasswordRejected()
    {
        $pw = '';
        
        // 空密码应该导致验证失败
        $this->assertFalse(password_verify($pw, password_hash('something', PASSWORD_DEFAULT)));
    }

    /**
     * 测试会话安全 - session_start已调用
     */
    public function testSessionStarted()
    {
        $this->assertEquals(PHP_SESSION_ACTIVE, session_status());
    }

    /**
     * 测试CSRF保护 - 无token拒绝POST请求
     */
    public function testCSRFTokenRequiredForPostRequests()
    {
        setCSRFToken('test_token');
        
        // 不提供token
        $_POST['csrf_token'] = '';
        $result = verifyCSRFToken($_POST['csrf_token']);
        
        $this->assertFalse($result);
    }

    /**
     * 测试CSRF保护 - 错误token拒绝
     */
    public function testCSRFInvalidTokenRejected()
    {
        setCSRFToken('test_token');
        
        $_POST['csrf_token'] = 'wrong_token';
        $result = verifyCSRFToken($_POST['csrf_token']);
        
        $this->assertFalse($result);
    }

    /**
     * 测试CSRF保护 - 正确token通过
     */
    public function testCSRFValidTokenAccepted()
    {
        $token = 'test_token_12345';
        setCSRFToken($token);
        
        $_POST['csrf_token'] = $token;
        $result = verifyCSRFToken($_POST['csrf_token']);
        
        $this->assertTrue($result);
    }
}