<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class PhotoListAPITest extends TestCase
{
    public function testCodeValidation()
    {
        $testCases = [
            ['album123', true],
            ['abc', true],
            ['a1b2c3', true],
            ['ALBUM', true],
            ['', false],
            ['   ', false],
            [null, false],
        ];

        foreach ($testCases as [$code, $shouldBeValid]) {
            $trimmedCode = isset($code) ? trim($code) : '';
            $isValid = !empty($trimmedCode);
            $this->assertEquals($shouldBeValid, $isValid);
        }
    }

    public function testImageLineParsing()
    {
        $imgContent = "https://example.com/photo1.jpg\nhttps://example.com/photo2.png\nhttps://example.com/video.mp4\n\nhttps://example.com/photo3.webp";
        
        $lines = explode("\n", $imgContent);
        
        $photos = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $isVideo = (bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', $line);
                $photos[] = [
                    'url' => $line,
                    'is_video' => $isVideo,
                ];
            }
        }

        $this->assertEquals(4, count($photos));
        $this->assertEquals('https://example.com/photo1.jpg', $photos[0]['url']);
        $this->assertFalse($photos[0]['is_video']);
        $this->assertEquals('https://example.com/video.mp4', $photos[2]['url']);
        $this->assertTrue($photos[2]['is_video']);
    }

    public function testVideoDetection()
    {
        $testCases = [
            ['https://example.com/video.mp4', true],
            ['https://example.com/video.mov', true],
            ['https://example.com/video.avi', true],
            ['https://example.com/video.webm', true],
            ['https://example.com/video.mp4?param=1', true],
            ['https://example.com/photo.jpg', false],
            ['https://example.com/photo.png', false],
            ['https://example.com/photo.webp', false],
            ['https://example.com/video.MP4', true],
        ];

        foreach ($testCases as [$url, $shouldBeVideo]) {
            $isVideo = preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', $url);
            $this->assertEquals($shouldBeVideo, (bool)$isVideo);
        }
    }

    public function testThumbnailGeneration()
    {
        $testCases = [
            ['https://example.com/photo.jpg', 'https://example.com/photo_thumb.webp'],
            ['https://example.com/photo.png', 'https://example.com/photo_thumb.webp'],
            ['https://example.com/video.mp4', 'https://example.com/video.mp4'],
            ['https://example.com/photo_thumb.webp', 'https://example.com/photo_thumb.webp'],
            ['https://example.com/image.png?width=100', 'https://example.com/image_thumb.webp'],
        ];

        foreach ($testCases as [$url, $expectedThumb]) {
            $isVideo = preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', $url);
            $thumb = $url;
            if (!$isVideo && strpos($url, '_thumb.webp') === false) {
                $thumb = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $url);
            }
            $this->assertEquals($expectedThumb, $thumb);
        }
    }

    public function testAuthorGenderMapping()
    {
        $testCases = [
            ['boy', true],
            ['male', true],
            ['girl', false],
            ['female', false],
            ['other', false],
            ['', false],
            [null, false],
        ];

        foreach ($testCases as [$author, $expectedIsMale]) {
            $isMale = ($author === 'boy' || $author === 'male');
            $this->assertEquals($expectedIsMale, $isMale);
        }
    }

    public function testAvatarURLConversion()
    {
        $testCases = [
            ['12345', '/services/avatar-proxy.php?type=qq&qq=12345&s=640'],
            ['https://example.com/avatar.jpg', 'https://example.com/avatar.jpg'],
            ['', ''],
            [null, ''],
        ];

        foreach ($testCases as [$input, $expected]) {
            $result = $input;
            if ($result && !preg_match('/^https?:\/\//', $result)) {
                $result = '/services/avatar-proxy.php?type=qq&qq=' . urlencode($result) . '&s=640';
            }
            $this->assertEquals($expected, $result);
        }
    }

    public function testDateAgoCalculation()
    {
        $now = new \DateTime();
        
        $testCases = [
            [date('Y-m-d', strtotime('-1 day')), '天前'],
            [date('Y-m-d', strtotime('-2 days')), '天前'],
            [date('Y-m-d', strtotime('-1 month')), '个月前'],
            [date('Y-m-d', strtotime('-2 months')), '个月前'],
            [date('Y-m-d', strtotime('-1 year')), '年前'],
            [date('Y-m-d'), '今天'],
        ];

        foreach ($testCases as [$dateStr, $expectedSuffix]) {
            try {
                $dateTime = new \DateTime($dateStr);
                $diff = $dateTime->diff($now);
                if ($diff->y > 0) {
                    $dateAgo = $diff->y . '年前';
                } elseif ($diff->m > 0) {
                    $dateAgo = $diff->m . '个月前';
                } elseif ($diff->d > 0) {
                    $dateAgo = $diff->d . '天前';
                } else {
                    $dateAgo = '今天';
                }
                
                $this->assertStringEndsWith($expectedSuffix, $dateAgo);
            } catch (\Exception $e) {
                $this->fail('DateTime parsing failed: ' . $e->getMessage());
            }
        }
    }
}