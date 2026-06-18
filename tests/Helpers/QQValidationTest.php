<?php
/**
 * Helper Tests - QQ Validation
 * Tests for QQ number validation function
 */

namespace Tests\Helpers;

use PHPUnit\Framework\TestCase;

class QQValidationTest extends TestCase
{
    /**
     * Test checkQQ validates valid QQ numbers
     * @covers ::checkQQ
     */
    public function testCheckQQValidatesValidQQNumbers(): void
    {
        // Valid QQ numbers (5 digits minimum, starting with 1-9)
        $qq = '12345';
        $result = checkQQ($qq);
        $this->assertTrue($result);
        
        $qq = '10000';
        $result = checkQQ($qq);
        $this->assertTrue($result);
        
        $qq = '123456789';
        $result = checkQQ($qq);
        $this->assertTrue($result);
        
        $qq = '9876543210';
        $result = checkQQ($qq);
        $this->assertTrue($result);
    }

    /**
     * Test checkQQ rejects invalid QQ numbers
     * @covers ::checkQQ
     */
    public function testCheckQQRejectsInvalidQQNumbers(): void
    {
        // QQ starting with 0
        $qq = '01234';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        // QQ too short (less than 5 digits)
        $qq = '1234';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        // QQ with non-numeric characters
        $qq = '1234a';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        // QQ with special characters
        $qq = '12345!';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        // Empty QQ
        $qq = '';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        // QQ with spaces
        $qq = '123 45';
        $result = checkQQ($qq);
        $this->assertFalse($result);
    }

    /**
     * Test checkQQ handles edge cases
     * @covers ::checkQQ
     */
    public function testCheckQQHandlesEdgeCases(): void
    {
        // Minimum valid QQ (5 digits starting with 1-9)
        $qq = '10000';
        $result = checkQQ($qq);
        $this->assertTrue($result);
        
        // QQ with leading zeros (invalid)
        $qq = '00001';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        // QQ with negative sign
        $qq = '-12345';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        // QQ with decimal point
        $qq = '12345.6';
        $result = checkQQ($qq);
        $this->assertFalse($result);
    }

    /**
     * Test checkQQ regex pattern
     */
    public function testCheckQQRegexPattern(): void
    {
        // Test the regex pattern directly
        $pattern = "/^[1-9][0-9]{4,}$/";
        
        // Valid matches
        $this->assertTrue(preg_match($pattern, '12345') === 1);
        $this->assertTrue(preg_match($pattern, '10000') === 1);
        $this->assertTrue(preg_match($pattern, '1234567890') === 1);
        
        // Invalid matches
        $this->assertFalse(preg_match($pattern, '01234') === 1);
        $this->assertFalse(preg_match($pattern, '1234') === 1);
        $this->assertFalse(preg_match($pattern, '') === 1);
        $this->assertFalse(preg_match($pattern, 'abcde') === 1);
    }

    /**
     * Test QQ number length limits
     */
    public function testQQNumberLengthLimits(): void
    {
        // QQ numbers can be very long
        $qq = '12345678901234567890';
        $result = checkQQ($qq);
        $this->assertTrue($result);
        
        // Minimum length is 5
        $qq = '1234';
        $result = checkQQ($qq);
        $this->assertFalse($result);
        
        $qq = '12345';
        $result = checkQQ($qq);
        $this->assertTrue($result);
    }

    /**
     * Test QQ validation in message context
     */
    public function testQQValidationInMessageContext(): void
    {
        // Simulate QQ validation in message submission
        $qq = trim('12345');
        
        if (checkQQ($qq)) {
            // QQ is valid, can be used
            $isValid = true;
        } else {
            // QQ is invalid, ignore or show warning
            $isValid = false;
        }
        
        $this->assertTrue($isValid);
        
        // Empty QQ should be allowed (optional field)
        $qq = trim('');
        
        // Empty QQ is acceptable as it's optional
        $isOptional = $qq === '' || checkQQ($qq);
        $this->assertTrue($isOptional);
        
        // Invalid QQ should be flagged
        $qq = trim('invalid');
        $isOptional = $qq === '' || checkQQ($qq);
        $this->assertFalse($isOptional);
    }
}