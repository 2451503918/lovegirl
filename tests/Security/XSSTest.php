<?php
/**
 * Security Tests - XSS Protection
 * Tests for XSS filtering and sanitization functions
 */

namespace Tests\Security;

use PHPUnit\Framework\TestCase;

class XSSTest extends TestCase
{
    /**
     * Test escapeXSS handles basic HTML tags
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesBasicHTMLTags(): void
    {
        $input = '<script>alert("xss")</script>';
        $output = escapeXSS($input);
        
        $this->assertStringNotContainsString('<script>', $output);
        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $output);
    }

    /**
     * Test escapeXSS handles single quotes
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesSingleQuotes(): void
    {
        $input = "Hello'world";
        $output = escapeXSS($input);
        
        $this->assertEquals("Hello&#039;world", $output);
    }

    /**
     * Test escapeXSS handles double quotes
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesDoubleQuotes(): void
    {
        $input = 'Hello"world';
        $output = escapeXSS($input);
        
        $this->assertEquals('Hello&quot;world', $output);
    }

    /**
     * Test escapeXSS handles ampersand
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesAmpersand(): void
    {
        $input = 'Hello&world';
        $output = escapeXSS($input);
        
        $this->assertEquals('Hello&amp;world', $output);
    }

    /**
     * Test escapeXSS handles event handlers
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesEventHandlers(): void
    {
        $input = '<img src=x onerror="alert(1)">';
        $output = escapeXSS($input);
        
        // htmlspecialchars escapes HTML tags, making them safe to display
        // The event handler name remains as text but the tag is escaped, preventing execution
        $this->assertStringNotContainsString('<img', $output);
        $this->assertStringContainsString('&lt;img', $output);
        $this->assertStringContainsString('&quot;', $output);
    }

    /**
     * Test escapeXSS handles javascript URLs
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesJavaScriptURLs(): void
    {
        $input = '<a href="javascript:alert(1)">click</a>';
        $output = escapeXSS($input);
        
        // htmlspecialchars escapes HTML tags, making them safe to display
        // The javascript: protocol remains as text but the tag is escaped, preventing execution
        $this->assertStringNotContainsString('<a', $output);
        $this->assertStringContainsString('&lt;a', $output);
        $this->assertStringContainsString('&quot;', $output);
    }

    /**
     * Test escapeXSS handles unicode characters correctly
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesUnicodeCharacters(): void
    {
        $input = '你好世界<script>alert(1)</script>';
        $output = escapeXSS($input);
        
        $this->assertStringContainsString('你好世界', $output);
        $this->assertStringNotContainsString('<script>', $output);
    }

    /**
     * Test escapeXSS handles empty string
     * @covers ::escapeXSS
     */
    public function testEscapeXSSHandlesEmptyString(): void
    {
        $input = '';
        $output = escapeXSS($input);
        
        $this->assertEquals('', $output);
    }

    /**
     * Test escapeXSS preserves safe content
     * @covers ::escapeXSS
     */
    public function testEscapeXSSPreservesSafeContent(): void
    {
        $input = 'This is safe text with numbers 123 and symbols !@#$%';
        $output = escapeXSS($input);
        
        $this->assertStringContainsString('This is safe text', $output);
        $this->assertStringContainsString('123', $output);
    }

    /**
     * Test replaceSpecialChar removes dangerous characters
     * @covers ::replaceSpecialChar
     */
    public function testReplaceSpecialCharRemovesDangerousCharacters(): void
    {
        $input = "test'; DROP TABLE users; --";
        $output = replaceSpecialChar($input);
        
        $this->assertStringNotContainsString("'", $output);
        $this->assertStringNotContainsString(";", $output);
    }

    /**
     * Test replaceSpecialChar handles backslashes
     * @covers ::replaceSpecialChar
     */
    public function testReplaceSpecialCharHandlesBackslashes(): void
    {
        $input = 'test\\value';
        $output = replaceSpecialChar($input);
        
        $this->assertStringNotContainsString('\\', $output);
    }

    /**
     * Test replaceSpecialChar preserves safe characters
     * @covers ::replaceSpecialChar
     */
    public function testReplaceSpecialCharPreservesSafeCharacters(): void
    {
        $input = 'normal text with spaces and numbers 123';
        $output = replaceSpecialChar($input);
        
        $this->assertEquals($input, $output);
    }
}