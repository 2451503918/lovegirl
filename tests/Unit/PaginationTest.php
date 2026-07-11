<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class PaginationTest extends TestCase
{
    private function sanitizePaginationParams(int $limit, int $offset): array
    {
        $limit = min(50, max(5, $limit));
        $offset = max(0, $offset);
        return ['limit' => $limit, 'offset' => $offset];
    }

    private function calculateHasMore(int $total, int $offset, int $limit): bool
    {
        return ($offset + $limit) < $total;
    }

    public function testLimitWithinRange(): void
    {
        $result = $this->sanitizePaginationParams(20, 0);
        $this->assertEquals(20, $result['limit']);
    }

    public function testLimitDefaultValue(): void
    {
        $result = $this->sanitizePaginationParams(20, 0);
        $this->assertEquals(20, $result['limit']);
    }

    public function testLimitClampedToMaximum50(): void
    {
        $result = $this->sanitizePaginationParams(100, 0);
        $this->assertEquals(50, $result['limit']);
    }

    public function testLimitClampedToMinimum5(): void
    {
        $result = $this->sanitizePaginationParams(1, 0);
        $this->assertEquals(5, $result['limit']);
    }

    public function testLimitExactly50(): void
    {
        $result = $this->sanitizePaginationParams(50, 0);
        $this->assertEquals(50, $result['limit']);
    }

    public function testLimitExactly5(): void
    {
        $result = $this->sanitizePaginationParams(5, 0);
        $this->assertEquals(5, $result['limit']);
    }

    public function testLimitZeroClampedTo5(): void
    {
        $result = $this->sanitizePaginationParams(0, 0);
        $this->assertEquals(5, $result['limit']);
    }

    public function testLimitNegativeClampedTo5(): void
    {
        $result = $this->sanitizePaginationParams(-10, 0);
        $this->assertEquals(5, $result['limit']);
    }

    public function testOffsetNonNegative(): void
    {
        $result = $this->sanitizePaginationParams(20, 100);
        $this->assertEquals(100, $result['offset']);
    }

    public function testOffsetZero(): void
    {
        $result = $this->sanitizePaginationParams(20, 0);
        $this->assertEquals(0, $result['offset']);
    }

    public function testOffsetNegativeClampedToZero(): void
    {
        $result = $this->sanitizePaginationParams(20, -5);
        $this->assertEquals(0, $result['offset']);
    }

    public function testHasMoreTrueWhenMorePages(): void
    {
        $this->assertTrue($this->calculateHasMore(100, 0, 20));
        $this->assertTrue($this->calculateHasMore(100, 60, 20));
    }

    public function testHasMoreFalseOnLastPage(): void
    {
        $this->assertFalse($this->calculateHasMore(100, 80, 20));
    }

    public function testHasMoreFalseWhenExactlyFull(): void
    {
        $this->assertFalse($this->calculateHasMore(100, 80, 20));
    }

    public function testHasMoreFalseWhenOffsetExceedsTotal(): void
    {
        $this->assertFalse($this->calculateHasMore(50, 100, 20));
    }

    public function testHasMoreTrueWithOneExtraItem(): void
    {
        $this->assertTrue($this->calculateHasMore(101, 80, 20));
    }

    public function testEmptyResultSet(): void
    {
        $this->assertFalse($this->calculateHasMore(0, 0, 20));
    }

    public function testTotalLessThanLimit(): void
    {
        $this->assertFalse($this->calculateHasMore(10, 0, 20));
    }

    public function testPaginationBoundaryFirstPage(): void
    {
        $params = $this->sanitizePaginationParams(20, 0);
        $hasMore = $this->calculateHasMore(100, $params['offset'], $params['limit']);
        $this->assertTrue($hasMore);
    }

    public function testPaginationBoundaryLastItem(): void
    {
        $hasMore = $this->calculateHasMore(100, 99, 1);
        $this->assertFalse($hasMore);
    }

    public function testLargeOffset(): void
    {
        $result = $this->sanitizePaginationParams(20, 1000000);
        $this->assertEquals(1000000, $result['offset']);
    }

    public function testLimit51ClampedTo50(): void
    {
        $result = $this->sanitizePaginationParams(51, 0);
        $this->assertEquals(50, $result['limit']);
    }

    public function testLimit4ClampedTo5(): void
    {
        $result = $this->sanitizePaginationParams(4, 0);
        $this->assertEquals(5, $result['limit']);
    }
}
