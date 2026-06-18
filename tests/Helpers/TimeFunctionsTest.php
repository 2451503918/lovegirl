<?php
/**
 * Helper Tests - Time Functions
 * Tests for time conversion and formatting functions
 */

namespace Tests\Helpers;

use PHPUnit\Framework\TestCase;

class TimeFunctionsTest extends TestCase
{
    /**
     * Test time_tran function for seconds
     * @covers ::time_tran
     */
    public function testTimeTranForSeconds(): void
    {
        // 30 seconds ago
        $time = time() - 30;
        $result = time_tran($time);
        
        $this->assertStringContainsString('秒前', $result);
        $this->assertEquals('30秒前', $result);
        
        // 1 second ago
        $time = time() - 1;
        $result = time_tran($time);
        
        $this->assertEquals('1秒前', $result);
    }

    /**
     * Test time_tran function for minutes
     * @covers ::time_tran
     */
    public function testTimeTranForMinutes(): void
    {
        // 5 minutes ago
        $time = time() - 300;
        $result = time_tran($time);
        
        $this->assertStringContainsString('分钟前', $result);
        $this->assertEquals('5分钟前', $result);
        
        // 59 minutes ago
        $time = time() - 3540;
        $result = time_tran($time);
        
        $this->assertEquals('59分钟前', $result);
    }

    /**
     * Test time_tran function for hours
     * @covers ::time_tran
     */
    public function testTimeTranForHours(): void
    {
        // 2 hours ago
        $time = time() - 7200;
        $result = time_tran($time);
        
        $this->assertStringContainsString('小时前', $result);
        $this->assertEquals('2小时前', $result);
        
        // 23 hours ago
        $time = time() - 82800;
        $result = time_tran($time);
        
        $this->assertEquals('23小时前', $result);
    }

    /**
     * Test time_tran function for days
     * @covers ::time_tran
     */
    public function testTimeTranForDays(): void
    {
        // 3 days ago
        $time = time() - 259200;
        $result = time_tran($time);
        
        $this->assertStringContainsString('天前', $result);
        $this->assertEquals('3天前', $result);
        
        // 29 days ago (within month threshold)
        $time = time() - 2505600;
        $result = time_tran($time);
        
        $this->assertEquals('29天前', $result);
    }

    /**
     * Test time_tran function for months
     * @covers ::time_tran
     */
    public function testTimeTranForMonths(): void
    {
        // 2 months ago
        $time = time() - 5184000;
        $result = time_tran($time);
        
        $this->assertStringContainsString('月前', $result);
        $this->assertEquals('2月前', $result);
        
        // 11 months ago
        $time = time() - 28512000;
        $result = time_tran($time);
        
        $this->assertEquals('11月前', $result);
    }

    /**
     * Test time_tran function for years
     * @covers ::time_tran
     */
    public function testTimeTranForYears(): void
    {
        // 1 year ago
        $time = time() - 31536000;
        $result = time_tran($time);
        
        $this->assertStringContainsString('年前', $result);
        $this->assertEquals('1年前', $result);
        
        // 5 years ago
        $time = time() - 157680000;
        $result = time_tran($time);
        
        $this->assertEquals('5年前', $result);
    }

    /**
     * Test time_tran handles empty/zero time
     * @covers ::time_tran
     */
    public function testTimeTranHandlesEmptyTime(): void
    {
        $time = 0;
        $result = time_tran($time);
        
        $this->assertEquals('', $result);
        
        $time = null;
        $result = time_tran($time);
        
        $this->assertEquals('', $result);
    }

    /**
     * Test time_tran handles negative time (future)
     * @covers ::time_tran
     */
    public function testTimeTranHandlesNegativeTime(): void
    {
        // Future time (negative difference)
        $time = time() + 3600;
        $result = time_tran($time);
        
        // Should return formatted date
        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2}/', $result);
    }

    /**
     * Test time_tran handles exact boundary values
     * @covers ::time_tran
     */
    public function testTimeTranHandlesExactBoundaryValues(): void
    {
        // Exactly 60 seconds
        $time = time() - 60;
        $result = time_tran($time);
        
        $this->assertStringContainsString('分钟前', $result);
        
        // Exactly 3600 seconds (1 hour)
        $time = time() - 3600;
        $result = time_tran($time);
        
        $this->assertStringContainsString('小时前', $result);
        
        // Exactly 86400 seconds (1 day)
        $time = time() - 86400;
        $result = time_tran($time);
        
        $this->assertStringContainsString('天前', $result);
    }

    /**
     * Test time_tran with Unix timestamp format
     * @covers ::time_tran
     */
    public function testTimeTranWithUnixTimestamp(): void
    {
        // Verify function works with standard Unix timestamp
        $time = strtotime('2025-01-15 14:30:00');
        $result = time_tran($time);
        
        // Should be a valid string output
        $this->assertNotEmpty($result);
        $this->assertIsString($result);
    }
}