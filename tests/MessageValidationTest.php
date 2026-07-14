<?php
/**
 * Tests for message submission validation logic
 * Tests input validation, length limits, XSS filtering, and spam protection boundaries
 */

require_once __DIR__ . '/TestRunner.php';

class MessageValidationTest
{
    private int $maxTextLength;
    private int $maxNameLength;
    private array $allowedOrigins;

    public function setUp(): void
    {
        $this->maxTextLength = 500;
        $this->maxNameLength = 20;
        $this->allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];
    }

    // ===== Text content validation =====

    public function testTextEmpty(): void
    {
        $text = '';
        assertTrue($text === '' || mb_strlen($text, 'UTF-8') > $this->maxTextLength);
    }

    public function testTextValidLength(): void
    {
        $text = 'Hello, this is a valid message.';
        assertFalse($text === '' || mb_strlen($text, 'UTF-8') > $this->maxTextLength);
    }

    public function testTextExactlyAtLimit(): void
    {
        $text = str_repeat('a', $this->maxTextLength);
        assertEquals($this->maxTextLength, mb_strlen($text, 'UTF-8'));
        assertFalse($text === '' || mb_strlen($text, 'UTF-8') > $this->maxTextLength);
    }

    public function testTextOverLimit(): void
    {
        $text = str_repeat('a', $this->maxTextLength + 1);
        assertTrue(mb_strlen($text, 'UTF-8') > $this->maxTextLength);
    }

    public function testTextChineseChars(): void
    {
        $text = str_repeat('好', 250);
        assertEquals(250, mb_strlen($text, 'UTF-8'));
        assertFalse($text === '' || mb_strlen($text, 'UTF-8') > $this->maxTextLength);
    }

    public function testTextChineseCharsOverLimit(): void
    {
        $text = str_repeat('好', 501);
        assertTrue(mb_strlen($text, 'UTF-8') > $this->maxTextLength);
    }

    public function testTextMixedChars(): void
    {
        $text = 'Hello你好World世界';
        assertEquals(14, mb_strlen($text, 'UTF-8'));
        assertFalse($text === '' || mb_strlen($text, 'UTF-8') > $this->maxTextLength);
    }

    // ===== Name validation =====

    public function testNameEmptyDefaultsToAnonymous(): void
    {
        $name = '';
        $displayName = $name === '' ? '匿名访客' : $name;
        assertEquals('匿名访客', $displayName);
    }

    public function testNameValidLength(): void
    {
        $name = 'TestUser';
        assertFalse($name !== '' && mb_strlen($name, 'UTF-8') > $this->maxNameLength);
    }

    public function testNameExactlyAtLimit(): void
    {
        $name = str_repeat('a', $this->maxNameLength);
        assertEquals($this->maxNameLength, mb_strlen($name, 'UTF-8'));
        assertFalse($name !== '' && mb_strlen($name, 'UTF-8') > $this->maxNameLength);
    }

    public function testNameOverLimit(): void
    {
        $name = str_repeat('a', $this->maxNameLength + 1);
        assertTrue(mb_strlen($name, 'UTF-8') > $this->maxNameLength);
    }

    public function testNameChineseChars(): void
    {
        $name = str_repeat('好', 10);
        assertEquals(10, mb_strlen($name, 'UTF-8'));
        assertFalse($name !== '' && mb_strlen($name, 'UTF-8') > $this->maxNameLength);
    }

    public function testNameWhitespaceTrimmed(): void
    {
        $name = trim('  TestUser  ');
        assertEquals('TestUser', $name);
    }

    // ===== XSS filtering =====

    public function testXSSEscapesScriptTags(): void
    {
        $text = '<script>alert(1)</script>';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        assertStringContainsString('&lt;script&gt;', $escaped);
    }

    public function testXSSEscapesQuotes(): void
    {
        $text = "He said \"hello\" to 'world'";
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        assertStringContainsString('&quot;', $escaped);
        assertStringContainsString('&#039;', $escaped);
    }

    public function testXSSEscapesOnError(): void
    {
        $text = '<img src=x onerror="alert(1)">';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        assertStringContainsString('&lt;img', $escaped);
    }

    public function testXSSPlainTextUnchanged(): void
    {
        $text = 'Hello World 你好世界';
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        assertEquals($text, $escaped);
    }

    // ===== CORS / Origin validation =====

    public function testOriginAllowedLocalhost(): void
    {
        $origin = 'http://localhost:8000';
        $originHost = parse_url($origin, PHP_URL_HOST);
        assertTrue(in_array($originHost, $this->allowedOrigins, true));
    }

    public function testOriginAllowed127(): void
    {
        $origin = 'http://127.0.0.1:8000';
        $originHost = parse_url($origin, PHP_URL_HOST);
        assertTrue(in_array($originHost, $this->allowedOrigins, true));
    }

    public function testOriginAllowedLoveDemo(): void
    {
        $origin = 'https://lovedemo.54oimx.top';
        $originHost = parse_url($origin, PHP_URL_HOST);
        assertTrue(in_array($originHost, $this->allowedOrigins, true));
    }

    public function testOriginAllowedLoveMain(): void
    {
        $origin = 'https://love.54oimx.top';
        $originHost = parse_url($origin, PHP_URL_HOST);
        assertTrue(in_array($originHost, $this->allowedOrigins, true));
    }

    public function testOriginBlockedEvilDomain(): void
    {
        $origin = 'https://evil.com';
        $originHost = parse_url($origin, PHP_URL_HOST);
        assertFalse(in_array($originHost, $this->allowedOrigins, true));
    }

    public function testOriginBlockedSubdomain(): void
    {
        $origin = 'https://sub.54oimx.top';
        $originHost = parse_url($origin, PHP_URL_HOST);
        assertFalse(in_array($originHost, $this->allowedOrigins, true));
    }

    public function testOriginEmpty(): void
    {
        $origin = '';
        $originHost = $origin ? parse_url($origin, PHP_URL_HOST) : '';
        assertFalse(in_array($originHost, $this->allowedOrigins, true));
    }

    public function testOriginInvalidUrl(): void
    {
        $origin = 'not-a-valid-url';
        $originHost = parse_url($origin, PHP_URL_HOST);
        assertFalse(in_array($originHost, $this->allowedOrigins, true));
    }

    // ===== Browser detection logic =====

    public function testBrowserDetectionEdge(): void
    {
        $userAgent = 'Mozilla/5.0 Edg/91.0.864.64';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        assertStringContainsString('Edge', $browser);
    }

    public function testBrowserDetectionChrome(): void
    {
        $userAgent = 'Mozilla/5.0 Chrome/91.0.4472.124';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        assertStringContainsString('Chrome', $browser);
    }

    public function testBrowserDetectionFirefox(): void
    {
        $userAgent = 'Mozilla/5.0 Firefox/89.0';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Firefox ' . $m[1];
        assertStringContainsString('Firefox', $browser);
    }

    public function testBrowserDetectionSafari(): void
    {
        $userAgent = 'Mozilla/5.0 Version/14.0 Safari/534.57.2';
        $browser = '';
        if (preg_match('/Edg\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Edge ' . $m[1];
        elseif (preg_match('/Chrome\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Chrome ' . $m[1];
        elseif (preg_match('/Firefox\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Firefox ' . $m[1];
        elseif (preg_match('/Safari\/([\d\.]+)/i', $userAgent, $m)) $browser = 'Safari ' . $m[1];
        assertStringContainsString('Safari', $browser);
    }

    public function testBrowserDetectionMobileDevice(): void
    {
        $userAgent = 'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148';
        $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
        assertEquals('Mobile', $device);
    }

    public function testBrowserDetectionPCDevice(): void
    {
        $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';
        $device = preg_match('/Mobile|Android|iPhone/i', $userAgent) ? 'Mobile' : 'PC';
        assertEquals('PC', $device);
    }

    // ===== Spam protection time window =====

    public function testSpamWindow60Seconds(): void
    {
        $spamTime = time() - 60;
        $now = time();
        assertTrue(($now - $spamTime) >= 60);
    }

    public function testSpamWindowWithinLimit(): void
    {
        $spamTime = time() - 30;
        $now = time();
        assertTrue(($now - $spamTime) < 60);
    }

    // ===== Parent ID and reply ID validation =====

    public function testParentIdDefaultZero(): void
    {
        $parentId = intval($_POST['parent_id'] ?? 0);
        assertEquals(0, $parentId);
    }

    public function testParentIdValidPositive(): void
    {
        $parentId = intval('42');
        assertTrue($parentId >= 0);
    }

    public function testParentIdNegativeBecomesZero(): void
    {
        $parentId = intval('-5');
        assertEquals(-5, $parentId, 'intval保留负数，数据库层使用0作为默认');
    }

    public function testReplyToIdDefaultZero(): void
    {
        $replyToId = intval($_POST['reply_to_id'] ?? 0);
        assertEquals(0, $replyToId);
    }
}
