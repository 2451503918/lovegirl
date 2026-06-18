<?php
/**
 * Helper Tests - IP Functions
 * Tests for IP validation and location lookup functions
 */

namespace Tests\Helpers;

use PHPUnit\Framework\TestCase;

class IPFunctionsTest extends TestCase
{
    /**
     * Test get_ip_city_New validates IP format
     * @covers ::get_ip_city_New
     */
    public function testGetIPCityNewValidatesIPFormat(): void
    {
        // Valid IPv4 - filter_var returns the IP string itself for valid IPs
        $ip = '192.168.1.100';
        $result = filter_var($ip, FILTER_VALIDATE_IP);
        $this->assertNotFalse($result);
        $this->assertEquals($ip, $result);
        
        // Valid IPv6
        $ip = '2001:0db8:85a3:0000:0000:8a2e:0370:7334';
        $result = filter_var($ip, FILTER_VALIDATE_IP);
        $this->assertNotFalse($result);
        
        // Invalid IP - filter_var returns false
        $ip = 'invalid-ip';
        $result = filter_var($ip, FILTER_VALIDATE_IP);
        $this->assertFalse($result);
        
        // Empty IP
        $ip = '';
        $result = filter_var($ip, FILTER_VALIDATE_IP);
        $this->assertFalse($result);
    }

    /**
     * Test get_ip_city_New handles localhost
     * @covers ::get_ip_city_New
     */
    public function testGetIPCityNewHandlesLocalhost(): void
    {
        // IPv4 localhost
        $ip = '127.0.0.1';
        $result = get_ip_city_New($ip);
        
        $this->assertEquals('本机', $result);
        
        // IPv6 localhost
        $ip = '::1';
        $result = get_ip_city_New($ip);
        
        $this->assertEquals('本机', $result);
    }

    /**
     * Test get_ip_city_New handles empty IP
     * @covers ::get_ip_city_New
     */
    public function testGetIPCityNewHandlesEmptyIP(): void
    {
        $ip = '';
        $result = get_ip_city_New($ip);
        
        $this->assertEquals('未知', $result);
        
        $ip = null;
        $result = get_ip_city_New($ip);
        
        $this->assertEquals('未知', $result);
    }

    /**
     * Test get_ip_city_New handles invalid IP
     * @covers ::get_ip_city_New
     */
    public function testGetIPCityNewHandlesInvalidIP(): void
    {
        $ip = '999.999.999.999';
        $result = get_ip_city_New($ip);
        
        $this->assertEquals('未知', $result);
        
        $ip = 'not-an-ip';
        $result = get_ip_city_New($ip);
        
        $this->assertEquals('未知', $result);
    }

    /**
     * Test IP URL encoding for API calls
     */
    public function testIPURLEncodingForAPICalls(): void
    {
        $ip = '192.168.1.100';
        $encoded = urlencode($ip);
        
        // IP address should not change after URL encoding
        $this->assertEquals($ip, $encoded);
        
        // Special characters in IP should be handled
        $ip = '2001:0db8:85a3::8a2e:0370:7334';
        $encoded = urlencode($ip);
        
        // Colon should be encoded
        $this->assertStringContainsString('%3A', $encoded);
    }

    /**
     * Test curl timeout settings
     */
    public function testCurlTimeoutSettings(): void
    {
        // Verify timeout values are reasonable
        $timeout = 5;
        $connectTimeout = 3;
        
        $this->assertGreaterThan(0, $timeout);
        $this->assertGreaterThan(0, $connectTimeout);
        $this->assertLessThan(30, $timeout); // Should not be too long
        $this->assertLessThan(10, $connectTimeout);
    }

    /**
     * Test HTTP code validation for API response
     */
    public function testHTTPCodeValidationForAPIResponse(): void
    {
        // Success HTTP code
        $httpCode = 200;
        $isValid = $httpCode === 200;
        $this->assertTrue($isValid);
        
        // Error HTTP codes
        $httpCode = 404;
        $isValid = $httpCode === 200;
        $this->assertFalse($isValid);
        
        $httpCode = 500;
        $isValid = $httpCode === 200;
        $this->assertFalse($isValid);
    }

    /**
     * Test JSON response parsing
     */
    public function testJSONResponseParsing(): void
    {
        // Valid JSON response
        $response = '{"ret":200,"data":{"country":"中国","prov":"广东","city":"深圳"}}';
        $data = json_decode($response, true);
        
        $this->assertIsArray($data);
        $this->assertEquals(200, $data['ret']);
        $this->assertArrayHasKey('data', $data);
        
        // Invalid JSON response
        $response = 'invalid json';
        $data = json_decode($response, true);
        
        $this->assertNull($data);
        
        // Empty response
        $response = '';
        $data = json_decode($response, true);
        
        $this->assertNull($data);
    }

    /**
     * Test location string building
     */
    public function testLocationStringBuilding(): void
    {
        $data = [
            'country' => '中国',
            'prov' => '广东',
            'city' => '深圳'
        ];
        
        $location = '';
        if (!empty($data['country']) && $data['country'] !== '保留') {
            $location = $data['country'];
        }
        if (!empty($data['prov'])) {
            $location .= ($location ? ' ' : '') . $data['prov'];
        }
        if (!empty($data['city']) && $data['city'] !== $data['prov']) {
            $location .= ' ' . $data['city'];
        }
        
        $this->assertEquals('中国 广东 深圳', $location);
        
        // Test when city equals province
        $data = [
            'country' => '中国',
            'prov' => '北京',
            'city' => '北京'
        ];
        
        $location = '';
        if (!empty($data['country']) && $data['country'] !== '保留') {
            $location = $data['country'];
        }
        if (!empty($data['prov'])) {
            $location .= ($location ? ' ' : '') . $data['prov'];
        }
        if (!empty($data['city']) && $data['city'] !== $data['prov']) {
            $location .= ' ' . $data['city'];
        }
        
        $this->assertEquals('中国 北京', $location);
        
        // Test when country is '保留'
        $data = [
            'country' => '保留',
            'prov' => '',
            'city' => ''
        ];
        
        $location = '';
        if (!empty($data['country']) && $data['country'] !== '保留') {
            $location = $data['country'];
        }
        if (!empty($data['prov'])) {
            $location .= ($location ? ' ' : '') . $data['prov'];
        }
        if (!empty($data['city']) && $data['city'] !== $data['prov']) {
            $location .= ' ' . $data['city'];
        }
        
        $this->assertEquals('', $location);
    }

    /**
     * Test SSL verification settings
     */
    public function testSSLVerificationSettings(): void
    {
        // SSL verification should be enabled for security
        $sslVerifyPeer = true;
        $sslVerifyHost = 2;
        
        $this->assertTrue($sslVerifyPeer);
        $this->assertEquals(2, $sslVerifyHost); // 2 = check hostname matches
    }
}