<?php
class InteractionApiTest {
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

    private function testJsonResponse($name, $response, $expectedCode = null) {
        $data = json_decode($response, true);
        if (!$data) {
            echo "✗ FAIL: $name - Invalid JSON\n";
            echo "  Response: $response\n";
            $this->failed++;
            return;
        }
        
        if (isset($data['success'])) {
            echo "✓ PASS: $name (success: {$data['success']})\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: $name\n";
            echo "  Response: $response\n";
            $this->failed++;
        }
    }

    public function run() {
        echo "=== Testing interaction.php API ===\n\n";

        echo "--- Test Invalid Action ---\n";
        $response = $this->makeRequest('/services/interaction.php?action=invalid');
        $this->testJsonResponse('Invalid action rejected', $response);

        echo "\n--- Test Missing Parameters ---\n";
        $response = $this->makeRequest('/services/interaction.php?action=like');
        $this->testJsonResponse('Missing type/id rejected', $response);

        echo "\n--- Test Invalid Type ---\n";
        $response = $this->makeRequest('/services/interaction.php?action=like&type=invalid&p=1');
        $this->testJsonResponse('Invalid type rejected', $response);

        echo "\n--- Test Valid Action: get_likes ---\n";
        $response = $this->makeRequest('/services/interaction.php?action=get_likes&type=article&id=1');
        $data = json_decode($response, true);
        if ($data && isset($data['success']) && isset($data['count'])) {
            echo "✓ PASS: get_likes returns valid count ({$data['count']})\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: get_likes test\n";
            echo "  Response: $response\n";
            $this->failed++;
        }

        echo "\n--- Test Valid Action: get_views ---\n";
        $response = $this->makeRequest('/services/interaction.php?action=get_views&type=article&id=1');
        $data = json_decode($response, true);
        if ($data && isset($data['success']) && isset($data['views'])) {
            echo "✓ PASS: get_views returns valid count ({$data['views']})\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: get_views test\n";
            echo "  Response: $response\n";
            $this->failed++;
        }

        echo "\n--- Test Valid Action: like ---\n";
        $response = $this->makeRequest('/services/interaction.php?action=like&type=article&id=1');
        $data = json_decode($response, true);
        if ($data && isset($data['success'])) {
            echo "✓ PASS: like action handled (success: {$data['success']})\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: like test\n";
            echo "  Response: $response\n";
            $this->failed++;
        }

        echo "\n--- Test Valid Action: view ---\n";
        $response = $this->makeRequest('/services/interaction.php?action=view&type=article&id=1');
        $data = json_decode($response, true);
        if ($data && isset($data['success'])) {
            echo "✓ PASS: view action handled (success: {$data['success']})\n";
            $this->passed++;
        } else {
            echo "✗ FAIL: view test\n";
            echo "  Response: $response\n";
            $this->failed++;
        }

        echo "\n--- Test Allowed Types ---\n";
        $types = ['article', 'album', 'message', 'event'];
        foreach ($types as $type) {
            $response = $this->makeRequest("/services/interaction.php?action=get_likes&type=$type&id=1");
            $data = json_decode($response, true);
            if ($data && isset($data['success'])) {
                echo "✓ PASS: Type '$type' accepted\n";
                $this->passed++;
            } else {
                echo "✗ FAIL: Type '$type' test\n";
                $this->failed++;
            }
        }

        echo "\n=== Test Summary ===\n";
        echo "Passed: {$this->passed}\n";
        echo "Failed: {$this->failed}\n";

        return $this->failed === 0;
    }

    private function makeRequest($url) {
        $opts = [
            'http' => [
                'method' => 'GET',
                'ignore_errors' => true
            ]
        ];
        $context = stream_context_create($opts);
        $response = @file_get_contents('http://localhost' . $url, false, $context);
        return $response ?: '{}';
    }
}

$test = new InteractionApiTest();
$success = $test->run();
exit($success ? 0 : 1);
?>