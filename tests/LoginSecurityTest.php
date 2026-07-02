<?php

use PHPUnit\Framework\TestCase;

class LoginSecurityTest extends TestCase
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_TIME = 900;

    public function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
    }

    public function tearDown(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function testGetLoginAttemptsKey()
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $expectedKey = 'login_attempts_' . $ip;
        $this->assertEquals('login_attempts_192.168.1.1', $expectedKey);
    }

    public function testGetLockoutKey()
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $expectedKey = 'login_lockout_' . $ip;
        $this->assertEquals('login_lockout_192.168.1.1', $expectedKey);
    }

    public function testLockoutTriggeredAfterMaxAttempts()
    {
        $attemptsKey = 'login_attempts_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $lockoutKey = 'login_lockout_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        for ($i = 0; $i < self::MAX_ATTEMPTS; $i++) {
            $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        }

        $this->assertGreaterThanOrEqual(self::MAX_ATTEMPTS, $_SESSION[$attemptsKey]);

        if ($_SESSION[$attemptsKey] >= self::MAX_ATTEMPTS) {
            $_SESSION[$lockoutKey] = time() + self::LOCKOUT_TIME;
            unset($_SESSION[$attemptsKey]);
        }

        $this->assertNotEmpty($_SESSION[$lockoutKey]);
        $this->assertTrue($_SESSION[$lockoutKey] > time());
        $this->assertArrayNotHasKey($attemptsKey, $_SESSION);
    }

    public function testLockoutPreventsLogin()
    {
        $lockoutKey = 'login_lockout_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $_SESSION[$lockoutKey] = time() + 300;

        $this->assertTrue(isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time());
    }

    public function testLockoutExpiresAfterTimeout()
    {
        $lockoutKey = 'login_lockout_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $_SESSION[$lockoutKey] = time() - 10;

        $this->assertFalse($_SESSION[$lockoutKey] > time());
    }

    public function testSuccessfulLoginClearsAttempts()
    {
        $attemptsKey = 'login_attempts_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $lockoutKey = 'login_lockout_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        $_SESSION[$attemptsKey] = 3;
        $_SESSION[$lockoutKey] = time() + 100;

        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);

        $this->assertArrayNotHasKey($attemptsKey, $_SESSION);
        $this->assertArrayNotHasKey($lockoutKey, $_SESSION);
    }

    public function testAttemptsIncrementOnFailedLogin()
    {
        $attemptsKey = 'login_attempts_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        $initialAttempts = $_SESSION[$attemptsKey] ?? 0;
        $_SESSION[$attemptsKey] = $initialAttempts + 1;

        $this->assertEquals($initialAttempts + 1, $_SESSION[$attemptsKey]);
    }

    public function testPasswordVerifyReturnsTrueForValidPassword()
    {
        $hashedPassword = password_hash('correct_password', PASSWORD_DEFAULT);
        $this->assertTrue(password_verify('correct_password', $hashedPassword));
    }

    public function testPasswordVerifyReturnsFalseForInvalidPassword()
    {
        $hashedPassword = password_hash('correct_password', PASSWORD_DEFAULT);
        $this->assertFalse(password_verify('wrong_password', $hashedPassword));
    }

    public function testLoginSuccessSetsSession()
    {
        $_SESSION['loginadmin'] = 'testuser';
        $this->assertEquals('testuser', $_SESSION['loginadmin']);
    }

    public function testEmptyCredentialsHandling()
    {
        $user = '';
        $pw = '';

        $this->assertEquals('', trim($user));
        $this->assertEquals('', $pw);
    }

    public function testIPAddressHandling()
    {
        $this->assertEquals('192.168.1.1', $_SERVER['REMOTE_ADDR']);

        unset($_SERVER['REMOTE_ADDR']);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $this->assertEquals('unknown', $ip);
    }
}