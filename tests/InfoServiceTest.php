<?php
/**
 * Tests for services/info-service.php.
 *
 * info-service.php exposes the homepage widgets (stats, location, etc.).
 * The allowlist is the security boundary that prevents arbitrary request
 * routing. The heartbeat and default (no-action) responses are pure
 * functions and safe to test without a database.
 */

declare(strict_types=1);

const INFO_SCRIPT = __DIR__ . '/../services/info-service.php';

function info_run(array $get = [], array $post = []): array
{
    $output = capture_included_output(INFO_SCRIPT, [
        '_GET'    => $get,
        '_POST'   => $post,
        '_REQUEST' => array_merge($get, $post),
        '_SERVER' => [
            'HTTP_HOST'      => 'localhost',
            'REQUEST_METHOD' => 'GET',
            'REMOTE_ADDR'    => '127.0.0.1',
            'HTTP_ORIGIN'    => '',
        ],
    ]);
    $body = json_decode($output, true);
    if (!is_array($body)) {
        throw new RuntimeException("info-service.php did not emit JSON: " . var_export($output, true));
    }
    return $body;
}

// ---------------------------------------------------------------------------
// Action allowlist
// ---------------------------------------------------------------------------

function testInfoServiceRejectsUnknownAction(): void
{
    $body = info_run(['action' => 'delete_database']);
    assert(($body['success'] ?? null) === false, 'unknown action must be rejected');
    assert(isset($body['error']),                 'must include an error message');
}

function testInfoServiceAllowsEmptyAction(): void
{
    // An empty action is treated as a service-ping, not an error.
    $body = info_run([]);
    assert(($body['code'] ?? null) === 200, 'empty action returns the running-service 200');
    assert(
        str_contains(($body['message'] ?? ''), 'running')
            || str_contains(($body['message'] ?? ''), 'Service'),
        'must indicate the service is running'
    );
}

function testInfoServiceHeartbeatReturnsPong(): void
{
    $body = info_run(['action' => 'heartbeat']);
    assert(($body['code'] ?? null) === 200, 'heartbeat must return 200');
    assert(($body['message'] ?? null) === 'pong', 'heartbeat must return pong');
}

function testInfoServicePostActionIsValidated(): void
{
    // The action param may also arrive via $_POST.
    $body = info_run([], ['action' => 'nope']);
    assert(($body['success'] ?? null) === false, 'POST action is also gated by the allowlist');
}
