<?php
class SecurityTest {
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

    public function run() {
        echo "=== Testing Security Functions ===\n\n";

        echo "--- Test XSS Protection ---\n";
        $testCases = [
            ['<script>alert(1)</script>', '&lt;script&gt;alert(1)&lt;/script&gt;'],
            ['<img src=x onerror=alert(1)>', '&lt;img src=x onerror=alert(1)&gt;'],
            ['<svg/onload=alert(1)>', '&lt;svg/onload=alert(1)&gt;'],
            ['javascript:alert(1)', 'javascript:alert(1)'],
        ];
        foreach ($testCases as $tc) {
            $result = htmlspecialchars($tc[0], ENT_QUOTES, 'UTF-8');
            $this->test("XSS: " . substr($tc[0], 0, 30), $tc[1], $result);
        }

        echo "\n--- Test Input Sanitization ---\n";
        $testCases = [
            ["O'Neil", "ONeil"],
            ['"test"', 'test'],
            ['`inject`', 'inject'],
            ['select * from;', 'select * from'],
        ];
        foreach ($testCases as $tc) {
            $result = $this->replaceSpecialChar($tc[0]);
            $this->test("Sanitize: " . $tc[0], $tc[1], $result);
        }

        echo "\n--- Test Login Credential Validation ---\n";
        $this->test('Valid username', true, $this->validateUsername('admin'));
        $this->test('Valid username with numbers', true, $this->validateUsername('admin123'));
        $this->test('Invalid username with special chars', false, $this->validateUsername('admin@'));
        $this->test('Invalid username with spaces', false, $this->validateUsername('admin user'));
        $this->test('Valid QQ', true, $this->validateQQ('123456789'));
        $this->test('Invalid QQ - too short', false, $this->validateQQ('1234'));
        $this->test('Invalid QQ - letters', false, $this->validateQQ('abc123'));

        echo "\n--- Test Rate Limiting Logic ---\n";
        $rateLimiter = new RateLimiter();
        $this->test('First attempt allowed', true, $rateLimiter->allowRequest('127.0.0.1'));
        $rateLimiter->recordFailure('127.0.0.1');
        $this->test('Second attempt allowed', true, $rateLimiter->allowRequest('127.0.0.1'));
        $rateLimiter->recordFailure('127.0.0.1');
        $rateLimiter->recordFailure('127.0.0.1');
        $rateLimiter->recordFailure('127.0.0.1');
        $rateLimiter->recordFailure('127.0.0.1');
        $this->test('6th attempt blocked', false, $rateLimiter->allowRequest('127.0.0.1'));

        echo "\n--- Test CSRF Token Generation ---\n";
        $token = $this->generateToken();
        $this->test('Token not empty', true, !empty($token));
        $this->test('Token is 64 chars', 64, strlen($token));
        $this->test('Token is hex', true, ctype_xdigit($token));

        echo "\n=== Test Summary ===\n";
        echo "Passed: {$this->passed}\n";
        echo "Failed: {$this->failed}\n";

        return $this->failed === 0;
    }

    private function replaceSpecialChar($str) {
        $filter = "/[\\'\"\\\`;]/"; 
        return preg_replace($filter, '', $str);
    }

    private function validateUsername($username) {
        return preg_match('/^[a-zA-Z0-9]+$/', $username) === 1;
    }

    private function validateQQ($qq) {
        return preg_match("/^[1-9][0-9]{4,}$/", $qq) === 1;
    }

    private function generateToken() {
        return bin2hex(random_bytes(32));
    }
}

class RateLimiter {
    private $attempts = [];
    private $maxAttempts = 5;

    public function allowRequest($ip) {
        return !isset($this->attempts[$ip]) || $this->attempts[$ip] < $this->maxAttempts;
    }

    public function recordFailure($ip) {
        $this->attempts[$ip] = ($this->attempts[$ip] ?? 0) + 1;
    }
}

$test = new SecurityTest();
$success = $test->run();
exit($success ? 0 : 1);
?>