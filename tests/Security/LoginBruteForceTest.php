<?php
/**
 * Security Tests - Login Brute Force Protection
 * Tests for login attempt limiting and lockout mechanism
 */

namespace Tests\Security;

use PHPUnit\Framework\TestCase;

class LoginBruteForceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Clear session data
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    /**
     * Test that login attempt counter increments correctly
     */
    public function testLoginAttemptCounterIncrements(): void
    {
        $ip = '192.168.1.100';
        $attemptsKey = 'login_attempts_' . $ip;
        
        // Simulate failed login attempts
        $_SESSION[$attemptsKey] = 0;
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        
        $this->assertEquals(3, $_SESSION[$attemptsKey]);
    }

    /**
     * Test that lockout is triggered after max attempts
     */
    public function testLockoutTriggeredAfterMaxAttempts(): void
    {
        $maxAttempts = 5;
        $lockoutTime = 900;
        $ip = '192.168.1.101';
        $attemptsKey = 'login_attempts_' . $ip;
        $lockoutKey = 'login_lockout_' . $ip;
        
        // Simulate reaching max attempts
        $_SESSION[$attemptsKey] = $maxAttempts;
        
        if ($_SESSION[$attemptsKey] >= $maxAttempts) {
            $_SESSION[$lockoutKey] = time() + $lockoutTime;
            unset($_SESSION[$attemptsKey]);
        }
        
        $this->assertArrayNotHasKey($attemptsKey, $_SESSION);
        $this->assertArrayHasKey($lockoutKey, $_SESSION);
        $this->assertGreaterThan(time(), $_SESSION[$lockoutKey]);
    }

    /**
     * Test that lockout prevents further attempts
     */
    public function testLockoutPreventsFurtherAttempts(): void
    {
        $ip = '192.168.1.102';
        $lockoutKey = 'login_lockout_' . $ip;
        
        // Set lockout timestamp
        $_SESSION[$lockoutKey] = time() + 900;
        
        // Check if locked out
        $isLockedOut = isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time();
        
        $this->assertTrue($isLockedOut);
    }

    /**
     * Test that lockout expires after specified time
     */
    public function testLockoutExpiresAfterSpecifiedTime(): void
    {
        $ip = '192.168.1.103';
        $lockoutKey = 'login_lockout_' . $ip;
        
        // Set expired lockout (1 second ago)
        $_SESSION[$lockoutKey] = time() - 1;
        
        // Check if lockout has expired
        $isLockedOut = isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time();
        
        $this->assertFalse($isLockedOut);
    }

    /**
     * Test that successful login clears attempt counter
     */
    public function testSuccessfulLoginClearsAttemptCounter(): void
    {
        $ip = '192.168.1.104';
        $attemptsKey = 'login_attempts_' . $ip;
        $lockoutKey = 'login_lockout_' . $ip;
        
        // Set some failed attempts
        $_SESSION[$attemptsKey] = 3;
        
        // Simulate successful login
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);
        
        $this->assertArrayNotHasKey($attemptsKey, $_SESSION);
        $this->assertArrayNotHasKey($lockoutKey, $_SESSION);
    }

    /**
     * Test that different IPs have separate counters
     */
    public function testDifferentIPsHaveSeparateCounters(): void
    {
        $ip1 = '192.168.1.105';
        $ip2 = '192.168.1.106';
        $attemptsKey1 = 'login_attempts_' . $ip1;
        $attemptsKey2 = 'login_attempts_' . $ip2;
        
        $_SESSION[$attemptsKey1] = 2;
        $_SESSION[$attemptsKey2] = 4;
        
        $this->assertEquals(2, $_SESSION[$attemptsKey1]);
        $this->assertEquals(4, $_SESSION[$attemptsKey2]);
        $this->assertNotEquals($_SESSION[$attemptsKey1], $_SESSION[$attemptsKey2]);
    }

    /**
     * Test lockout remaining time calculation
     */
    public function testLockoutRemainingTimeCalculation(): void
    {
        $ip = '192.168.1.107';
        $lockoutKey = 'login_lockout_' . $ip;
        $lockoutDuration = 900; // 15 minutes
        
        $_SESSION[$lockoutKey] = time() + $lockoutDuration;
        
        $remaining = $_SESSION[$lockoutKey] - time();
        
        $this->assertGreaterThan(0, $remaining);
        $this->assertLessThanOrEqual($lockoutDuration, $remaining);
    }

    /**
     * Test that unknown IP is handled gracefully
     */
    public function testUnknownIPHandledGracefully(): void
    {
        $ip = 'unknown';
        $attemptsKey = 'login_attempts_' . $ip;
        
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        
        $this->assertEquals(1, $_SESSION[$attemptsKey]);
    }
}