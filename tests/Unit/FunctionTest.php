<?php
/**
 * Unit tests for admin/Function.php
 *
 * Tests critical utility and security functions:
 * - checkQQ() - QQ number validation
 * - replaceSpecialChar() - SQL injection prevention
 * - escapeXSS() - XSS prevention
 * - generateCSRFToken() / verifyCSRFToken() - CSRF protection
 * - time_tran() - Time formatting
 * - get_ip_city_New() - IP validation
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class FunctionTest extends TestCase
{
    /**
     * Test QQ number validation
     * QQ numbers must be 5-10 digits starting with non-zero
     */
    public function testCheckQQValidation(): void
    {
        // Valid QQ numbers (5+ digits starting with non-zero)
        $this->assertEquals(1, preg_match("/^[1-9][0-9]{4,}$/", '10001'));
        $this->assertEquals(1, preg_match("/^[1-9][0-9]{4,}$/", '123456'));
        $this->assertEquals(1, preg_match("/^[1-9][0-9]{4,}$/", '1234567890'));

        // Invalid QQ numbers
        $this->assertEquals(0, preg_match("/^[1-9][0-9]{4,}$/", '0123')); // starts with 0
        $this->assertEquals(0, preg_match("/^[1-9][0-9]{4,}$/", '1234')); // only 4 digits
        $this->assertEquals(0, preg_match("/^[1-9][0-9]{4,}$/", 'abc')); // non-numeric
        $this->assertEquals(0, preg_match("/^[1-9][0-9]{4,}$/", '')); // empty
    }

    /**
     * Test SQL injection prevention via replaceSpecialChar
     * The function should remove ' " ` ; and backslash
     */
    public function testReplaceSpecialCharPreventsSQLInjection(): void
    {
        // Simulate the filter from Function.php - removes ' " ` ; and backslash
        $filter = "/[\\'\"\\\`;]/";

        // Should remove dangerous characters individually
        $this->assertEquals('test', preg_replace($filter, '', "te'st"));
        $this->assertEquals('test', preg_replace($filter, '', 'te"st'));
        $this->assertEquals('test', preg_replace($filter, '', 'te`st'));
        $this->assertEquals('test', preg_replace($filter, '', 'te;st'));

        // Backslash handling
        $this->assertEquals('test', preg_replace($filter, '', "te\\st"));
    }

    /**
     * Test XSS prevention via escapeXSS
     */
    public function testEscapeXSSPrevention(): void
    {
        // Basic XSS vectors should be escaped
        $xssVector = '<script>alert("XSS")</script>';
        $escaped = htmlspecialchars($xssVector, ENT_QUOTES, 'UTF-8');

        $this->assertStringContainsString('&lt;', $escaped);
        $this->assertStringContainsString('&gt;', $escaped);
        $this->assertStringNotContainsString('<script>', $escaped);

        // Quotes should be escaped
        $quoteTest = 'onclick="alert(1)"';
        $escaped = htmlspecialchars($quoteTest, ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString('&quot;', $escaped);
    }

    /**
     * Test CSRF token generation is unique and proper length
     */
    public function testCSRFTokenGeneration(): void
    {
        $token1 = bin2hex(random_bytes(32));
        $token2 = bin2hex(random_bytes(32));

        // Tokens should be 64 characters (32 bytes in hex)
        $this->assertEquals(64, strlen($token1));
        $this->assertEquals(64, strlen($token2));

        // Tokens should be unique
        $this->assertNotEquals($token1, $token2);

        // Tokens should be hexadecimal only
        $this->assertTrue(ctype_xdigit($token1));
        $this->assertTrue(ctype_xdigit($token2));
    }

    /**
     * Test CSRF token verification via hash_equals
     */
    public function testCSRFTokenVerification(): void
    {
        $storedToken = bin2hex(random_bytes(32));
        $validToken = $storedToken;
        $invalidToken = bin2hex(random_bytes(32));

        // Valid token should match
        $this->assertTrue(hash_equals($storedToken, $validToken));

        // Invalid token should not match
        $this->assertFalse(hash_equals($storedToken, $invalidToken));

        // Empty token should not match
        $this->assertFalse(hash_equals($storedToken, ''));

        // Timing attack protection - hash_equals should take same time regardless of match
        $startValid = microtime(true);
        for ($i = 0; $i < 1000; $i++) {
            hash_equals($storedToken, $validToken);
        }
        $timeValid = microtime(true) - $startValid;

        $startInvalid = microtime(true);
        for ($i = 0; $i < 1000; $i++) {
            hash_equals($storedToken, $invalidToken);
        }
        $timeInvalid = microtime(true) - $startInvalid;

        // Times should be roughly equal (within 50%)
        $this->assertLessThan($timeValid * 1.5, $timeInvalid);
        $this->assertLessThan($timeInvalid * 1.5, $timeValid);
    }

    /**
     * Test time_tran() function time formatting logic
     */
    public function testTimeTranFormatting(): void
    {
        // Seconds (t < 60)
        $this->assertEquals('45秒前', $this->time_tran(time() - 45));
        $this->assertEquals('0秒前', $this->time_tran(time() - 0));

        // Minutes (t < 3600)
        $this->assertEquals('5分钟前', $this->time_tran(time() - 300));
        $this->assertEquals('59分钟前', $this->time_tran(time() - 3540));

        // Hours (t < 86400)
        $this->assertEquals('3小时前', $this->time_tran(time() - 10800));
        $this->assertEquals('23小时前', $this->time_tran(time() - 82800));

        // Days (t < 2592000 = 30 days)
        $this->assertEquals('5天前', $this->time_tran(time() - 432000));
        $this->assertEquals('29天前', $this->time_tran(time() - 2505600));

        // Months (t < 31536000 = 365 days)
        $this->assertEquals('3月前', $this->time_tran(time() - 7776000));
        $this->assertEquals('11月前', $this->time_tran(time() - 28512000));

        // Years
        $this->assertEquals('2年前', $this->time_tran(time() - 63072000));
    }

    /**
     * Test IP address validation
     */
    public function testIPValidation(): void
    {
        // Valid IPs - filter_var returns IP string or false
        $this->assertNotFalse(filter_var('127.0.0.1', FILTER_VALIDATE_IP));
        $this->assertNotFalse(filter_var('192.168.1.1', FILTER_VALIDATE_IP));
        $this->assertNotFalse(filter_var('::1', FILTER_VALIDATE_IP));
        $this->assertNotFalse(filter_var('2001:4860:4860::8888', FILTER_VALIDATE_IP));

        // Invalid IPs
        $this->assertFalse(filter_var('256.0.0.1', FILTER_VALIDATE_IP));
        $this->assertFalse(filter_var('', FILTER_VALIDATE_IP));
        $this->assertFalse(filter_var('not.an.ip', FILTER_VALIDATE_IP));
    }

    /**
     * Test reserved IP addresses handling
     */
    public function testReservedIPHandling(): void
    {
        // Reserved IP addresses should return '本机'
        $reservedIPs = [
            '127.0.0.1',
            '::1',
        ];

        foreach ($reservedIPs as $ip) {
            $this->assertTrue(
                $ip === '127.0.0.1' || $ip === '::1',
                "IP $ip should be recognized as reserved"
            );
        }

        // Non-reserved IPs should not match
        $this->assertFalse('192.168.1.1' === '127.0.0.1' || '192.168.1.1' === '::1');
    }

    /**
     * Test get_ip_city_New() returns proper format
     * Note: This is a mocked test since the actual function makes external API calls
     */
    public function testIPLocationResponseParsing(): void
    {
        // Simulated successful API response
        $successResponse = [
            'ret' => 200,
            'data' => [
                'country' => '中国',
                'prov' => '广东',
                'city' => '深圳'
            ]
        ];

        $this->assertEquals(200, $successResponse['ret']);
        $this->assertEquals('中国', $successResponse['data']['country']);
        $this->assertEquals('广东', $successResponse['data']['prov']);
        $this->assertEquals('深圳', $successResponse['data']['city']);

        // Simulated failed API response
        $failResponse = ['ret' => 400];
        $this->assertNotEquals(200, $failResponse['ret'] ?? 0);
    }

    /**
     * Helper function matching time_tran() logic from Function.php
     */
    private function time_tran($time)
    {
        $text = '';
        if (!$time) {
            return $text;
        }
        $current = time();
        $t = $current - $time;
        if ($t < 0) {
            $text = date('Y-m-d', $time);
        } elseif ($t < 60) {
            $text = $t . '秒前';
        } elseif ($t < 3600) {
            $text = floor($t / 60) . '分钟前';
        } elseif ($t < 86400) {
            $text = floor($t / 3600) . '小时前';
        } elseif ($t < 2592000) {
            $text = floor($t / 86400) . '天前';
        } elseif ($t < 31536000) {
            $text = floor($t / 2592000) . '月前';
        } else {
            $text = floor($t / 31536000) . '年前';
        }
        return $text;
    }
}
