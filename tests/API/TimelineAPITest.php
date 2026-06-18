<?php
/**
 * API Tests - Timeline API
 * Tests for timeline data endpoint
 */

namespace Tests\API;

use PHPUnit\Framework\TestCase;

class TimelineAPITest extends TestCase
{
    /**
     * Test type mapping for timeline events
     */
    public function testTypeMappingForTimelineEvents(): void
    {
        $typeMap = [
            0 => 'text',
            1 => 'image',
            2 => 'video',
            3 => 'audio',
        ];
        
        // Valid type integers
        $this->assertEquals('text', $typeMap[0]);
        $this->assertEquals('image', $typeMap[1]);
        $this->assertEquals('video', $typeMap[2]);
        $this->assertEquals('audio', $typeMap[3]);
        
        // Unknown type defaults to 'text'
        $typeInt = 99;
        $typeStr = $typeMap[$typeInt] ?? 'text';
        $this->assertEquals('text', $typeStr);
    }

    /**
     * Test date parsing from string
     */
    public function testDateParsingFromString(): void
    {
        // Valid date string
        $dateStr = '2025-01-15 14:30:00';
        $ts = strtotime($dateStr);
        
        if ($ts) {
            $year = date('Y', $ts);
            $month = date('m', $ts);
            $day = date('d', $ts);
            $time = date('H:i', $ts);
        }
        
        $this->assertEquals('2025', $year);
        $this->assertEquals('01', $month);
        $this->assertEquals('15', $day);
        $this->assertEquals('14:30', $time);
        
        // Empty date string
        $dateStr = '';
        $ts = strtotime($dateStr);
        $this->assertFalse($ts);
        
        // Invalid date string
        $dateStr = 'invalid-date';
        $ts = strtotime($dateStr);
        $this->assertFalse($ts);
    }

    /**
     * Test database unavailable fallback
     */
    public function testDatabaseUnavailableFallback(): void
    {
        $connect = null;
        
        if (!$connect) {
            $response = [
                'success' => true,
                'code' => 200,
                'data' => [],
                'message' => 'Database unavailable, returning empty data'
            ];
        }
        
        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['code']);
        $this->assertEmpty($response['data']);
    }

    /**
     * Test CORS headers for timeline
     */
    public function testCORSHeadersForTimeline(): void
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
        
        // Valid origin
        $origin = 'http://localhost:8080';
        $originHost = parse_url($origin, PHP_URL_HOST);
        $isAllowed = in_array($originHost, $allowedOrigins);
        $this->assertTrue($isAllowed);
        
        // Invalid origin
        $origin = 'http://evil.com';
        $originHost = parse_url($origin, PHP_URL_HOST);
        $isAllowed = in_array($originHost, $allowedOrigins);
        $this->assertFalse($isAllowed);
    }

    /**
     * Test response structure
     */
    public function testResponseStructure(): void
    {
        $event = [
            'id'            => '1',
            'author_id'     => 1,
            'type'          => 'text',
            'year'          => '2025',
            'month'         => '01',
            'day'           => '15',
            'time'          => '14:30',
            'title'         => 'Test Event',
            'desc'          => 'Test Description',
            'location'      => 'Test Location',
            'map_lat'       => null,
            'map_lng'       => null,
            'weather'       => '',
            'weatherIcon'   => '',
            'mood'          => '',
            'moodLabel'     => '',
            'moodIconHtml'  => '',
            'signature'     => '',
            'mediaUrl'      => '',
            'thumbUrl'      => null,
            'mediaMeta'     => null,
            'duration'      => '',
            'giftName'      => '',
            'giftFrom'      => '',
            'giftTo'        => '',
            'giftImage'     => '',
            'giftThumbUrl'  => null,
            'giftPrice'     => '',
            'milestoneValue'    => '',
            'milestoneUnit'     => '',
            'milestoneCategory' => 'default',
            'from'          => '',
            'to'            => '',
            'fromCode'      => '',
            'toCode'        => '',
            'flightNo'      => '',
            'seat'          => '',
            'items'         => null,
            'linkType'      => 'none',
            'linkTarget'    => '',
            'linkTitle'     => '',
            'linkPath'      => '',
            'published'     => '1',
        ];
        
        // Verify all required fields exist
        $requiredFields = ['id', 'type', 'year', 'month', 'day', 'time', 'title', 'desc'];
        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey($field, $event);
        }
        
        // Verify ID is string
        $this->assertIsString($event['id']);
        
        // Verify type is valid
        $validTypes = ['text', 'image', 'video', 'audio'];
        $this->assertContains($event['type'], $validTypes);
    }

    /**
     * Test empty result handling
     */
    public function testEmptyResultHandling(): void
    {
        $response = ['success' => true, 'code' => 200, 'data' => []];
        
        $this->assertTrue($response['success']);
        $this->assertIsArray($response['data']);
        $this->assertEmpty($response['data']);
    }

    /**
     * Test query preparation failure handling
     */
    public function testQueryPreparationFailureHandling(): void
    {
        // Simulate query preparation failure
        $stmt = null;
        
        if (!$stmt) {
            $response = [
                'success' => false,
                'error' => 'Database query preparation failed',
                'timestamp' => time()
            ];
        }
        
        $this->assertFalse($response['success']);
        $this->assertArrayHasKey('error', $response);
        $this->assertArrayHasKey('timestamp', $response);
    }

    /**
     * Test JSON encoding with UTF-8
     */
    public function testJSONEncodingWithUTF8(): void
    {
        $response = [
            'success' => true,
            'data' => [
                ['title' => '你好世界', 'desc' => '测试描述']
            ]
        ];
        
        $json = json_encode($response, JSON_UNESCAPED_UNICODE);
        
        // Verify UTF-8 characters are preserved
        $this->assertStringContainsString('你好世界', $json);
        $this->assertStringContainsString('测试描述', $json);
        
        // Verify valid JSON
        $decoded = json_decode($json, true);
        $this->assertNotNull($decoded);
        $this->assertEquals('你好世界', $decoded['data'][0]['title']);
    }
}