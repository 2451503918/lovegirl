<?php

namespace Tests\Admin;

use PHPUnit\Framework\TestCase;

class LoginPostTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $_SESSION = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_POST = [];
        parent::tearDown();
    }

    private function simulateLoginAttempt($user, $pw, $storedUser, $storedHash, $maxAttempts = 5, $lockoutTime = 900)
    {
        $attemptsKey = 'login_attempts_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $lockoutKey = 'login_lockout_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        if (isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time()) {
            return 'locked_out';
        }

        $login_success = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $USER = trim($user);
            
            if ($USER === $storedUser && password_verify($pw, $storedHash)) {
                $login_success = true;
                unset($_SESSION[$attemptsKey]);
                unset($_SESSION[$lockoutKey]);
            } else {
                $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
                if ($_SESSION[$attemptsKey] >= $maxAttempts) {
                    $_SESSION[$lockoutKey] = time() + $lockoutTime;
                    unset($_SESSION[$attemptsKey]);
                }
            }
        }

        if ($login_success) {
            $_SESSION['loginadmin'] = $USER;
            return 'success';
        } else {
            return 'failed';
        }
    }

    public function testLoginSuccess()
    {
        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = 'correctpassword';

        $result = $this->simulateLoginAttempt(
            'testuser',
            'correctpassword',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('success', $result);
        $this->assertEquals('testuser', $_SESSION['loginadmin']);
        $this->assertFalse(isset($_SESSION['login_attempts_127.0.0.1']));
        $this->assertFalse(isset($_SESSION['login_lockout_127.0.0.1']));
    }

    public function testLoginFailureWrongPassword()
    {
        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = 'wrongpassword';

        $result = $this->simulateLoginAttempt(
            'testuser',
            'wrongpassword',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('failed', $result);
        $this->assertEquals(1, $_SESSION['login_attempts_127.0.0.1']);
        $this->assertFalse(isset($_SESSION['loginadmin']));
    }

    public function testLoginFailureUserNotFound()
    {
        $_POST['adminName'] = 'nonexistent';
        $_POST['pw'] = 'password';

        $result = $this->simulateLoginAttempt(
            'nonexistent',
            'password',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('failed', $result);
        $this->assertEquals(1, $_SESSION['login_attempts_127.0.0.1']);
        $this->assertFalse(isset($_SESSION['loginadmin']));
    }

    public function testBruteForceLockout()
    {
        $_SESSION['login_attempts_127.0.0.1'] = 4;

        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = 'wrongpassword';

        $result = $this->simulateLoginAttempt(
            'testuser',
            'wrongpassword',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('failed', $result);
        $this->assertTrue(isset($_SESSION['login_lockout_127.0.0.1']));
        $this->assertFalse(isset($_SESSION['login_attempts_127.0.0.1']));
    }

    public function testLoginBlockedDueToLockout()
    {
        $_SESSION['login_lockout_127.0.0.1'] = time() + 300;

        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = 'correctpassword';

        $result = $this->simulateLoginAttempt(
            'testuser',
            'correctpassword',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('locked_out', $result);
        $this->assertFalse(isset($_SESSION['loginadmin']));
    }

    public function testLoginNotPostRequest()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = 'correctpassword';

        $result = $this->simulateLoginAttempt(
            'testuser',
            'correctpassword',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('failed', $result);
        $this->assertFalse(isset($_SESSION['loginadmin']));
    }

    public function testLoginClearsAttemptsOnSuccess()
    {
        $_SESSION['login_attempts_127.0.0.1'] = 3;

        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = 'correctpassword';

        $result = $this->simulateLoginAttempt(
            'testuser',
            'correctpassword',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('success', $result);
        $this->assertEquals('testuser', $_SESSION['loginadmin']);
        $this->assertFalse(isset($_SESSION['login_attempts_127.0.0.1']));
    }

    public function testLockoutDuration()
    {
        $_SESSION['login_attempts_127.0.0.1'] = 4;

        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = 'wrongpassword';

        $result = $this->simulateLoginAttempt(
            'testuser',
            'wrongpassword',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT),
            5,
            900
        );

        $this->assertEquals('failed', $result);
        $this->assertTrue(isset($_SESSION['login_lockout_127.0.0.1']));
        
        $lockoutTime = $_SESSION['login_lockout_127.0.0.1'];
        $expectedLockoutEnd = time() + 900;
        $this->assertGreaterThanOrEqual($expectedLockoutEnd - 1, $lockoutTime);
        $this->assertLessThanOrEqual($expectedLockoutEnd + 1, $lockoutTime);
    }

    public function testEmptyUsername()
    {
        $_POST['adminName'] = '';
        $_POST['pw'] = 'password';

        $result = $this->simulateLoginAttempt(
            '',
            'password',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('failed', $result);
        $this->assertEquals(1, $_SESSION['login_attempts_127.0.0.1']);
    }

    public function testEmptyPassword()
    {
        $_POST['adminName'] = 'testuser';
        $_POST['pw'] = '';

        $result = $this->simulateLoginAttempt(
            'testuser',
            '',
            'testuser',
            password_hash('correctpassword', PASSWORD_DEFAULT)
        );

        $this->assertEquals('failed', $result);
        $this->assertEquals(1, $_SESSION['login_attempts_127.0.0.1']);
    }
}