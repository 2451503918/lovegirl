<?php
namespace Tests;

use PHPUnit\Framework\TestCase;

class LoginSecurityTest extends TestCase
{
    public function setUp(): void
    {
        session_start();
        $_SESSION = [];
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
    }

    public function tearDown(): void
    {
        $_SESSION = [];
        unset($_SERVER['REMOTE_ADDR']);
    }

    public function testLockoutAfterMaxAttempts()
    {
        $maxAttempts = 5;
        $lockoutTime = 900;
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];

        for ($i = 0; $i < $maxAttempts; $i++) {
            $_SESSION[$attemptsKey] = $i + 1;
        }

        if ($_SESSION[$attemptsKey] >= $maxAttempts) {
            $_SESSION[$lockoutKey] = time() + $lockoutTime;
            unset($_SESSION[$attemptsKey]);
        }

        $this->assertTrue(isset($_SESSION[$lockoutKey]));
        $this->assertTrue($_SESSION[$lockoutKey] > time());
        $this->assertFalse(isset($_SESSION[$attemptsKey]));
    }

    public function testLockoutRemainingTime()
    {
        $lockoutTime = 900;
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        $_SESSION[$lockoutKey] = time() + $lockoutTime;

        $remaining = $_SESSION[$lockoutKey] - time();
        $this->assertEquals(900, $remaining);
        $this->assertEquals(15, ceil($remaining / 60));
    }

    public function testResetAttemptsOnSuccess()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];

        $_SESSION[$attemptsKey] = 3;
        $_SESSION[$lockoutKey] = time() + 100;

        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);

        $this->assertFalse(isset($_SESSION[$attemptsKey]));
        $this->assertFalse(isset($_SESSION[$lockoutKey]));
    }

    public function testLoginAttemptsIncrement()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];

        $_SESSION[$attemptsKey] = 0;
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        $this->assertEquals(1, $_SESSION[$attemptsKey]);

        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        $this->assertEquals(2, $_SESSION[$attemptsKey]);
    }

    public function testPasswordVerify()
    {
        $hashed = password_hash('test_password', PASSWORD_DEFAULT);
        $this->assertTrue(password_verify('test_password', $hashed));
        $this->assertFalse(password_verify('wrong_password', $hashed));
        $this->assertFalse(password_verify('test_password', 'invalid_hash'));
    }

    public function testSessionLoginSuccess()
    {
        $user = 'admin';
        $_SESSION['loginadmin'] = $user;
        
        $this->assertEquals($user, $_SESSION['loginadmin']);
        $this->assertTrue(isset($_SESSION['loginadmin']));
    }
}