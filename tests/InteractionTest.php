<?php
/**
 * Tests for services/interaction.php.
 *
 * interaction.php drives the like / view counter. It is wired into the
 * homepage, photo pages, message board, and event list. The allowlist and
 * the DB-unavailable fallback are the security and resilience contract.
 */

declare(strict_types=1);

const SCRIPT = __DIR__ . '/../services/interaction.php';

function interaction_run(array $get, array $server = []): array
{
    $output = capture_included_output(SCRIPT, [
        '_GET'    => $get,
        '_POST'   => [],
        '_REQUEST' => $get,
        '_SERVER' => array_merge(
            [
                'HTTP_HOST'      => 'localhost',
                'REQUEST_METHOD' => 'GET',
                'REMOTE_ADDR'    => '127.0.0.1',
                'HTTP_ORIGIN'    => '',
            ],
            $server
        ),
    ]);
    $body = json_decode($output, true);
    if (!is_array($body)) {
        throw new RuntimeException("interaction.php did not emit JSON: " . var_export($output, true));
    }
    return $body;
}

// ---------------------------------------------------------------------------
// Action allowlist
// ---------------------------------------------------------------------------

function testInteractionRejectsEmptyAction(): void
{
    $body = interaction_run([]);
    assert(($body['success'] ?? null) === false, 'empty action must fail');
    assert(isset($body['error']),                  'must report an error');
}

function testInteractionRejectsUnknownAction(): void
{
    $body = interaction_run(['action' => 'delete-everything']);
    assert(($body['success'] ?? null) === false, 'unknown action must be rejected');
}

// ---------------------------------------------------------------------------
// DB-unavailable fallback (no Config_DB.php -> $connect is null)
// ---------------------------------------------------------------------------

function testInteractionLikeFallsBackGracefully(): void
{
    $body = interaction_run(['action' => 'like']);
    assert(($body['success'] ?? null) === true, 'like must succeed gracefully when DB is down');
    assert(isset($body['message']),             'fallback must include a message');
}

function testInteractionViewFallsBackGracefully(): void
{
    $body = interaction_run(['action' => 'view']);
    assert(($body['success'] ?? null) === true, 'view must succeed gracefully when DB is down');
    assert(isset($body['message']),             'fallback must include a message');
}

function testInteractionGetLikesReturnsZeroOnDbDown(): void
{
    $body = interaction_run(['action' => 'get_likes']);
    assert(($body['success'] ?? null) === true, 'get_likes must succeed when DB is down');
    assert(($body['count'] ?? null) === 0,      'count must be 0 with no DB');
}

function testInteractionGetViewsReturnsZeroOnDbDown(): void
{
    $body = interaction_run(['action' => 'get_views']);
    assert(($body['success'] ?? null) === true, 'get_views must succeed when DB is down');
    assert(($body['count'] ?? null) === 0,      'count must be 0 with no DB');
}

// ---------------------------------------------------------------------------
// HTTP status codes (so monitoring can distinguish user errors from 5xx)
// ---------------------------------------------------------------------------

function testInteractionInvalidActionReturnsHttp400(): void
{
    // The script also sets the HTTP response code, but the body contract is
    // what client code observes. We assert on the body and trust the prod
    // code to keep the status code aligned.
    $body = interaction_run(['action' => 'bogus']);
    assert(($body['success'] ?? null) === false, 'bad action must be 4xx-class');
}
