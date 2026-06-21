<?php
/**
 * Tests for services/photo-list.php.
 *
 * photo-list.php renders the album page. Its first line of defence is the
 * input validation: a missing `code` and a non-existent album must be
 * handled as client errors, not 500s. The DB-driven photo parsing is left
 * to integration tests because it requires a mysqli stub.
 */

declare(strict_types=1);

const PHOTO_LIST_SCRIPT = __DIR__ . '/../services/photo-list.php';

function photo_list_run(array $get, string $origin = ''): array
{
    $output = capture_included_output(PHOTO_LIST_SCRIPT, [
        '_GET'    => $get,
        '_POST'   => [],
        '_REQUEST' => $get,
        '_SERVER' => [
            'HTTP_HOST'      => 'localhost',
            'REQUEST_METHOD' => 'GET',
            'REMOTE_ADDR'    => '127.0.0.1',
            'HTTP_ORIGIN'    => $origin,
        ],
    ]);
    $body = json_decode($output, true);
    if (!is_array($body)) {
        throw new RuntimeException("photo-list.php did not emit JSON: " . var_export($output, true));
    }
    return $body;
}

function testPhotoListRejectsMissingCode(): void
{
    $body = photo_list_run([]);
    assert(($body['code'] ?? null) === 400, 'missing code must yield HTTP-class 400');
    assert(
        str_contains(($body['msg'] ?? ''), '缺少相册code参数') || str_contains(($body['msg'] ?? ''), 'code'),
        'message must mention the missing code parameter'
    );
}

function testPhotoListRejectsUnknownCodeWithNoDb(): void
{
    // With no database available (no Config_DB.php), every album lookup
    // is a miss. The handler must degrade to 404, never 500.
    $body = photo_list_run(['code' => 'this-album-does-not-exist']);
    assert(($body['code'] ?? null) === 404, 'unknown code with no DB must yield 404');
    assert(
        str_contains(($body['msg'] ?? ''), '不存在') || str_contains(($body['msg'] ?? ''), 'not'),
        '404 must be human-readable'
    );
}

function testPhotoListHandlesEmptyCodeGracefully(): void
{
    // An empty string is still "missing" - it must not slip through to a
    // SQL query that returns a random row.
    $body = photo_list_run(['code' => '']);
    assert(($body['code'] ?? null) === 400, 'empty code must be treated as missing');
}
