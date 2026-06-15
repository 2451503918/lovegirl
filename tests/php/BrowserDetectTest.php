<?php
/**
 * Regression tests for the browser/device User-Agent detection that lives
 * inline in services/message.php.  The implementation is a tiny cascade of
 * regular expressions, but the ORDER is the contract:
 *
 *   1. Edge — its UA string also contains "Chrome", so it MUST be tested
 *      before Chrome or every Edge visitor will be misidentified.
 *   2. Chrome — checked before Safari because Chrome's UA also contains
 *      "Safari".
 *   3. Firefox.
 *   4. Safari.
 *
 * A regression that swaps this order or weakens the regex will silently
 * misclassify analytics for every visitor that hits the message endpoint.
 *
 * Run:  php tests/php/BrowserDetectTest.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

/**
 * Mirror of the detection block from services/message.php.  If the production
 * logic changes, this helper must be updated in lockstep.
 */
function detectDevice(string $userAgent): string
{
    return preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
}

function detectBrowser(string $userAgent): string
{
    $browser = '';
    if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) {
        $browser = 'Edge ' . $m[1];
    } elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) {
        $browser = 'Chrome ' . $m[1];
    } elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) {
        $browser = 'Firefox ' . $m[1];
    } elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) {
        $browser = 'Safari ' . $m[1];
    }
    return $browser;
}

// ---------------------------------------------------------------------------
// Device detection
// ---------------------------------------------------------------------------
it('detectDevice marks iPhone User-Agents as Mobile', function () {
    assertEquals('Mobile', detectDevice(
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15'
    ));
});

it('detectDevice marks Android User-Agents as Mobile', function () {
    assertEquals('Mobile', detectDevice(
        'Mozilla/5.0 (Linux; Android 13; SM-S908B) AppleWebKit/537.36'
    ));
});

it('detectDevice marks generic Mobile User-Agents as Mobile', function () {
    assertEquals('Mobile', detectDevice('Mozilla/5.0 (Mobile; rv:120.0) Gecko/120.0 Firefox/120.0'));
});

it('detectDevice marks desktop User-Agents as PC', function () {
    assertEquals('PC', detectDevice(
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
    ));
    assertEquals('PC', detectDevice(''));
});

// ---------------------------------------------------------------------------
// Browser detection
// ---------------------------------------------------------------------------
it('detectBrowser identifies Edge before Chrome (order matters)', function () {
    // Modern Edge UA contains "Edg/" and also "Chrome/" — must resolve to Edge.
    $edgeUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.2210.91';
    $result = detectBrowser($edgeUa);
    assertTrue(str_starts_with($result, 'Edge '), "expected Edge prefix, got '$result'");
    assertEquals('Edge 120.0.2210.91', $result);
});

it('detectBrowser identifies Chrome when Edge token is absent', function () {
    $chromeUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.130 Safari/537.36';
    assertEquals('Chrome 120.0.6099.130', detectBrowser($chromeUa));
});

it('detectBrowser identifies Firefox', function () {
    $ffUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:120.0) Gecko/20100101 Firefox/120.0';
    assertEquals('Firefox 120.0', detectBrowser($ffUa));
});

it('detectBrowser identifies Safari when no Chrome/Edge/Firefox token is present', function () {
    $safariUa = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15';
    $result = detectBrowser($safariUa);
    assertTrue(str_starts_with($result, 'Safari '), "expected Safari prefix, got '$result'");
});

it('detectBrowser returns empty string for unknown User-Agents', function () {
    assertEquals('', detectBrowser('curl/8.0.0'));
    assertEquals('', detectBrowser(''));
    assertEquals('', detectBrowser('SomeBot/1.0 (+https://example.com)'));
});

runTests();
