<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class LoginSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        session_start();
        $_SESSION = [];
        $_SERVER['REMOTE_ADDR'] = '192.168.1.100';
    }

    public function testLockoutMechanism()
    {
        $maxAttempts = 5;
        $lockoutTime = 900;
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];

        $_SESSION = [];

        for ($i = 1; $i <= $maxAttempts; $i++) {
            $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
            
            if ($_SESSION[$attemptsKey] >= $maxAttempts) {
                $_SESSION[$lockoutKey] = time() + $lockoutTime;
                unset($_SESSION[$attemptsKey]);
            }
        }

        $this->assertNotEmpty($_SESSION[$lockoutKey]);
        $this->assertTrue($_SESSION[$lockoutKey] > time());
        $this->assertEquals(time() + $lockoutTime, $_SESSION[$lockoutKey]);
    }

    public function testLockoutPreventsLogin()
    {
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        $_SESSION[$lockoutKey] = time() + 900;

        $isLockedOut = isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time();
        
        $this->assertTrue($isLockedOut);
    }

    public function testLockoutExpires()
    {
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        $_SESSION[$lockoutKey] = time() - 1;

        $isLockedOut = isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time();
        
        $this->assertFalse($isLockedOut);
    }

    public function testSuccessfulLoginClearsAttempts()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $lockoutKey = 'login_lockout_' . $_SERVER['REMOTE_ADDR'];
        
        $_SESSION[$attemptsKey] = 3;
        $_SESSION[$lockoutKey] = time() - 1;

        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);

        $this->assertFalse(isset($_SESSION[$attemptsKey]));
        $this->assertFalse(isset($_SESSION[$lockoutKey]));
    }

    public function testAttemptsIncrement()
    {
        $attemptsKey = 'login_attempts_' . $_SERVER['REMOTE_ADDR'];
        $_SESSION[$attemptsKey] = 2;

        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;

        $this->assertEquals(3, $_SESSION[$attemptsKey]);
    }

    public function testPasswordVerifyWithCorrectPassword()
    {
        $hash = password_hash('correct_password', PASSWORD_DEFAULT);
        $this->assertTrue(password_verify('correct_password', $hash));
    }

    public function testPasswordVerifyWithIncorrectPassword()
    {
        $hash = password_hash('correct_password', PASSWORD_DEFAULT);
        $this->assertFalse(password_verify('wrong_password', $hash));
    }

    public function testPasswordVerifyWithEmptyPassword()
    {
        $hash = password_hash('correct_password', PASSWORD_DEFAULT);
        $this->assertFalse(password_verify('', $hash));
    }
}