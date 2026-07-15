<?php
/**
 * HttpTestServer - boot the PHP built-in web server on demand and
 * dispatch test requests via curl.
 *
 * Why this exists:
 *   The LikeGirl services call header() / http_response_code() at module
 *   load time. Those calls are essentially no-ops in CLI mode and
 *   headers_list() returns an empty array, which makes the
 *   ServiceEndpointRunner approach blind to anything but the body.
 *
 *   Booting a real PHP built-in server lets us hit the same scripts
 *   over HTTP, so response headers, status codes and body are all
 *   observable via curl_multi-style code or simple file_get_contents
 *   with a stream context that captures the response headers.
 *
 * The server is started lazily on the first request and torn down at
 * the end of the test process. We pick a free high port to avoid
 * colliding with anything else on the host.
 */
final class HttpTestServer
{
    private static ?int $port = null;
    private static ?string $logFile = null;
    private static ?int $pid = null;

    public static function baseUrl(): string
    {
        if (self::$port === null) {
            self::start();
        }
        return 'http://127.0.0.1:' . self::$port;
    }

    public static function workspace(): string
    {
        return realpath(__DIR__ . '/..') ?: __DIR__ . '/..';
    }

    /**
     * Issue a request to the running built-in server and return the
     * response array: [status, headers (array), body (string)].
     *
     * Pass $post as an array to send a form-encoded POST, or pass
     * 'POST' (or any other method) in $method to send an empty-body
     * request with that verb. The two are independent: you can also
     * pass a $method with a non-empty $post to override curl's
     * implicit "POST" when the form fields are populated.
     *
     * @param string $path  e.g. "/services/avatar-generate.php?name=Alice&size=64"
     * @param array<string,string> $post
     * @param array<string,string> $extraHeaders
     * @return array{status:int, headers:array<string,string>, body:string}
     */
    public static function request(string $path, array $post = [], array $extraHeaders = [], string $method = ''): array
    {
        $url = self::baseUrl() . $path;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);

        $headers = [];
        if ($post) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        if ($method !== '') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }
        foreach ($extraHeaders as $name => $value) {
            $headers[] = $name . ': ' . $value;
        }
        if ($headers) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('curl error: ' . $err . ' for ' . $url);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $rawHeaders = substr($raw, 0, $headerSize);
        $body = substr($raw, $headerSize);

        $parsed = [];
        foreach (preg_split("/\r?\n/", $rawHeaders) as $line) {
            if (strpos($line, ':') !== false) {
                [$k, $v] = explode(':', $line, 2);
                $parsed[strtolower(trim($k))] = trim($v);
            }
        }

        return [
            'status' => $status,
            'headers' => $parsed,
            'body' => $body,
        ];
    }

    public static function start(): void
    {
        if (self::$port !== null) {
            return;
        }
        $port = self::findFreePort();
        $logFile = tempnam(sys_get_temp_dir(), 'lgtest_');
        // Empty log file - php -S appends request log lines.
        file_put_contents($logFile, '');

        $cmd = sprintf(
            'php -S 127.0.0.1:%d -t %s > %s 2>&1 & echo $!',
            $port,
            escapeshellarg(self::workspace()),
            escapeshellarg($logFile)
        );

        $pid = (int) trim((string) shell_exec($cmd));
        if ($pid <= 0) {
            throw new RuntimeException('Failed to start PHP built-in server');
        }
        self::$port = $port;
        self::$logFile = $logFile;
        self::$pid = $pid;

        // Wait for the server to come up (max 5s).
        $deadline = microtime(true) + 5.0;
        while (microtime(true) < $deadline) {
            $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
            if ($sock) {
                fclose($sock);
                register_shutdown_function([self::class, 'stop']);
                return;
            }
            usleep(50_000);
        }
        self::stop();
        throw new RuntimeException("PHP built-in server did not come up on port $port");
    }

    public static function stop(): void
    {
        if (self::$pid) {
            @posix_kill(self::$pid, SIGTERM);
            self::$pid = null;
        }
        if (self::$logFile && is_file(self::$logFile)) {
            @unlink(self::$logFile);
            self::$logFile = null;
        }
    }

    private static function findFreePort(): int
    {
        $sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if (!$sock) {
            throw new RuntimeException("Could not allocate a free port: $errstr");
        }
        $name = stream_socket_get_name($sock, false);
        fclose($sock);
        $port = (int) substr((string) $name, strrpos((string) $name, ':') + 1);
        if ($port <= 0) {
            $port = 8765;
        }
        return $port;
    }
}
