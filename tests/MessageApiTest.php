<?php

use PHPUnit\Framework\TestCase;

class MessageApiTest extends TestCase
{
    protected function setUp(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [];
        $_SERVER['HTTP_ORIGIN'] = '';
        $GLOBALS['connect'] = null;
    }

    protected function tearDown(): void
    {
        $_POST = [];
        $GLOBALS['connect'] = null;
    }

    public function testOptionsRequest()
    {
        $_SERVER['REQUEST_METHOD'] = 'OPTIONS';
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $this->assertEquals(204, http_response_code());
        $this->assertEquals('', $output);
    }

    public function testGetRequest()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertEquals(405, http_response_code());
        $this->assertFalse($response['success']);
        $this->assertEquals('仅支持 POST 请求', $response['msg']);
    }

    public function testNoDatabase()
    {
        $GLOBALS['connect'] = null;
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['code']);
        $this->assertEquals('数据库不可用，留言已忽略（演示模式）', $response['msg']);
    }

    public function testEmptyText()
    {
        $GLOBALS['connect'] = $this->createMock(mysqli::class);
        $_POST['text'] = '';
        $_POST['name'] = 'test';
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertFalse($response['success']);
        $this->assertEquals(400, $response['code']);
        $this->assertEquals('留言内容不能为空且不超过500字符', $response['msg']);
    }

    public function testTextTooLong()
    {
        $GLOBALS['connect'] = $this->createMock(mysqli::class);
        $_POST['text'] = str_repeat('a', 501);
        $_POST['name'] = 'test';
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertFalse($response['success']);
        $this->assertEquals(400, $response['code']);
        $this->assertEquals('留言内容不能为空且不超过500字符', $response['msg']);
    }

    public function testNameTooLong()
    {
        $GLOBALS['connect'] = $this->createMock(mysqli::class);
        $_POST['text'] = 'test message';
        $_POST['name'] = str_repeat('a', 21);
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertFalse($response['success']);
        $this->assertEquals(400, $response['code']);
        $this->assertEquals('昵称不能超过20字符', $response['msg']);
    }

    public function testEmptyName()
    {
        $mockStmt = $this->createMock(mysqli_stmt::class);
        $mockStmt->method('bind_param')->willReturn(true);
        $mockStmt->method('execute')->willReturn(true);
        $mockStmt->method('close')->willReturn(true);

        $mockSpamStmt = $this->createMock(mysqli_stmt::class);
        $mockSpamStmt->method('bind_param')->willReturn(true);
        $mockSpamStmt->method('execute')->willReturn(true);
        $mockSpamStmt->method('get_result')->willReturn($this->createMock(mysqli_result::class));

        $mockConnect = $this->createMock(mysqli::class);
        $mockConnect->method('prepare')->willReturnCallback(function ($sql) use ($mockStmt, $mockSpamStmt) {
            if (strpos($sql, 'SELECT id FROM leaving') !== false) {
                return $mockSpamStmt;
            }
            return $mockStmt;
        });

        $GLOBALS['connect'] = $mockConnect;
        $_POST['text'] = 'test message';
        $_POST['name'] = '';
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['code']);
    }

    public function testXSSProtection()
    {
        $mockStmt = $this->createMock(mysqli_stmt::class);
        $mockStmt->method('bind_param')->willReturn(true);
        $mockStmt->method('execute')->willReturn(true);
        $mockStmt->method('close')->willReturn(true);

        $mockSpamStmt = $this->createMock(mysqli_stmt::class);
        $mockSpamStmt->method('bind_param')->willReturn(true);
        $mockSpamStmt->method('execute')->willReturn(true);
        $mockSpamStmt->method('get_result')->willReturn($this->createMock(mysqli_result::class));

        $mockConnect = $this->createMock(mysqli::class);
        $mockConnect->method('prepare')->willReturnCallback(function ($sql) use ($mockStmt, $mockSpamStmt) {
            if (strpos($sql, 'SELECT id FROM leaving') !== false) {
                return $mockSpamStmt;
            }
            return $mockStmt;
        });

        $GLOBALS['connect'] = $mockConnect;
        $_POST['text'] = '<script>alert("XSS")</script>';
        $_POST['name'] = '<script>alert("XSS")</script>';
        ob_start();
        include __DIR__ . '/../services/message.php';
        $output = ob_get_clean();
        $response = json_decode($output, true);
        $this->assertTrue($response['success']);
    }
}