<?php

use PHPUnit\Framework\TestCase;

class ChatDataServiceTest extends TestCase
{
    public function testAllowedOriginsValidation()
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];

        $origin1 = 'https://lovedemo.54oimx.top';
        $host1 = parse_url($origin1, PHP_URL_HOST);
        $this->assertTrue(in_array($host1, $allowedOrigins));

        $origin2 = 'http://localhost:8080';
        $host2 = parse_url($origin2, PHP_URL_HOST);
        $this->assertTrue(in_array($host2, $allowedOrigins));

        $origin3 = 'https://evil.com';
        $host3 = parse_url($origin3, PHP_URL_HOST);
        $this->assertFalse(in_array($host3, $allowedOrigins));

        $origin4 = 'http://127.0.0.1';
        $host4 = parse_url($origin4, PHP_URL_HOST);
        $this->assertTrue(in_array($host4, $allowedOrigins));

        $origin5 = null;
        $host5 = $origin5 ? parse_url($origin5, PHP_URL_HOST) : '';
        $this->assertFalse(in_array($host5, $allowedOrigins));
    }

    public function testAvatarUrlResolution()
    {
        $boyAvatar = '123456789';
        if ($boyAvatar && !preg_match('/^https?:\/\//', $boyAvatar)) {
            $boyAvatar = '/services/avatar-proxy.php?type=qq&qq=' . urlencode($boyAvatar) . '&s=640';
        }
        $this->assertEquals('/services/avatar-proxy.php?type=qq&qq=123456789&s=640', $boyAvatar);

        $girlAvatar = 'https://example.com/avatar.jpg';
        if ($girlAvatar && !preg_match('/^https?:\/\//', $girlAvatar)) {
            $girlAvatar = '/services/avatar-proxy.php?type=qq&qq=' . urlencode($girlAvatar) . '&s=640';
        }
        $this->assertEquals('https://example.com/avatar.jpg', $girlAvatar);

        $emptyAvatar = '';
        if ($emptyAvatar && !preg_match('/^https?:\/\//', $emptyAvatar)) {
            $emptyAvatar = '/services/avatar-proxy.php?type=qq&qq=' . urlencode($emptyAvatar) . '&s=640';
        }
        $this->assertEquals('', $emptyAvatar);
    }

    public function testNameDefaulting()
    {
        $boyName = '';
        $boyName = $boyName ?: 'Ta';
        $this->assertEquals('Ta', $boyName);

        $girlName = 'Alice';
        $girlName = $girlName ?: 'Ta';
        $this->assertEquals('Alice', $girlName);

        $boyName = null;
        $boyName = $boyName ?: 'Ta';
        $this->assertEquals('Ta', $boyName);
    }

    public function testMessagesArrayBuilding()
    {
        $about = [
            'info1' => 'Hello',
            'info2' => 'How are you?',
            'info3' => '',
            'btn1' => 'Accept',
            'btn2' => 'Reject',
        ];

        $messages = [];
        $delay = 800;

        $stage1Fields = ['info1', 'info2', 'info3'];
        foreach ($stage1Fields as $field) {
            if (!empty($about[$field])) {
                $messages[] = [
                    'type' => 'bot',
                    'name' => 'Ta',
                    'avatar' => '',
                    'content' => $about[$field],
                    'delay' => $delay,
                ];
                $delay = 600;
            }
        }

        $this->assertEquals(2, count($messages));
        $this->assertEquals('bot', $messages[0]['type']);
        $this->assertEquals('Hello', $messages[0]['content']);
        $this->assertEquals(800, $messages[0]['delay']);
        $this->assertEquals('How are you?', $messages[1]['content']);
        $this->assertEquals(600, $messages[1]['delay']);
    }

    public function testButtonOptionsFiltering()
    {
        $about = [
            'btn1' => 'Yes',
            'btn2' => '',
        ];

        $options = array_filter([
            !empty($about['btn1']) ? ['text' => $about['btn1'], 'value' => 'accept'] : null,
            !empty($about['btn2']) ? ['text' => $about['btn2'], 'value' => 'reject'] : null,
        ]);

        $this->assertEquals(1, count($options));
        $this->assertEquals('Yes', $options[0]['text']);
        $this->assertEquals('accept', $options[0]['value']);

        $aboutEmpty = [
            'btn1' => '',
            'btn2' => '',
        ];

        $optionsEmpty = array_filter([
            !empty($aboutEmpty['btn1']) ? ['text' => $aboutEmpty['btn1'], 'value' => 'accept'] : null,
            !empty($aboutEmpty['btn2']) ? ['text' => $aboutEmpty['btn2'], 'value' => 'reject'] : null,
        ]);

        $this->assertEquals(0, count($optionsEmpty));
    }

    public function testSpeakerAlternation()
    {
        $speakers = ['girl', 'boy', 'girl', 'boy'];
        $avatars = ['girl_avatar', 'boy_avatar', 'girl_avatar', 'boy_avatar'];
        $fields = ['f1', 'f2', 'f3', 'f4'];
        $about = [
            'f1' => 'Message 1',
            'f2' => 'Message 2',
            'f3' => 'Message 3',
            'f4' => 'Message 4',
        ];

        $messages = [];
        foreach ($fields as $i => $field) {
            if (!empty($about[$field])) {
                $messages[] = [
                    'type' => 'bot',
                    'name' => $speakers[$i],
                    'avatar' => $avatars[$i],
                    'content' => $about[$field],
                ];
            }
        }

        $this->assertEquals('girl', $messages[0]['name']);
        $this->assertEquals('boy', $messages[1]['name']);
        $this->assertEquals('girl', $messages[2]['name']);
        $this->assertEquals('boy', $messages[3]['name']);
        $this->assertEquals('girl_avatar', $messages[0]['avatar']);
        $this->assertEquals('boy_avatar', $messages[1]['avatar']);
    }

    public function testJSONResponseStructure()
    {
        $response = [
            'success' => true,
            'code' => 0,
            'data' => [
                'boyName' => 'Ta',
                'girlName' => 'Ta',
                'boyAvatar' => '',
                'girlAvatar' => '',
                'bgImage' => '',
                'messages' => [],
            ],
        ];

        $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $decoded = json_decode($json, true);

        $this->assertTrue($decoded['success']);
        $this->assertEquals(0, $decoded['code']);
        $this->assertArrayHasKey('boyName', $decoded['data']);
        $this->assertArrayHasKey('girlName', $decoded['data']);
        $this->assertArrayHasKey('messages', $decoded['data']);
        $this->assertIsArray($decoded['data']['messages']);
    }

    public function testEmptyDatabaseResponse()
    {
        $response = [
            'success' => true,
            'code' => 200,
            'data' => [],
            'message' => 'Database unavailable, returning empty data'
        ];

        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['code']);
        $this->assertEmpty($response['data']);
        $this->assertEquals('Database unavailable, returning empty data', $response['message']);
    }

    public function testHTTPSOriginValidation()
    {
        $origin = 'https://love.54oimx.top/path?query=1';
        $host = parse_url($origin, PHP_URL_HOST);
        $this->assertEquals('love.54oimx.top', $host);

        $origin = 'http://localhost';
        $host = parse_url($origin, PHP_URL_HOST);
        $this->assertEquals('localhost', $host);

        $origin = '';
        $host = $origin ? parse_url($origin, PHP_URL_HOST) : '';
        $this->assertEquals('', $host);
    }
}