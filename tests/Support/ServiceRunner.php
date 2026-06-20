<?php
declare(strict_types=1);

namespace LG\Tests\Support;

/**
 * Helper to execute a service script in an isolated sub-process and
 * capture its JSON output (plus the rendered Content-Type / X-* headers)
 * without spinning up a web server. Used to validate the
 * request-handling branches of the production endpoints without a
 * database.
 *
 * Each invocation runs the script in a fresh PHP process via proc_open
 * so the test runner's own globals (especially $_SESSION and the
 * PHPUnit global-state backup) are not touched, and the script's
 * exit/die calls are caught by a shutdown function so the captured
 * state is always written.
 */
final class ServiceRunner
{
    /**
     * @param array<string, mixed> $get
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     * @return array{output: string, json: mixed|null, status: int, headers: array<int, string>}
     */
    public static function run(
        string $scriptPath,
        array $get = [],
        array $post = [],
        array $server = []
    ): array {
        $scriptPath = realpath($scriptPath) ?: $scriptPath;

        $tmpDir = sys_get_temp_dir();
        $runId = bin2hex(random_bytes(6));
        $statusFile = $tmpDir . '/lg-runner-' . $runId . '.json';
        $tmpScript = $tmpDir . '/lg-runner-' . $runId . '.php';

        $exportArray = static function (array $a): string {
            $out = [];
            foreach ($a as $k => $v) {
                $out[] = var_export((string) $k, true) . ' => ' . var_export($v, true);
            }
            return '[' . implode(', ', $out) . ']';
        };

        $code = <<<'PHP'
<?php
// Stable defaults so legacy service code doesn't blow up.
$_SERVER = array_merge([
    'HTTP_HOST'    => 'localhost',
    'REMOTE_ADDR'  => '127.0.0.1',
    'REQUEST_METHOD' => 'GET',
    'HTTP_ORIGIN'  => '',
    'HTTP_USER_AGENT' => 'lg-test-runner',
    'HTTP_REFERER' => 'http://localhost/',
], __SERVER__);
$_GET  = __GET__;
$_POST = __POST__;
$_COOKIE = [];
$_SESSION = [];
$connect = null;
$conn = null;

$__statusFile = '__STATUSFILE__';
$__body = '';
$__headers = [];

// Suppress noisy warnings from legacy code paths.
set_error_handler(static function (): bool { return true; });
error_reporting(0);

// Capture every header() call via the built-in callback mechanism.
header_register_callback(static function (string $hdr): void {
    global $__headers;
    $__headers[] = $hdr;
});

// Always write the captured state on shutdown, even if the script
// calls exit()/die(). This is the only reliable way to capture
// "service endpoint" output that uses early exit.
register_shutdown_function(static function () use (&$__body, &$__headers, $__statusFile): void {
    $body = '';
    while (ob_get_level() > 0) {
        $chunk = (string) ob_get_clean();
        if ($body === '') {
            $body = $chunk;
        } else {
            $body = $chunk . $body;
        }
    }
    if ($body === '') {
        $body = $__body;
    }
    $status = http_response_code();
    if (!is_int($status)) {
        $status = 200;
    }
    if (function_exists('xdebug_get_headers')) {
        $__headers = array_merge($__headers, @xdebug_get_headers());
    }
    @file_put_contents(
        $__statusFile,
        json_encode([
            'status'  => $status,
            'headers' => array_values(array_unique($__headers)),
            'body64'  => base64_encode($body),
        ], JSON_UNESCAPED_UNICODE)
    );
});

// Run the service in its own directory so that relative require_once /
// include statements (e.g. ../admin/connect.php) resolve correctly.
chdir(dirname('__SCRIPT__'));

ob_start();
include '__SCRIPT__';
$__body = (string) ob_get_clean();
PHP;

        $code = strtr($code, [
            '__GET__'        => $exportArray($get),
            '__POST__'       => $exportArray($post),
            '__SERVER__'     => $exportArray($server),
            '__SCRIPT__'     => addslashes($scriptPath),
            '__STATUSFILE__' => addslashes($statusFile),
        ]);

        file_put_contents($tmpScript, $code);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $cmd = escapeshellcmd(PHP_BINARY)
            . ' -d display_errors=0 -d log_errors=0'
            . ' -d mysqli.connect_timeout=1'
            . ' ' . escapeshellarg($tmpScript);
        $proc = proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            @unlink($tmpScript);
            throw new \RuntimeException("Failed to spawn subprocess for $scriptPath");
        }
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($proc);

        @unlink($tmpScript);

        if (!is_file($statusFile)) {
            @unlink($statusFile);
            throw new \RuntimeException(
                "Service script $scriptPath produced no status file (exit=$exit).\nSTDOUT: $stdout\nSTDERR: $stderr"
            );
        }
        $raw = (string) file_get_contents($statusFile);
        @unlink($statusFile);

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new \RuntimeException("Bad runner output: $raw");
        }

        $body = '';
        if (isset($data['body64']) && is_string($data['body64'])) {
            $body = (string) base64_decode($data['body64'], true);
            if ($body === false) {
                $body = (string) ($data['body'] ?? '');
            }
        } else {
            $body = (string) ($data['body'] ?? '');
        }
        $json = null;
        $decoded = json_decode($body, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $json = $decoded;
        }

        return [
            'output'  => $body,
            'json'    => $json,
            'status'  => (int) ($data['status'] ?? 200),
            'headers' => (array) ($data['headers'] ?? []),
        ];
    }
}
