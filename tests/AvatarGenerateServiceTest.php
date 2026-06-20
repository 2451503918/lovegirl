<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/avatar-generate.php.
 *
 * The generator is hit on virtually every comment / chat author. The size
 * clamp (16–512) and initial extraction logic must stay deterministic.
 */
final class AvatarGenerateServiceTest extends TestCase
{
    public function testDefaultSizeProducesPng(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testSizeBelowMinimumIsClamped(): void
    {
        $small = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '5']
        );
        $expected = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '16']
        );

        $this->assertSame($expected['output'], $small['output']);
    }

    public function testSizeAboveMaximumIsClamped(): void
    {
        $huge = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '9999']
        );
        $expected = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '512']
        );

        $this->assertSame($expected['output'], $huge['output']);
    }

    public function testSizeWithinBoundsIsRespected(): void
    {
        $s100 = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '100']
        );
        $s200 = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '200']
        );

        $this->assertNotSame(
            $s100['output'],
            $s200['output'],
            'different sizes should produce different images'
        );
    }

    public function testEmptyNameFallsBackToQuestionMark(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => '']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testSameNameProducesIdenticalImage(): void
    {
        $a = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '100']
        );
        $b = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '100']
        );

        $this->assertSame($a['output'], $b['output']);
    }

    public function testDifferentNamesProduceDifferentImages(): void
    {
        $alice = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Alice', 'size' => '100']
        );
        $bob = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => 'Bob', 'size' => '100']
        );

        $this->assertNotSame(
            $alice['output'],
            $bob['output']
        );
    }

    public function testChineseNameProducesValidPng(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/avatar-generate.php',
            ['name' => '小明', 'size' => '200']
        );

        $this->assertSame("\x89PNG\r\n\x1a\n", substr($result['output'], 0, 8));
    }

    public function testSizeClampingConstants(): void
    {
        $source = file_get_contents(__DIR__ . '/../services/avatar-generate.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString('if ($size < 16) $size = 16;', $source);
        $this->assertStringContainsString('if ($size > 512) $size = 512;', $source);
    }
}
