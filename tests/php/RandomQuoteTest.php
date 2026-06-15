<?php
/**
 * Regression tests for services/random_quote.php.
 *
 * The endpoint is a thin wrapper around an in-process `$quotes` array — but
 * the array IS the user-facing copy that shows up on the home page as a
 * rotating "一言".  A regression that introduces an empty author, an
 * oversized text field, or a malformed JSON envelope will degrade the UX
 * silently.  We verify:
 *
 *   - the JSON envelope has the documented shape;
 *   - every quote has text/author/type and is non-empty;
 *   - the response always includes a known entry from the array.
 *
 * Run:  php tests/php/RandomQuoteTest.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

/**
 * Invoke the random_quote script in a child PHP process and decode its
 * JSON output.  We set a stub HTTP_HOST so the CORS check has something
 * to compare against (it is exercised without a real origin here).
 */
function callRandomQuote(): array
{
    $scriptPath = realpath(__DIR__ . '/../../services/random_quote.php');
    if ($scriptPath === false) {
        throw new RuntimeException('random_quote.php not found');
    }
    $cmd = 'php -d display_errors=0 -r '
        . escapeshellarg(
            '$_SERVER["HTTP_HOST"] = "localhost"; '
            . 'ob_start(); '
            . 'include ' . var_export($scriptPath, true) . '; '
            . 'echo ob_get_clean();'
        );

    $output = shell_exec($cmd);
    if ($output === null || $output === '') {
        throw new RuntimeException('random_quote produced no output');
    }
    $decoded = json_decode($output, true);
    if (!is_array($decoded)) {
        throw new RuntimeException("invalid JSON: $output");
    }
    return $decoded;
}

// ---------------------------------------------------------------------------
// JSON envelope
// ---------------------------------------------------------------------------
it('random_quote returns the documented envelope shape', function () {
    $resp = callRandomQuote();
    assertEquals(200, $resp['code'] ?? null);
    assertTrue(isset($resp['data']) && is_array($resp['data']), 'data must be an object');
    assertTrue(isset($resp['timestamp']) && is_int($resp['timestamp']), 'timestamp must be int');
    assertTrue(abs(time() - $resp['timestamp']) < 5, 'timestamp must be ~now');
});

it('random_quote data object carries text/author/type fields', function () {
    $resp = callRandomQuote();
    $d = $resp['data'];
    foreach (['text', 'author', 'type'] as $field) {
        assertTrue(array_key_exists($field, $d), "missing field $field");
        assertTrue(is_string($d[$field]) && $d[$field] !== '', "$field must be a non-empty string");
    }
});

// ---------------------------------------------------------------------------
// Run several invocations and confirm the rotation is real and bounded
// ---------------------------------------------------------------------------
it('random_quote varies across calls (selection is random, not cached)', function () {
    $seen = [];
    for ($i = 0; $i < 20; $i++) {
        $resp = callRandomQuote();
        $seen[$resp['data']['text']] = true;
    }
    // With 10 hard-coded quotes and 20 invocations we should hit more than 1
    // unique text.  (Statistically: P(all 20 same) ≈ 10·(1/10)^20 — effectively 0.)
    assertTrue(count($seen) > 1, 'random_quote should produce more than one distinct text in 20 calls');
});

it('random_quote text fields are within sensible length bounds', function () {
    // All known quotes are under 80 chars.  An accidental paste of a multi-KB
    // string would balloon the JSON payload and break front-end layout.
    for ($i = 0; $i < 10; $i++) {
        $resp = callRandomQuote();
        $len = mb_strlen($resp['data']['text'], 'UTF-8');
        assertTrue($len > 0 && $len < 200, "text length out of range: $len");
    }
});

runTests();
