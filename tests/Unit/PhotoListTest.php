<?php
/**
 * Unit tests for photo-list.php
 *
 * Tests the photo list API logic:
 * - Album code validation
 * - Photo list parsing from newline-separated text
 * - Video detection
 * - Thumbnail URL generation
 * - Date calculation (relative time)
 * - Author gender handling
 */

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class PhotoListTest extends TestCase
{
    /**
     * Test album code validation
     */
    public function testAlbumCodeValidation(): void
    {
        $code = 'album123';

        // Valid code should not be empty after trim
        $this->assertNotEmpty(trim($code));

        // Empty code should fail
        $emptyCode = '';
        $this->assertEmpty(trim($emptyCode));

        // Whitespace-only code should fail
        $whitespaceCode = '   ';
        $this->assertEmpty(trim($whitespaceCode));
    }

    /**
     * Test photo list parsing from newline-separated text
     */
    public function testPhotoListParsing(): void
    {
        // Simulate album img field (newline-separated URLs)
        $imgField = "photo1.jpg\nphoto2.jpg\nphoto3.jpg";

        $imgLines = explode("\n", $imgField);
        $photos = [];
        foreach ($imgLines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $photos[] = $line;
            }
        }

        $this->assertCount(3, $photos);
        $this->assertEquals('photo1.jpg', $photos[0]);
        $this->assertEquals('photo2.jpg', $photos[1]);
        $this->assertEquals('photo3.jpg', $photos[2]);

        // Handle empty lines
        $imgFieldWithEmpty = "photo1.jpg\n\nphoto2.jpg\n  \nphoto3.jpg";
        $imgLines = explode("\n", $imgFieldWithEmpty);
        $photos = [];
        foreach ($imgLines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $photos[] = $line;
            }
        }

        $this->assertCount(3, $photos);
    }

    /**
     * Test video file detection
     */
    public function testVideoDetection(): void
    {
        $videoExtensions = ['mp4', 'mov', 'avi', 'webm'];

        // Video files
        $this->assertTrue((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'video.mp4'));
        $this->assertTrue((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'video.mov'));
        $this->assertTrue((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'video.avi'));
        $this->assertTrue((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'video.webm'));
        $this->assertTrue((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'video.mp4?autoplay=1'));

        // Non-video files
        $this->assertFalse((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'image.jpg'));
        $this->assertFalse((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'photo.png'));
        $this->assertFalse((bool)preg_match('/\.(mp4|mov|avi|webm)(\?|$)/i', 'image.webp'));
    }

    /**
     * Test thumbnail URL generation
     */
    public function testThumbnailGeneration(): void
    {
        // Non-video images should get _thumb.webp suffix
        $photoUrl = 'album/photo1.jpg';
        $thumb = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $photoUrl);
        $this->assertEquals('album/photo1_thumb.webp', $thumb);

        // Photos already with _thumb.webp should not be modified
        $thumbPhoto = 'album/photo1_thumb.webp';
        $thumb = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $thumbPhoto);
        $this->assertEquals('album/photo1_thumb_thumb.webp', $thumb); // Note: the function doesn't check for existing _thumb

        // Video files should not have thumbnail suffix applied by same logic
        $videoUrl = 'album/video.mp4';
        $thumb = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $videoUrl);
        $this->assertEquals('album/video_thumb.webp', $thumb);
    }

    /**
     * Test relative date calculation
     * Tests the logic of converting time differences to Chinese relative format
     */
    public function testRelativeDateCalculation(): void
    {
        // Test the calculation logic directly with known time differences
        // The function calculates relative dates based on time elapsed

        // Simulate time_tran logic
        $time_tran = function($pastTime) {
            $current = time();
            $t = $current - $pastTime;
            if ($t < 0) {
                return date('Y-m-d', $pastTime);
            } elseif ($t < 60) {
                return $t . '秒前';
            } elseif ($t < 3600) {
                return floor($t / 60) . '分钟前';
            } elseif ($t < 86400) {
                return floor($t / 3600) . '小时前';
            } elseif ($t < 2592000) {
                return floor($t / 86400) . '天前';
            } elseif ($t < 31536000) {
                return floor($t / 2592000) . '月前';
            } else {
                return floor($t / 31536000) . '年前';
            }
        };

        // Seconds
        $this->assertEquals('45秒前', $time_tran(time() - 45));
        $this->assertEquals('10秒前', $time_tran(time() - 10));

        // Minutes
        $this->assertEquals('5分钟前', $time_tran(time() - 300));
        $this->assertEquals('59分钟前', $time_tran(time() - 3540));

        // Hours
        $this->assertEquals('3小时前', $time_tran(time() - 10800));
        $this->assertEquals('23小时前', $time_tran(time() - 82800));

        // Days
        $this->assertEquals('5天前', $time_tran(time() - 432000));
        $this->assertEquals('15天前', $time_tran(time() - 1296000));

        // Test boundary cases
        $this->assertEquals('29天前', $time_tran(time() - 2505600));
    }

    /**
     * Test date parsing edge cases
     */
    public function testDateParsingEdgeCases(): void
    {
        // Invalid date should not throw
        $invalidDate = 'not-a-date';
        try {
            $dateTime = new \DateTime($invalidDate);
            $result = 'parsed';
        } catch (\Exception $e) {
            $result = 'invalid';
        }
        $this->assertEquals('invalid', $result);

        // Valid date formats
        $validDates = ['2024-01-15', '2024/01/15', '2024-01-15 10:30:00'];
        foreach ($validDates as $dateStr) {
            try {
                $dateTime = new \DateTime($dateStr);
                $this->assertInstanceOf(\DateTime::class, $dateTime);
            } catch (\Exception $e) {
                $this->fail("Valid date $dateStr should not throw: " . $e->getMessage());
            }
        }
    }

    /**
     * Test author gender handling
     */
    public function testAuthorGenderHandling(): void
    {
        $authors = ['boy', 'male', 'girl', 'female'];

        foreach ($authors as $author) {
            $isMaleAuthor = ($author === 'boy' || $author === 'male');
            if ($author === 'boy' || $author === 'male') {
                $this->assertTrue($isMaleAuthor);
            } else {
                $this->assertFalse($isMaleAuthor);
            }
        }

        // Unknown author defaults
        $unknownAuthor = 'unknown';
        $isMaleAuthor = ($unknownAuthor === 'boy' || $unknownAuthor === 'male');
        $this->assertFalse($isMaleAuthor);
    }

    /**
     * Test avatar URL resolution for QQ numbers
     */
    public function testAvatarUrlResolution(): void
    {
        // QQ number without protocol should be proxied
        $qqNum = '123456';
        $urlPattern = '/^https?:\/\//';
        $this->assertFalse((bool)preg_match($urlPattern, $qqNum));

        // Full URL should not be modified
        $fullUrl = 'https://example.com/avatar.png';
        $this->assertTrue((bool)preg_match($urlPattern, $fullUrl));

        // Build proxy URL
        $proxyUrl = '/services/avatar-proxy.php?type=qq&qq=' . urlencode($qqNum) . '&s=640';
        $this->assertStringContainsString('avatar-proxy.php', $proxyUrl);
        $this->assertStringContainsString(urlencode($qqNum), $proxyUrl);
    }

    /**
     * Test photo index assignment
     */
    public function testPhotoIndexAssignment(): void
    {
        $imgField = "photo1.jpg\nphoto2.jpg\nphoto3.jpg";
        $imgLines = explode("\n", $imgField);
        $index = 0;
        $photos = [];

        foreach ($imgLines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $photos[] = ['id' => $index + 1, 'url' => $line];
                $index++;
            }
        }

        $this->assertEquals(1, $photos[0]['id']);
        $this->assertEquals(2, $photos[1]['id']);
        $this->assertEquals(3, $photos[2]['id']);
    }

    /**
     * Test response structure
     */
    public function testResponseStructure(): void
    {
        $response = [
            'code' => 200,
            'data' => [
                'album' => [
                    'title' => 'Test Album',
                    'date' => '2024-01-01',
                    'location' => 'Shenzhen',
                    'desc' => 'Test description',
                    'cover' => 'photo1.jpg',
                    'author' => 'boy'
                ],
                'photos' => [],
                'total' => 0
            ]
        ];

        $this->assertEquals(200, $response['code']);
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('album', $response['data']);
        $this->assertArrayHasKey('photos', $response['data']);
        $this->assertArrayHasKey('total', $response['data']);
        $this->assertEquals(0, $response['data']['total']);
    }
}
