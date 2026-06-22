<?php
require_once __DIR__ . '/../admin/Function.php';

class FunctionTest extends PHPUnit\Framework\TestCase {
    
    public function testCheckQQValid() {
        $this->assertTrue(checkQQ('12345'));
        $this->assertTrue(checkQQ('100000'));
        $this->assertTrue(checkQQ('999999999'));
    }
    
    public function testCheckQQInvalid() {
        $this->assertFalse(checkQQ(''));
        $this->assertFalse(checkQQ('1234'));
        $this->assertFalse(checkQQ('01234'));
        $this->assertFalse(checkQQ('abc'));
        $this->assertFalse(checkQQ('123abc'));
    }
    
    public function testEscapeXSS() {
        $input = '<script>alert("XSS")</script>';
        $expected = '&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;';
        $this->assertEquals($expected, escapeXSS($input));
        
        $input2 = '<div onload="evil()">';
        $this->assertEquals('&lt;div onload=&quot;evil()&quot;&gt;', escapeXSS($input2));
    }
    
    public function testReplaceSpecialChar() {
        $input = "test'\"\\`;value";
        $expected = "testvalue";
        $this->assertEquals($expected, replaceSpecialChar($input));
    }
    
    public function testGenerateCSRFToken() {
        $token1 = generateCSRFToken();
        $token2 = generateCSRFToken();
        
        $this->assertNotNull($token1);
        $this->assertEquals($token1, $token2);
        $this->assertEquals(64, strlen($token1));
        
        unset($_SESSION['csrf_token']);
    }
    
    public function testVerifyCSRFToken() {
        $token = generateCSRFToken();
        $this->assertTrue(verifyCSRFToken($token));
        $this->assertFalse(verifyCSRFToken('invalid-token'));
        $this->assertFalse(verifyCSRFToken(''));
        
        unset($_SESSION['csrf_token']);
        $this->assertFalse(verifyCSRFToken($token));
    }
    
    public function testTimeTran() {
        $now = time();
        
        $this->assertEquals('', time_tran(0));
        $this->assertEquals('0秒前', time_tran($now));
        $this->assertEquals('1秒前', time_tran($now - 1));
        $this->assertEquals('1分钟前', time_tran($now - 60));
        $this->assertEquals('1小时前', time_tran($now - 3600));
        $this->assertEquals('1天前', time_tran($now - 86400));
        $this->assertEquals('1月前', time_tran($now - 2592000));
        $this->assertEquals('1年前', time_tran($now - 31536000));
        
        $futureTime = $now + 3600;
        $this->assertEquals(date('Y-m-d', $futureTime), time_tran($futureTime));
    }
    
    public function testGetIPCityNewInvalid() {
        $this->assertEquals('未知', get_ip_city_New(''));
        $this->assertEquals('未知', get_ip_city_New('invalid-ip'));
        $this->assertEquals('本机', get_ip_city_New('127.0.0.1'));
        $this->assertEquals('本机', get_ip_city_New('::1'));
    }
}
?>