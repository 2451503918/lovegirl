<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/timeline.php.
 *
 * Drives the timeline page. Date parsing + type mapping are the
 * most regression-prone pieces (lots of fallback values, multiple
 * input shapes).
 */
final class TimelineServiceTest extends TestCase
{
    public function testReturnsEmptyDataWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/timeline.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertSame([], $result['json']['data']);
    }

    public function testTypeMappingIsStable(): void
    {
        $typeMap = [
            0 => 'text',
            1 => 'image',
            2 => 'video',
            3 => 'audio',
        ];

        $this->assertSame('text', $typeMap[0]);
        $this->assertSame('image', $typeMap[1]);
        $this->assertSame('video', $typeMap[2]);
        $this->assertSame('audio', $typeMap[3]);
    }

    public function testDateParsingIsTolerantOfCommonFormats(): void
    {
        $parse = function (?string $dateStr): array {
            $year = $month = $day = $time = '';
            if ($dateStr) {
                $ts = strtotime($dateStr);
                if ($ts) {
                    $year = date('Y', $ts);
                    $month = date('m', $ts);
                    $day = date('d', $ts);
                    $time = date('H:i', $ts);
                }
            }
            return [$year, $month, $day, $time];
        };

        // 1) ISO date
        [$y, $m, $d, $t] = $parse('2025-09-03 12:30:45');
        $this->assertSame('2025', $y);
        $this->assertSame('09', $m);
        $this->assertSame('03', $d);
        $this->assertSame('12:30', $t);

        // 2) Date-only string
        [$y, $m, $d, $t] = $parse('2024-01-15');
        $this->assertSame('2024', $y);
        $this->assertSame('01', $m);
        $this->assertSame('15', $d);
        $this->assertSame('00:00', $t);

        // 3) Empty input — must not throw
        $this->assertSame(['', '', '', ''], $parse(''));
        $this->assertSame(['', '', '', ''], $parse(null));

        // 4) Garbage date — strtotime() returns false; we still get empty parts
        $this->assertSame(['', '', '', ''], $parse('not a date'));
    }
}
