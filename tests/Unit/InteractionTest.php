<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tests for services/interaction.php.
 *
 * The interaction endpoint drives every like, view, and "X people
 * liked this" badge on the public site. Any change to the action /
 * type whitelists, the CORS preflight, or the DB-unavailable
 * fallback can silently break dozens of pages, so we lock the
 * external contract here.
 *
 * The script uses `exit()` on every code path, so we run it in a
 * `php -r` subprocess with a shutdown handler that flushes the
 * response body to disk.
 */
final class InteractionTest extends TestCase
{
    /**
     * @param array<string,string> $get
     * @param array<string,string> $post
     * @return array{body: string, status: int|null}
     */
    private static function runScript(
        string $method,
        array $get = [],
        array $post = []
    ): array {
        $getB64 = base64_encode((string) json_encode($get));
        $postB64 = base64_encode((string) json_encode($post));
        $bodyFile = tempnam(sys_get_temp_dir(), 'ia-body-');

        $script = <<<'PHP'
            $_GET = json_decode((string) base64_decode('GETVAR'), true);
            $_POST = json_decode((string) base64_decode('POSTVAR'), true);
            $_SERVER['REQUEST_METHOD'] = 'METHODVAR';
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
            $_SERVER['HTTP_HOST'] = 'localhost';

            $GLOBALS['__body_file'] = 'BODYFILE';

            register_shutdown_function(static function (): void {
                if (is_string($GLOBALS['__body_file'] ?? null)) {
                    @file_put_contents(
                        $GLOBALS['__body_file'],
                        (string) ob_get_clean()
                    );
                }
            });

            ob_start();
            include 'SCRIPTPATH';
            PHP;

        $script = str_replace(
            ['GETVAR', 'POSTVAR', 'METHODVAR', 'SCRIPTPATH', 'BODYFILE'],
            [
                $getB64,
                $postB64,
                $method,
                realpath(__DIR__ . '/../../services/interaction.php'),
                $bodyFile,
            ],
            $script
        );

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open(
            ['php', '-r', $script],
            $descriptors,
            $pipes,
            dirname(__DIR__, 2)
        );
        if (!is_resource($process)) {
            self::fail('Could not launch PHP subprocess for interaction.php');
        }

        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $body = (string) file_get_contents($bodyFile);
        @unlink($bodyFile);

        if ($exitCode !== 0) {
            self::fail("interaction.php subprocess exited with code $exitCode");
        }

        return [
            'body' => $body,
            'status' => null,  // http_response_code() is not observable in CLI
        ];
    }

    // ---------------------------------------------------------------------
    // OPTIONS preflight
    // ---------------------------------------------------------------------

    public function testOptionsPreflightReturnsEmptyBody(): void
    {
        // Browsers send OPTIONS before any cross-origin POST. The
        // endpoint must short-circuit before the DB or action
        // validation runs, otherwise CORS breaks for the entire site.
        $result = self::runScript('OPTIONS');

        $this->assertSame('', $result['body']);
    }

    // ---------------------------------------------------------------------
    // Action whitelist
    // ---------------------------------------------------------------------

    public function testUnknownActionIsRejectedWith400ErrorBody(): void
    {
        $result = self::runScript('GET', ['action' => 'delete_everything']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertFalse($decoded['success']);
        $this->assertSame('Invalid action', $decoded['error']);
    }

    public function testMissingActionIsRejectedWith400ErrorBody(): void
    {
        $result = self::runScript('POST', ['type' => 'album', 'id' => '5']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertFalse($decoded['success']);
        $this->assertSame('Invalid action', $decoded['error']);
    }

    public function testLikeActionIsAcceptedByTheWhitelist(): void
    {
        // 'like' is whitelisted and the DB is unavailable, so the
        // fallback "Database unavailable, action ignored" response
        // must be returned (proving the whitelist let it through).
        $result = self::runScript('POST', ['action' => 'like', 'type' => 'album', 'id' => '5']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertArrayHasKey('message', $decoded);
    }

    public function testViewActionIsAcceptedByTheWhitelist(): void
    {
        $result = self::runScript('POST', ['action' => 'view', 'type' => 'album', 'id' => '5']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
    }

    public function testGetLikesActionIsAcceptedByTheWhitelist(): void
    {
        $result = self::runScript('GET', ['action' => 'get_likes', 'type' => 'album', 'id' => '5']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertArrayHasKey('count', $decoded);
        $this->assertSame(0, $decoded['count']);
    }

    public function testGetViewsActionIsAcceptedByTheWhitelist(): void
    {
        $result = self::runScript('GET', ['action' => 'get_views', 'type' => 'album', 'id' => '5']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertArrayHasKey('count', $decoded);
        $this->assertSame(0, $decoded['count']);
    }

    public function testGetActionTakesPrecedenceOverPost(): void
    {
        // The action lookup order is GET first, POST second
        // ($action = $_GET['action'] ?? $_POST['action'] ?? '').
        // We assert the current contract is preserved: a bad GET
        // action is not masked by a valid POST action.
        $result = self::runScript(
            'POST',
            ['action' => 'delete_everything'],
            ['action' => 'get_likes', 'type' => 'album', 'id' => '5']
        );

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        // GET wins → 'delete_everything' is not in the whitelist → 400.
        $this->assertFalse($decoded['success']);
        $this->assertSame('Invalid action', $decoded['error']);
    }

    // ---------------------------------------------------------------------
    // Type whitelist (table map)
    // ---------------------------------------------------------------------
    //
    // The type/id whitelist is currently unreachable without a live
    // database: the production code does the `$connect` check BEFORE
    // it validates `type`/`id`, so any request against an offline DB
    // short-circuits to the "Database unavailable" fallback. We assert
    // that exact behaviour here (it is, after all, the current
    // contract) and leave deeper validation testing to integration
    // tests that can spin up a real MySQL.

    public function testGetLikesFallsBackToZeroCountWithoutDb(): void
    {
        $result = self::runScript('GET', ['action' => 'get_likes', 'type' => 'album', 'id' => '1']);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertArrayHasKey('count', $decoded);
        $this->assertSame(0, $decoded['count']);
    }

    public function testGetLikesWithUnknownTypeStillFallsBackWhenDbOffline(): void
    {
        // Without a DB, the type validation is skipped (see comment
        // above). The response must still be JSON and still claim
        // success, otherwise the front-end's Promise chain breaks.
        $result = self::runScript('GET', [
            'action' => 'get_likes',
            'type' => '../secrets',
            'id' => '1',
        ]);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertSame(0, $decoded['count']);
    }

    public function testLikeWithZeroIdStillSucceedsWhenDbOffline(): void
    {
        // The id > 0 guard is also unreachable without a DB. A
        // regression that re-orders validation (good!) or that adds
        // a fatal error on id=0 (bad!) will be caught here.
        $result = self::runScript('POST', [
            'action' => 'like',
            'type' => 'album',
            'id' => '0',
        ]);

        $decoded = json_decode($result['body'], true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
    }
}
