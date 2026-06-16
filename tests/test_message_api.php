<?php
class MessageApiTest {
    private $passed = 0;
    private $failed = 0;

    private function test($name, $expected, $actual) {
        if ($expected === $actual) {
            echo "✓ PASS: $name\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: $name\n";
            echo "  Expected: " . var_export($expected, true) . "\n";
            echo "  Actual: " . var_export($actual, true) . "\n";
            $this->failed++;
        }
    }

    private function testJsonResponse($name, $response, $expectedCode) {
        $data = json_decode($response, true);
        if ($data && isset($data['code']) && $data['code'] === $expectedCode) {
            echo "✓ PASS: $name (code: {$data['code']})\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: $name\n";
            echo "  Expected code: $expectedCode\n";
            echo "  Response: $response\n";
            $this->failed++;
        }
    }

    public function run() {
        echo "=== Testing message.php API ===\n\n";

        echo "--- Test HTTP Method Validation ---\n";
        $response = $this->makeRequest('GET', '', []);
        $this->testJsonResponse('GET method rejected', $response, 405);

        echo "\n--- Test Empty Content ---\n";
        $response = $this->makeRequest('POST', '/services/message.php', [
            'name' => 'Test',
            'text' => ''
        ]);
        $this->testJsonResponse('Empty text rejected', $response, 400);

        echo "\n--- Test Content Length Limit ---\n";
        $longText = str_repeat('a', 501);
        $response = $this->makeRequest('POST', '/services/message.php', [
            'name' => 'Test',
            'text' => $longText
        ]);
        $this->testJsonResponse('Text over 500 chars rejected', $response, 400);

        echo "\n--- Test Name Length Limit ---\n";
        $longName = str_repeat('a', 21);
        $response = $this->makeRequest('POST', '/services/message.php', [
            'name' => $longName,
            'text' => 'Hello'
        ]);
        $this->testJsonResponse('Name over 20 chars rejected', $response, 400);

        echo "\n--- Test Anonymous User ---\n";
        $response = $this->makeRequest('POST', '/services/message.php', [
            'name' => '',
            'text' => 'Test message'
        ]);
        $data = json_decode($response, true);
        if ($data && ($data['code'] === 200 || $data['code'] === 429)) {
            echo "✓ PASS: Anonymous user handled (code: {$data['code']})\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: Anonymous user test\n";
            echo "  Response: $response\n";
            $this->failed++;
        }

        echo "\n=== Test Summary ===\n";
        echo "Passed: {$this->passed}\n";
        echo "Failed: {$this->failed}\n";

        return $this->failed === 0;
    }

    private function makeRequest($method, $url, $data = []) {
        $opts = [
            'http' => [
                'method' => $method,
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($data),
                'ignore_errors' => true
            ]
        ];
        $context = stream_context_create($opts);
        $response = @file_get_contents('http://localhost' . $url, false, $context);
        return $response ?: '{}';
    }
}

$test = new MessageApiTest();
$success = $test->run();
exit($success ? 0 : 1);
?>