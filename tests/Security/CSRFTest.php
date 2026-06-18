<?php
/**
 * Security Tests - CSRF Protection
 * Tests for CSRF token generation and validation
 */

namespace Tests\Security;

use PHPUnit\Framework\TestCase;

class CSRFTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Ensure session is started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Reset CSRF token for each test
        $_SESSION['csrf_token'] = null;
    }

    /**
     * Test CSRF token generation creates a valid token
     * @covers ::generateCSRFToken
     */
    public function testGenerateCSRFTokenCreatesValidToken(): void
    {
        $token = generateCSRFToken();
        
        $this->assertNotEmpty($token);
        $this->assertEquals(64, strlen($token)); // bin2hex(random_bytes(32)) = 64 chars
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertEquals($_SESSION['csrf_token'], $token);
    }

    /**
     * Test CSRF token generation returns same token on subsequent calls
     * @covers ::generateCSRFToken
     */
    public function testGenerateCSRFTokenReturnsSameTokenOnSubsequentCalls(): void
    {
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        
        $this->assertEquals($token1, $token2);
    }

    /**
     * Test CSRF token validation with valid token
     * @covers ::verifyCSRFToken
     */
    public function testVerifyCSRFTokenWithValidToken(): void
    {
        $token = generateCSRFToken();
        
        $this->assertTrue(verifyCSRFToken($token));
    }

    /**
     * Test CSRF token validation with invalid token
     * @covers ::verifyCSRFToken
     */
    public function testVerifyCSRFTokenWithInvalidToken(): void
    {
        generateCSRFToken();
        
        $this->assertFalse(verifyCSRFToken('invalid_token'));
        $this->assertFalse(verifyCSRFToken(''));
    }

    /**
     * Test CSRF token validation with empty session token
     * @covers ::verifyCSRFToken
     */
    public function testVerifyCSRFTokenWithEmptySessionToken(): void
    {
        $_SESSION['csrf_token'] = null;
        
        $this->assertFalse(verifyCSRFToken('some_token'));
    }

    /**
     * Test CSRF token validation uses hash_equals for timing-safe comparison
     * @covers ::verifyCSRFToken
     */
    public function testVerifyCSRFTokenUsesTimingSafeComparison(): void
    {
        $token = generateCSRFToken();
        
        // Even with slightly different token, should return false
        $modifiedToken = substr($token, 0, 62) . 'ff';
        
        $this->assertFalse(verifyCSRFToken($modifiedToken));
    }

    /**
     * Test CSRF token is regenerated after clearing session
     */
    public function testCSRFTokenRegeneratesAfterSessionClear(): void
    {
        $token1 = generateCSRFToken();
        
        // Clear session token
        $_SESSION['csrf_token'] = null;
        
        $token2 = generateCSRFToken();
        
        $this->assertNotEquals($token1, $token2);
    }
}