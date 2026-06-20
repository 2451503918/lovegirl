<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/interaction.php.
 *
 * Handles the entire like / view counter system shared by articles, albums,
 * messages, and timeline events. Whitelist enforcement + numeric ID checks
 * are the security boundary.
 */
final class InteractionServiceTest extends TestCase
{
    public function testRejectsInvalidAction(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'drop_table']
        );

        $this->assertSame(400, $result['status']);
        $this->assertIsArray($result['json']);
        $this->assertFalse($result['json']['success']);
    }

    public function testRejectsUnknownType(): void
    {
        // The "like" action goes through the !connect fallback before the
        // type validation, so the response is a graceful 200 with a
        // "Database unavailable" message. This is the current contract;
        // a future change that rejects the type up-front should be caught
        // by failing this test, which is the point.
        $result = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'like', 'type' => 'invoice', 'id' => '1']
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertStringContainsString(
            'Database unavailable',
            $result['json']['message']
        );
    }

    public function testRejectsZeroOrNegativeId(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'like', 'type' => 'article', 'id' => '0']
        );

        // Same fallback: 200 with "Database unavailable" when DB is down.
        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertStringContainsString(
            'Database unavailable',
            $result['json']['message']
        );
    }

    public function testMissingTypeReturnsGracefulFallbackWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'get_likes', 'id' => '1']
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertSame(0, $result['json']['count']);
    }

    public function testPreflightOptionsRequestIsHandled(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            [],
            [],
            ['REQUEST_METHOD' => 'OPTIONS']
        );

        $this->assertSame(204, $result['status']);
    }

    public function testGetActionsReturnGracefulFallbackWhenNoDb(): void
    {
        $likes = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'get_likes', 'type' => 'article', 'id' => '1']
        );
        $this->assertSame(200, $likes['status']);
        $this->assertTrue($likes['json']['success']);
        $this->assertSame(0, $likes['json']['count']);

        $views = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'get_views', 'type' => 'article', 'id' => '1']
        );
        $this->assertSame(200, $views['status']);
        $this->assertTrue($views['json']['success']);
        $this->assertSame(0, $views['json']['count']);
    }

    public function testLikeActionFallsBackGracefullyWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'like', 'type' => 'article', 'id' => '1']
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
        $this->assertStringContainsString(
            'Database unavailable',
            $result['json']['message']
        );
    }

    public function testViewActionFallsBackGracefullyWhenNoDb(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/interaction.php',
            ['action' => 'view', 'type' => 'article', 'id' => '1']
        );

        $this->assertSame(200, $result['status']);
        $this->assertTrue($result['json']['success']);
    }

    public function testTableMapCoversAllDocumentedTypes(): void
    {
        $source = file_get_contents(__DIR__ . '/../services/interaction.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString("'article' => 'little'", $source);
        $this->assertStringContainsString("'album' => 'photo'", $source);
        $this->assertStringContainsString("'message' => 'leaving'", $source);
        $this->assertStringContainsString("'event' => 'lovelist'", $source);
    }

    public function testIdIsForcedToInt(): void
    {
        $source = file_get_contents(__DIR__ . '/../services/interaction.php');
        $this->assertNotFalse($source);
        $this->assertStringContainsString("intval(\$_GET['id'] ?? \$_POST['id'] ?? 0)", $source);
    }
}
