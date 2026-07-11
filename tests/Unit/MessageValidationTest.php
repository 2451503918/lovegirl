<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class MessageValidationTest extends TestCase
{
    private function validateMessageSubmission(array $data): array
    {
        $name = trim($data['name'] ?? '');
        $text = trim($data['text'] ?? '');
        $qq = trim($data['qq'] ?? '');
        $parentId = intval($data['parent_id'] ?? 0);
        $replyToId = intval($data['reply_to_id'] ?? 0);
        $weather = trim($data['weather'] ?? '');
        $weatherIcon = trim($data['weather_icon'] ?? '');

        $errors = [];

        if ($text === '' || mb_strlen($text, 'UTF-8') > 500) {
            $errors['text'] = '留言内容不能为空且不超过500字符';
        }

        if ($name !== '' && mb_strlen($name, 'UTF-8') > 20) {
            $errors['name'] = '昵称不能超过20字符';
        }

        if ($name === '') {
            $name = '匿名访客';
        }

        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        if (!empty($qq) && !preg_match('/^[1-9][0-9]{4,}$/', $qq)) {
            $errors['qq'] = 'QQ号格式不正确';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'sanitized' => [
                'name' => $name,
                'text' => $text,
                'qq' => $qq,
                'parent_id' => $parentId,
                'reply_to_id' => $replyToId,
                'weather' => $weather,
                'weather_icon' => $weatherIcon,
            ],
        ];
    }

    public function testValidMessageSubmission(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试用户',
            'text' => '这是一条测试留言',
            'qq' => '123456',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['errors']);
        $this->assertEquals('测试用户', $result['sanitized']['name']);
        $this->assertEquals('这是一条测试留言', $result['sanitized']['text']);
    }

    public function testEmptyTextIsRejected(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('text', $result['errors']);
    }

    public function testWhitespaceOnlyTextIsRejected(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '   ',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('text', $result['errors']);
    }

    public function testTextOver500CharsIsRejected(): void
    {
        $longText = str_repeat('a', 501);
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => $longText,
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('text', $result['errors']);
    }

    public function testTextExactly500CharsIsAccepted(): void
    {
        $exactText = str_repeat('a', 500);
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => $exactText,
        ]);

        $this->assertTrue($result['valid']);
    }

    public function testMultibyteTextLengthLimit(): void
    {
        $chineseText = str_repeat('好', 501);
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => $chineseText,
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('text', $result['errors']);
    }

    public function testMultibyteTextWithinLimit(): void
    {
        $chineseText = str_repeat('好', 500);
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => $chineseText,
        ]);

        $this->assertTrue($result['valid']);
    }

    public function testNameOver20CharsIsRejected(): void
    {
        $longName = str_repeat('a', 21);
        $result = $this->validateMessageSubmission([
            'name' => $longName,
            'text' => '测试留言',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('name', $result['errors']);
    }

    public function testNameExactly20CharsIsAccepted(): void
    {
        $exactName = str_repeat('a', 20);
        $result = $this->validateMessageSubmission([
            'name' => $exactName,
            'text' => '测试留言',
        ]);

        $this->assertTrue($result['valid']);
    }

    public function testEmptyNameDefaultsToAnonymous(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '',
            'text' => '测试留言',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertEquals('匿名访客', $result['sanitized']['name']);
    }

    public function testWhitespaceNameDefaultsToAnonymous(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '   ',
            'text' => '测试留言',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertEquals('匿名访客', $result['sanitized']['name']);
    }

    public function testXSSInTextIsEscaped(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '<script>alert("xss")</script>',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertStringNotContainsString('<script>', $result['sanitized']['text']);
        $this->assertStringContainsString('&lt;script&gt;', $result['sanitized']['text']);
    }

    public function testXSSInNameIsEscaped(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '<b>test</b>',
            'text' => '测试留言',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertStringNotContainsString('<b>', $result['sanitized']['name']);
        $this->assertStringContainsString('&lt;b&gt;', $result['sanitized']['name']);
    }

    public function testInvalidQQFormatIsRejected(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '测试留言',
            'qq' => 'abc',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('qq', $result['errors']);
    }

    public function testShortQQIsRejected(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '测试留言',
            'qq' => '123',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertArrayHasKey('qq', $result['errors']);
    }

    public function testValidQQIsAccepted(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '测试留言',
            'qq' => '123456789',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertEquals('123456789', $result['sanitized']['qq']);
    }

    public function testEmptyQQIsAccepted(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '测试留言',
            'qq' => '',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertEquals('', $result['sanitized']['qq']);
    }

    public function testParentIdDefaultZero(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '测试留言',
        ]);

        $this->assertEquals(0, $result['sanitized']['parent_id']);
    }

    public function testParentIdIsInt(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '测试留言',
            'parent_id' => '42abc',
        ]);

        $this->assertEquals(42, $result['sanitized']['parent_id']);
    }

    public function testMultipleValidationErrors(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => str_repeat('a', 25),
            'text' => '',
            'qq' => 'invalid',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertCount(3, $result['errors']);
        $this->assertArrayHasKey('name', $result['errors']);
        $this->assertArrayHasKey('text', $result['errors']);
        $this->assertArrayHasKey('qq', $result['errors']);
    }

    public function testHtmlInTextIsEscaped(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => '测试',
            'text' => '<b>bold</b> and <i>italic</i>',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertStringNotContainsString('<b>', $result['sanitized']['text']);
        $this->assertStringContainsString('&lt;b&gt;', $result['sanitized']['text']);
    }

    public function testQuoteCharactersAreEscaped(): void
    {
        $result = $this->validateMessageSubmission([
            'name' => "O'Brien",
            'text' => 'He said "hello"',
        ]);

        $this->assertTrue($result['valid']);
        $this->assertStringContainsString('&#039;', $result['sanitized']['name']);
        $this->assertStringContainsString('&quot;', $result['sanitized']['text']);
    }
}
