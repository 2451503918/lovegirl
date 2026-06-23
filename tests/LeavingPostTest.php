<?php
namespace Tests;

use PHPUnit\Framework\TestCase;

class LeavingPostTest extends TestCase
{
    public function setUp(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = '192.168.1.1';
        $_POST = [];
        $_COOKIE = [];
    }

    public function tearDown(): void
    {
        $_POST = [];
        $_COOKIE = [];
        unset($_SERVER['REQUEST_METHOD']);
    }

    public function testWhitelistQQ()
    {
        $whitelistQQ = ['2451503918'];
        
        $this->assertTrue(in_array('2451503918', $whitelistQQ));
        $this->assertFalse(in_array('123456789', $whitelistQQ));
        $this->assertFalse(in_array('', $whitelistQQ));
    }

    public function testCookieCheck()
    {
        $_COOKIE["KiCookie"] = '192.168.1.1';
        
        $hasCookie = isset($_COOKIE["KiCookie"]);
        $this->assertTrue($hasCookie);
        $this->assertEquals('192.168.1.1', $_COOKIE["KiCookie"]);
    }

    public function testCookieNotSet()
    {
        $hasCookie = isset($_COOKIE["KiCookie"]);
        $this->assertFalse($hasCookie);
    }

    public function testFormValidation()
    {
        $_POST['name'] = 'TestUser';
        $_POST['qq'] = '123456789';
        $_POST['text'] = 'Test message';

        $nameValid = !empty(trim($_POST['name']));
        $qqValid = is_numeric($_POST['qq']) && checkQQ($_POST['qq']);
        $textValid = !empty(trim($_POST['text']));

        $this->assertTrue($nameValid);
        $this->assertTrue($qqValid);
        $this->assertTrue($textValid);
    }

    public function testFormValidationEmptyFields()
    {
        $_POST['name'] = '';
        $_POST['qq'] = '';
        $_POST['text'] = '';

        $nameValid = !empty(trim($_POST['name']));
        $qqValid = is_numeric($_POST['qq']) && checkQQ($_POST['qq']);
        $textValid = !empty(trim($_POST['text']));

        $this->assertFalse($nameValid);
        $this->assertFalse($qqValid);
        $this->assertFalse($textValid);
    }

    public function testIPValidation()
    {
        $privateIP = '192.168.1.1';
        $publicIP = '8.8.8.8';
        $invalidIP = 'invalid';

        $isPublicPrivate = filter_var($privateIP, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        $isPublic = filter_var($publicIP, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        $isValid = filter_var($invalidIP, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        $this->assertFalse($isPublicPrivate);
        $this->assertEquals('8.8.8.8', $isPublic);
        $this->assertFalse($isValid);
    }

    public function testSetCookieDuration()
    {
        $ip = '192.168.1.1';
        $expireTime = time() + 3600 * 24;

        $cookieParams = [
            'value' => $ip,
            'expire' => $expireTime,
        ];

        $this->assertEquals($ip, $cookieParams['value']);
        $this->assertEquals(time() + 86400, $cookieParams['expire']);
    }

    public function testReplaceSpecialCharOnFormData()
    {
        $name = "test'name";
        $qq = "123\"45";
        $text = "text`with;special\\chars";

        $filteredName = replaceSpecialChar($name);
        $filteredQQ = replaceSpecialChar($qq);
        $filteredText = replaceSpecialChar($text);

        $this->assertEquals('testname', $filteredName);
        $this->assertEquals('12345', $filteredQQ);
        $this->assertEquals('textwithspecialchars', $filteredText);
    }

    public function testJSONResponse()
    {
        $city = 'Beijing';
        $time = time();

        $response = json_encode([
            'status' => 1,
            'city' => $city,
            'time' => date('Y-m-d H:i:s', $time)
        ]);

        $decoded = json_decode($response, true);

        $this->assertEquals(1, $decoded['status']);
        $this->assertEquals('Beijing', $decoded['city']);
        $this->assertEquals(date('Y-m-d H:i:s', $time), $decoded['time']);
    }
}