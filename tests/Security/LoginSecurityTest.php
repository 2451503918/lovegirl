<?php
/**
 * 登录安全测试
 * 测试目标：验证暴力破解防护、登录锁定机制、密码验证等关键安全逻辑
 */

use PHPUnit\Framework\TestCase;

class LoginSecurityTest extends TestCase
{
    private $maxAttempts = 5;
    private $lockoutTime = 900; // 15分钟
    private $testIp = '192.168.1.100';

    protected function setUp(): void
    {
        parent::setUp();
        resetTestState();
        $_SERVER['REMOTE_ADDR'] = $this->testIp;
    }

    protected function tearDown(): void
    {
        // 清理测试状态
        $attemptsKey = 'login_attempts_' . $this->testIp;
        $lockoutKey = 'login_lockout_' . $this->testIp;
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);
        parent::tearDown();
    }

    /**
     * 模拟 loginPost.php 的暴力破解防护逻辑
     */
    private function simulateLoginAttempt(bool $success): array
    {
        $attemptsKey = 'login_attempts_' . $this->testIp;
        $lockoutKey = 'login_lockout_' . $this->testIp;

        // 检查锁定状态
        if (isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time()) {
            return [
                'locked' => true,
                'remaining' => $_SESSION[$lockoutKey] - time(),
                'message' => '账户已被锁定'
            ];
        }

        if ($success) {
            // 登录成功，清除计数
            unset($_SESSION[$attemptsKey]);
            unset($_SESSION[$lockoutKey]);
            return [
                'locked' => false,
                'success' => true,
                'attempts' => 0
            ];
        } else {
            // 登录失败，增加计数
            $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
            
            if ($_SESSION[$attemptsKey] >= $this->maxAttempts) {
                // 达到最大尝试次数，锁定账户
                $_SESSION[$lockoutKey] = time() + $this->lockoutTime;
                unset($_SESSION[$attemptsKey]);
                return [
                    'locked' => true,
                    'remaining' => $this->lockoutTime,
                    'message' => '登录尝试过多，账户已锁定'
                ];
            }
            
            return [
                'locked' => false,
                'success' => false,
                'attempts' => $_SESSION[$attemptsKey],
                'remaining_attempts' => $this->maxAttempts - $_SESSION[$attemptsKey]
            ];
        }
    }

    /**
     * 测试正常登录成功场景
     */
    public function testSuccessfulLogin(): void
    {
        $result = $this->simulateLoginAttempt(true);
        
        $this->assertTrue($result['success']);
        $this->assertFalse($result['locked']);
        $this->assertEquals(0, $result['attempts']);
    }

    /**
     * 测试单次登录失败
     */
    public function testSingleFailedLogin(): void
    {
        $result = $this->simulateLoginAttempt(false);
        
        $this->assertFalse($result['success']);
        $this->assertFalse($result['locked']);
        $this->assertEquals(1, $result['attempts']);
        $this->assertEquals(4, $result['remaining_attempts']);
    }

    /**
     * 测试多次失败但未达到锁定阈值
     */
    public function testMultipleFailedLoginNotLocked(): void
    {
        // 连续4次失败
        for ($i = 1; $i < 4; $i++) {
            $result = $this->simulateLoginAttempt(false);
            $this->assertFalse($result['locked']);
            $this->assertEquals($i, $result['attempts']);
        }
        
        // 第4次失败
        $result = $this->simulateLoginAttempt(false);
        $this->assertFalse($result['locked']);
        $this->assertEquals(4, $result['attempts']);
        $this->assertEquals(1, $result['remaining_attempts']);
    }

    /**
     * 测试达到锁定阈值（5次失败）
     */
    public function testLockoutAfterMaxAttempts(): void
    {
        // 连续5次失败
        for ($i = 0; $i < 5; $i++) {
            $result = $this->simulateLoginAttempt(false);
        }
        
        // 第5次后应被锁定
        $this->assertTrue($result['locked']);
        $this->assertEquals($this->lockoutTime, $result['remaining']);
        $this->assertStringContainsString('锁定', $result['message']);
    }

    /**
     * 测试锁定期间无法登录
     */
    public function testCannotLoginDuringLockout(): void
    {
        // 触发锁定
        for ($i = 0; $i < 5; $i++) {
            $this->simulateLoginAttempt(false);
        }
        
        // 锁定期间尝试登录（即使密码正确）
        $result = $this->simulateLoginAttempt(true);
        
        $this->assertTrue($result['locked']);
        $this->assertFalse(isset($result['success']));
        $this->assertGreaterThan(0, $result['remaining']);
    }

    /**
     * 测试成功登录后清除失败计数
     */
    public function testSuccessClearsFailedAttempts(): void
    {
        // 先3次失败
        for ($i = 0; $i < 3; $i++) {
            $this->simulateLoginAttempt(false);
        }
        
        $attemptsKey = 'login_attempts_' . $this->testIp;
        $this->assertEquals(3, $_SESSION[$attemptsKey]);
        
        // 然后成功登录
        $result = $this->simulateLoginAttempt(true);
        
        $this->assertTrue($result['success']);
        $this->assertArrayNotHasKey($attemptsKey, $_SESSION);
        
        // 再次失败应该是第1次
        $result = $this->simulateLoginAttempt(false);
        $this->assertEquals(1, $result['attempts']);
    }

    /**
     * 测试不同IP独立计数
     */
    public function testDifferentIpIndependentCounting(): void
    {
        // 清空session
        $_SESSION = [];
        
        // IP1 失败3次
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
        $this->testIp = '192.168.1.100';
        for ($i = 0; $i < 3; $i++) {
            $this->simulateLoginAttempt(false);
        }
        
        // 清空之前的session keys
        $_SESSION = [];
        
        // IP2 应该从0开始
        $_SERVER['REMOTE_ADDR'] = '192.168.1.200';
        $this->testIp = '192.168.1.200';
        $result = $this->simulateLoginAttempt(false);
        
        $this->assertEquals(1, $result['attempts']);
        $this->assertFalse($result['locked']);
    }

    /**
     * 测试锁定时间精确性
     */
    public function testLockoutTimePrecision(): void
    {
        // 触发锁定
        for ($i = 0; $i < 5; $i++) {
            $this->simulateLoginAttempt(false);
        }
        
        $lockoutKey = 'login_lockout_' . $this->testIp;
        $expectedUnlockTime = time() + $this->lockoutTime;
        
        // 验证锁定时间设置正确
        $this->assertEquals($expectedUnlockTime, $_SESSION[$lockoutKey]);
        
        // 验证剩余时间计算正确
        $remaining = $_SESSION[$lockoutKey] - time();
        $this->assertGreaterThanOrEqual($this->lockoutTime - 1, $remaining);
        $this->assertLessThanOrEqual($this->lockoutTime, $remaining);
    }

    /**
     * 测试密码哈希验证（模拟）
     */
    public function testPasswordHashVerification(): void
    {
        // 测试 password_verify 的正确使用
        $correctPassword = 'correct_password';
        $wrongPassword = 'wrong_password';
        $hashedPassword = password_hash($correctPassword, PASSWORD_DEFAULT);
        
        // 正确密码应通过
        $this->assertTrue(password_verify($correctPassword, $hashedPassword));
        
        // 错误密码应失败
        $this->assertFalse(password_verify($wrongPassword, $hashedPassword));
        
        // 空密码应失败
        $this->assertFalse(password_verify('', $hashedPassword));
        
        // 验证哈希格式正确
        $this->assertStringStartsWith('$2y$', $hashedPassword); // bcrypt格式
    }

    /**
     * 测试登录状态持久化
     */
    public function testLoginSessionPersistence(): void
    {
        // 模拟成功登录设置session
        $_SESSION['loginadmin'] = 'testuser';
        
        // 验证session已设置
        $this->assertEquals('testuser', $_SESSION['loginadmin']);
        $this->assertNotEmpty($_SESSION['loginadmin']);
        
        // 模拟登出
        session_destroy();
        $_SESSION = [];
        
        // 验证session已清除
        $this->assertArrayNotHasKey('loginadmin', $_SESSION);
    }

    /**
     * 测试暴力破解防护边界值
     */
    public function testBruteForceProtectionBoundary(): void
    {
        // 边界值：刚好4次失败不应锁定
        for ($i = 0; $i < 4; $i++) {
            $result = $this->simulateLoginAttempt(false);
            $this->assertFalse($result['locked']);
        }
        
        // 边界值：第5次刚好触发锁定
        $result = $this->simulateLoginAttempt(false);
        $this->assertTrue($result['locked']);
        
        // 边界值：锁定时间应精确为配置值
        $this->assertEquals(900, $result['remaining']);
    }

    /**
     * 测试用户名验证（防止特殊字符）
     */
    public function testUsernameValidation(): void
    {
        // 有效用户名（只允许字母和数字，不允许下划线）
        $validNames = ['admin', 'user123', 'testuser'];
        
        foreach ($validNames as $name) {
            $this->assertTrue(preg_match('/^[a-zA-Z0-9]+$/', $name) === 1, "Failed for: $name");
        }
        
        // 无效用户名（包含特殊字符，包括下划线）
        $invalidNames = ['admin@', 'user<script>', "test'or'1'='1", 'test_user'];
        
        foreach ($invalidNames as $name) {
            $this->assertFalse(preg_match('/^[a-zA-Z0-9]+$/', $name) === 1, "Failed for: $name");
        }
    }

    /**
     * 测试登录防护与XSS组合场景
     */
    public function testLoginWithXSSAttempt(): void
    {
        // 模拟包含XSS的用户名输入
        $maliciousInput = '<script>alert("xss")</script>';
        
        // 使用 escapeXSS 函数处理
        $safeInput = escapeXSS($maliciousInput);
        
        // 验证XSS已被转义
        $this->assertStringNotContainsString('<script>', $safeInput);
        $this->assertStringContainsString('&lt;script&gt;', $safeInput);
        
        // 验证处理后不会匹配有效用户名规则
        $this->assertFalse(preg_match('/^[a-zA-Z0-9]+$/', $safeInput) === 1);
    }
}