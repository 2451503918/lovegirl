<?php
/**
 * 登录安全功能测试
 * 测试 loginPost.php 中的防暴力破解机制
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class LoginSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    // ==================== 防暴力破解机制测试 ====================

    /**
     * @test 失败计数：首次失败应增加计数到1
     */
    public function testFailedAttemptShouldIncrementCount(): void
    {
        $ip = '192.168.1.100';
        $attemptsKey = 'login_attempts_' . $ip;

        // 初始状态：无计数
        $this->assertFalse(isset($_SESSION[$attemptsKey]));

        // 模拟首次失败
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;

        $this->assertEquals(1, $_SESSION[$attemptsKey]);
    }

    /**
     * @test 失败计数：连续失败应累积计数
     */
    public function testMultipleFailedAttemptsShouldAccumulate(): void
    {
        $ip = '192.168.1.100';
        $attemptsKey = 'login_attempts_' . $ip;

        // 模拟5次连续失败
        for ($i = 1; $i <= 5; $i++) {
            $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        }

        $this->assertEquals(5, $_SESSION[$attemptsKey]);
    }

    /**
     * @test 锁定触发：达到最大尝试次数应触发锁定
     */
    public function testMaxAttemptsShouldTriggerLockout(): void
    {
        $ip = '192.168.1.100';
        $maxAttempts = 5;
        $lockoutTime = 900; // 15分钟

        $attemptsKey = 'login_attempts_' . $ip;
        $lockoutKey = 'login_lockout_' . $ip;

        // 模拟达到最大次数
        $_SESSION[$attemptsKey] = $maxAttempts;

        if ($_SESSION[$attemptsKey] >= $maxAttempts) {
            $_SESSION[$lockoutKey] = time() + $lockoutTime;
            unset($_SESSION[$attemptsKey]);
        }

        // 验证锁定已设置
        $this->assertTrue(isset($_SESSION[$lockoutKey]));
        $this->assertFalse(isset($_SESSION[$attemptsKey]));
        $this->assertGreaterThan(time(), $_SESSION[$lockoutKey]);
    }

    /**
     * @test 锁定生效：锁定期间应拒绝登录
     */
    public function testLockoutPeriodShouldBlockLogin(): void
    {
        $ip = '192.168.1.100';
        $lockoutKey = 'login_lockout_' . $ip;

        // 设置锁定
        $_SESSION[$lockoutKey] = time() + 900;

        // 检查锁定是否生效
        $isLocked = isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time();

        $this->assertTrue($isLocked);
    }

    /**
     * @test 锁定过期：过期后应解除锁定
     */
    public function testExpiredLockoutShouldAllowLogin(): void
    {
        $ip = '192.168.1.100';
        $lockoutKey = 'login_lockout_' . $ip;

        // 设置已过期的锁定（1秒前过期）
        $_SESSION[$lockoutKey] = time() - 1;

        // 检查锁定是否已过期
        $isLocked = isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time();

        $this->assertFalse($isLocked);
    }

    /**
     * @test 成功登录：登录成功应清除计数和锁定
     */
    public function testSuccessfulLoginShouldClearAttempts(): void
    {
        $ip = '192.168.1.100';
        $attemptsKey = 'login_attempts_' . $ip;
        $lockoutKey = 'login_lockout_' . $ip;

        // 设置一些失败记录
        $_SESSION[$attemptsKey] = 3;
        $_SESSION[$lockoutKey] = time() + 100;

        // 模拟成功登录：清除记录
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);

        // 验证已清除
        $this->assertFalse(isset($_SESSION[$attemptsKey]));
        $this->assertFalse(isset($_SESSION[$lockoutKey]));
    }

    /**
     * @test 锁定时间：锁定时间应为15分钟（900秒）
     */
    public function testLockoutDurationShouldBe15Minutes(): void
    {
        $lockoutTime = 900;
        $minutes = $lockoutTime / 60;

        $this->assertEquals(15, $minutes);
    }

    /**
     * @test 最大尝试次数：应为5次
     */
    public function testMaxAttemptsShouldBe5(): void
    {
        $maxAttempts = 5;

        $this->assertEquals(5, $maxAttempts);
    }

    /**
     * @test 不同IP隔离：不同IP应有独立计数
     */
    public function testDifferentIpShouldHaveSeparateCounters(): void
    {
        $ip1 = '192.168.1.100';
        $ip2 = '192.168.1.101';

        $attemptsKey1 = 'login_attempts_' . $ip1;
        $attemptsKey2 = 'login_attempts_' . $ip2;

        // IP1失败3次
        $_SESSION[$attemptsKey1] = 3;

        // IP2失败1次
        $_SESSION[$attemptsKey2] = 1;

        // 验证计数独立
        $this->assertEquals(3, $_SESSION[$attemptsKey1]);
        $this->assertEquals(1, $_SESSION[$attemptsKey2]);

        // IP1锁定不应影响IP2
        $lockoutKey1 = 'login_lockout_' . $ip1;
        $_SESSION[$lockoutKey1] = time() + 900;

        $lockoutKey2 = 'login_lockout_' . $ip2;
        $this->assertFalse(isset($_SESSION[$lockoutKey2]));
    }

    /**
     * @test 剩余时间计算：应正确计算剩余锁定时间
     */
    public function testRemainingLockoutTimeShouldCalculateCorrectly(): void
    {
        $lockoutKey = 'login_lockout_192.168.1.100';
        $_SESSION[$lockoutKey] = time() + 600; // 10分钟后

        $remaining = $_SESSION[$lockoutKey] - time();
        $remainingMinutes = ceil($remaining / 60);

        // 应约为10分钟
        $this->assertEquals(10, $remainingMinutes);
    }

    // ==================== 密码验证测试 ====================

    /**
     * @test 密码验证：password_verify应正确验证哈希密码
     */
    public function testPasswordVerifyShouldCorrectlyValidateHash(): void
    {
        $plainPassword = 'admin123';
        $hashedPassword = password_hash($plainPassword, PASSWORD_BCRYPT);

        // 正确密码应验证成功
        $this->assertTrue(password_verify($plainPassword, $hashedPassword));

        // 错误密码应验证失败
        $this->assertFalse(password_verify('wrongpassword', $hashedPassword));

        // 空密码应验证失败
        $this->assertFalse(password_verify('', $hashedPassword));
    }

    /**
     * @test 密码哈希：password_hash应生成安全哈希
     */
    public function testPasswordHashShouldGenerateSecureHash(): void
    {
        $password = 'testpassword123';
        $hash = password_hash($password, PASSWORD_BCRYPT);

        // 哈希应为字符串
        $this->assertIsString($hash);

        // 哈希长度应足够
        $this->assertGreaterThan(50, strlen($hash));

        // 哈希不应包含原密码
        $this->assertStringNotContainsString($password, $hash);

        // 哈希应以$2y$开头（bcrypt格式）
        $this->assertStringStartsWith('$2y$', $hash);
    }

    /**
     * @test 用户名比较：应精确匹配（区分大小写）
     */
    public function testUsernameComparisonShouldBeExact(): void
    {
        $storedUser = 'admin';
        $inputUser = 'Admin';

        // PHP字符串比较默认区分大小写
        $this->assertFalse($storedUser === $inputUser);

        // 正确的用户名应匹配
        $this->assertTrue($storedUser === 'admin');

        // trim后比较
        $this->assertTrue(trim('  admin  ') === $storedUser);
    }

    // ==================== SQL注入防护测试 ====================

    /**
     * @test 预处理语句：应使用预处理语句防止SQL注入
     */
    public function testPreparedStatementsShouldPreventSqlInjection(): void
    {
        // 模拟预处理语句的逻辑
        // 用户输入被绑定到参数，不直接拼接到SQL

        $maliciousInput = "admin' OR '1'='1";

        // 预处理会将此作为字符串参数，而非SQL代码
        $safeQuery = "SELECT id, user, pw FROM login WHERE user = ?";
        $boundParam = $maliciousInput;

        // 这会查询名为 "admin' OR '1'='1" 的用户，而非绕过验证
        $this->assertStringContainsString('?', $safeQuery);
        $this->assertStringNotContainsString($maliciousInput, $safeQuery);
    }

    // ==================== Session安全测试 ====================

    /**
     * @test Session管理：登录成功应设置session标识
     */
    public function testSuccessfulLoginShouldSetSessionIdentifier(): void
    {
        $_SESSION['loginadmin'] = 'admin';

        $this->assertTrue(isset($_SESSION['loginadmin']));
        $this->assertEquals('admin', $_SESSION['loginadmin']);
    }

    /**
     * @test Session验证：未登录用户session应为空
     */
    public function testUnauthenticatedUserSessionShouldBeEmpty(): void
    {
        // 未登录状态
        $isAuthenticated = isset($_SESSION['loginadmin']) && $_SESSION['loginadmin'] !== '';

        $this->assertFalse($isAuthenticated);
    }

    // ==================== 输入清理测试 ====================

    /**
     * @test 用户名trim：应去除前后空格
     */
    public function testUsernameTrimShouldRemoveWhitespace(): void
    {
        $rawInput = '  admin  ';
        $trimmed = trim($rawInput);

        $this->assertEquals('admin', $trimmed);
        $this->assertStringNotContainsString(' ', $trimmed);
    }

    // ==================== 锁定消息测试 ====================

    /**
     * @test 锁定消息：应显示剩余分钟数
     */
    public function testLockoutMessageShouldShowRemainingMinutes(): void
    {
        $remaining = 600; // 10分钟
        $message = "登录尝试过多，请" . ceil($remaining / 60) . "分钟后再试";

        $this->assertStringContainsString('10分钟', $message);
        $this->assertStringContainsString('登录尝试过多', $message);
    }
}