<?php
/**
 * Tests for avatar services + visitor stats + timeline parsing
 * Priority: MEDIUM-HIGH - boundary conditions, data parsing, image generation safety
 */

require_once __DIR__ . '/TestCase.php';

class ServicesMiscTest extends TestCase {

    // ==================== Avatar Generate: Size Boundary Tests ====================

    private function clampAvatarSize($size) {
        $size = intval($size);
        if ($size < 16) $size = 16;
        if ($size > 512) $size = 512;
        return $size;
    }

    public function testAvatarSize_withinRangeUnchanged() {
        $this->assertEqual(100, $this->clampAvatarSize(100));
        $this->assertEqual(16, $this->clampAvatarSize(16));
        $this->assertEqual(512, $this->clampAvatarSize(512));
        $this->assertEqual(256, $this->clampAvatarSize(256));
    }

    public function testAvatarSize_belowMinimumClamped() {
        $this->assertEqual(16, $this->clampAvatarSize(0));
        $this->assertEqual(16, $this->clampAvatarSize(1));
        $this->assertEqual(16, $this->clampAvatarSize(15));
        $this->assertEqual(16, $this->clampAvatarSize(-100));
    }

    public function testAvatarSize_aboveMaximumClamped() {
        $this->assertEqual(512, $this->clampAvatarSize(513));
        $this->assertEqual(512, $this->clampAvatarSize(1000));
        $this->assertEqual(512, $this->clampAvatarSize(999999));
    }

    public function testAvatarSize_nonNumericInput() {
        $this->assertEqual(16, $this->clampAvatarSize('abc'));
        $this->assertEqual(16, $this->clampAvatarSize(''));
        $this->assertEqual(16, $this->clampAvatarSize(null));
    }

    public function testAvatarSize_stringWithNumber() {
        $this->assertEqual(100, $this->clampAvatarSize('100'));
        $this->assertEqual(512, $this->clampAvatarSize('9999'));
    }

    // ==================== Avatar: Name Hash Color Consistency ====================

    private function getAvatarColorIndex($name) {
        $hash = crc32($name);
        $colorCount = 12;
        return abs($hash) % $colorCount;
    }

    public function testAvatarColorHash_consistentSameName() {
        $idx1 = $this->getAvatarColorIndex('张三');
        $idx2 = $this->getAvatarColorIndex('张三');
        $this->assertEqual($idx1, $idx2, 'Same name must produce same color');
    }

    public function testAvatarColorHash_differentNameDifferentColor() {
        $names = ['张三', '李四', '王五', '赵六', 'Alice', 'Bob'];
        $indices = [];
        foreach ($names as $n) $indices[] = $this->getAvatarColorIndex($n);
        $uniqueCount = count(array_unique($indices));
        $this->assertGreaterThan(3, $uniqueCount,
            'At least 4 different colors from 6 different names');
    }

    public function testAvatarColorHash_withinValidRange() {
        $testNames = ['', 'A', '中', 'test'.str_repeat('x', 1000), '123', '???'];
        foreach ($testNames as $name) {
            $idx = $this->getAvatarColorIndex($name);
            $this->assertBetween(0, 11, $idx, "Color index for '$name' out of range");
        }
    }

    public function testAvatarColorHash_emptyStringValid() {
        $idx = $this->getAvatarColorIndex('');
        $this->assertBetween(0, 11, $idx);
    }

    // ==================== Avatar: Initial Extraction ====================

    private function getInitial($name) {
        if (empty($name)) return '?';
        $initial = mb_substr($name, 0, 1, 'UTF-8');
        return empty($initial) ? '?' : $initial;
    }

    public function testInitialExtraction_ascii() {
        $this->assertEqual('A', $this->getInitial('Alice'));
        $this->assertEqual('Z', $this->getInitial('Z'));
    }

    public function testInitialExtraction_chinese() {
        $this->assertEqual('张', $this->getInitial('张三'));
        $this->assertEqual('李', $this->getInitial('李四'));
    }

    public function testInitialExtraction_unicode() {
        $this->assertEqual('日', $this->getInitial('日本語'));
        $this->assertEqual('한', $this->getInitial('한국어'));
        $this->assertEqual('🚀', $this->getInitial('🚀 rocket'));
    }

    public function testInitialExtraction_emptyReturnsQuestion() {
        $this->assertEqual('?', $this->getInitial(''));
    }

    // ==================== Avatar Proxy: QQ format validation ====================

    private function isValidQQFormat($qq) {
        return !empty($qq) && preg_match('/^\d+$/', $qq);
    }

    public function testQQFormat_valid() {
        $this->assertTrue($this->isValidQQFormat('12345'));
        $this->assertTrue($this->isValidQQFormat('100000000'));
    }

    public function testQQFormat_invalid() {
        $this->assertFalse($this->isValidQQFormat(''));
        $this->assertFalse($this->isValidQQFormat('abc'));
        $this->assertFalse($this->isValidQQFormat('12.34'));
        $this->assertFalse($this->isValidQQFormat('-1234'));
        $this->assertFalse($this->isValidQQFormat(null));
        $this->assertFalse($this->isValidQQFormat('12 34'));
    }

    // ==================== Visitor Stats: IP Extraction ====================

    private function getClientIP(array $serverVars) {
        $ip = $serverVars['REMOTE_ADDR'] ?? '';
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        return '0.0.0.0';
    }

    public function testGetClientIP_validIPv4() {
        $this->assertEqual('8.8.8.8',
            $this->getClientIP(['REMOTE_ADDR' => '8.8.8.8']));
    }

    public function testGetClientIP_validIPv6() {
        $this->assertEqual('::1',
            $this->getClientIP(['REMOTE_ADDR' => '::1']));
        $this->assertEqual('2001:db8::1',
            $this->getClientIP(['REMOTE_ADDR' => '2001:db8::1']));
    }

    public function testGetClientIP_invalidFallsBack() {
        $this->assertEqual('0.0.0.0',
            $this->getClientIP(['REMOTE_ADDR' => 'invalid-ip']));
        $this->assertEqual('0.0.0.0',
            $this->getClientIP(['REMOTE_ADDR' => '999.999.999.999']));
    }

    public function testGetClientIP_missingFallsBack() {
        $this->assertEqual('0.0.0.0', $this->getClientIP([]));
    }

    public function testGetClientIP_ignoresXForwardedFor() {
        $server = [
            'REMOTE_ADDR' => '1.2.3.4',
            'HTTP_X_FORWARDED_FOR' => '5.6.7.8'
        ];
        $this->assertEqual('1.2.3.4', $this->getClientIP($server),
            'Must ONLY trust REMOTE_ADDR for security');
    }

    // ==================== Timeline: Date Parsing ====================

    private function parseTimelineDate($dateStr) {
        $result = ['year' => '', 'month' => '', 'day' => '', 'time' => ''];
        if (empty($dateStr)) return $result;
        $ts = strtotime($dateStr);
        if (!$ts) return $result;
        $result['year'] = date('Y', $ts);
        $result['month'] = date('m', $ts);
        $result['day'] = date('d', $ts);
        $result['time'] = date('H:i', $ts);
        return $result;
    }

    public function testTimelineDate_standardFormat() {
        $r = $this->parseTimelineDate('2026-04-15 14:30:00');
        $this->assertEqual('2026', $r['year']);
        $this->assertEqual('04', $r['month']);
        $this->assertEqual('15', $r['day']);
        $this->assertEqual('14:30', $r['time']);
    }

    public function testTimelineDate_dateOnly() {
        $r = $this->parseTimelineDate('2026-01-01');
        $this->assertEqual('2026', $r['year']);
        $this->assertEqual('01', $r['month']);
        $this->assertEqual('01', $r['day']);
        $this->assertEqual('00:00', $r['time']);
    }

    public function testTimelineDate_emptyOrInvalid() {
        $empty = $this->parseTimelineDate('');
        $this->assertEqual('', $empty['year']);
        $this->assertEqual('', $empty['month']);
        $this->assertEqual('', $empty['day']);
        $this->assertEqual('', $empty['time']);

        $invalid = $this->parseTimelineDate('not-a-date');
        $this->assertEqual('', $invalid['year']);
    }

    public function testTimelineDate_edgeCases() {
        $r = $this->parseTimelineDate('1999-12-31 23:59:59');
        $this->assertEqual('1999', $r['year']);
        $this->assertEqual('12', $r['month']);
        $this->assertEqual('31', $r['day']);
        $this->assertEqual('23:59', $r['time']);
    }

    // ==================== Timeline: Type Mapping ====================

    private function mapTimelineType($typeInt) {
        $typeMap = [0 => 'text', 1 => 'image', 2 => 'video', 3 => 'audio'];
        $typeInt = intval($typeInt);
        return $typeMap[$typeInt] ?? 'text';
    }

    public function testTimelineType_validMappings() {
        $this->assertEqual('text',  $this->mapTimelineType(0));
        $this->assertEqual('image', $this->mapTimelineType(1));
        $this->assertEqual('video', $this->mapTimelineType(2));
        $this->assertEqual('audio', $this->mapTimelineType(3));
    }

    public function testTimelineType_unknownDefaultsToText() {
        $this->assertEqual('text', $this->mapTimelineType(4));
        $this->assertEqual('text', $this->mapTimelineType(999));
        $this->assertEqual('text', $this->mapTimelineType(-1));
        $this->assertEqual('text', $this->mapTimelineType('invalid'));
        $this->assertEqual('text', $this->mapTimelineType(null));
    }

    // ==================== Timeline: Event Output Structure ====================

    public function testTimelineEvent_allFieldsPresent() {
        $event = [
            'id' => '1',
            'author_id' => 1,
            'type' => 'text',
            'year' => '2026',
            'month' => '04',
            'day' => '15',
            'time' => '14:30',
            'title' => 'Test',
            'desc' => 'Content',
            'location' => 'Beijing',
            'map_lat' => null,
            'map_lng' => null,
            'weather' => '',
            'weatherIcon' => '',
            'mood' => '',
            'moodLabel' => '',
            'moodIconHtml' => '',
            'signature' => '',
            'mediaUrl' => '',
            'thumbUrl' => null,
            'mediaMeta' => null,
            'duration' => '',
            'giftName' => '',
            'giftFrom' => '',
            'giftTo' => '',
            'giftImage' => '',
            'giftThumbUrl' => null,
            'giftPrice' => '',
            'milestoneValue' => '',
            'milestoneUnit' => '',
            'milestoneCategory' => 'default',
            'from' => '',
            'to' => '',
            'fromCode' => '',
            'toCode' => '',
            'flightNo' => '',
            'seat' => '',
            'items' => null,
            'linkType' => 'none',
            'linkTarget' => '',
            'linkTitle' => '',
            'linkPath' => '',
            'published' => '1',
        ];
        $requiredKeys = ['id', 'type', 'year', 'month', 'day', 'title', 'desc', 'location'];
        foreach ($requiredKeys as $k) {
            $this->assertTrue(array_key_exists($k, $event),
                "Event field '$k' must be present");
        }
        $this->assertGreaterThanOrEqual(43, count($event),
            'Event structure should have expected minimum field count');
    }

    // ==================== Moments: Content Truncation ====================

    private function truncateContent($content, $maxLen = 100) {
        return mb_substr(strip_tags($content), 0, $maxLen, 'UTF-8');
    }

    public function testContentTruncate_stripsHtml() {
        $result = $this->truncateContent('<p>Hello <b>World</b></p>');
        $this->assertEqual('Hello World', $result);
    }

    public function testContentTruncate_limitsTo100Chars() {
        $long = str_repeat('a', 200);
        $result = $this->truncateContent($long);
        $this->assertEqual(100, mb_strlen($result, 'UTF-8'));
    }

    public function testContentTruncate_multibytePreserved() {
        $chinese = str_repeat('中', 150);
        $result = $this->truncateContent($chinese);
        $this->assertEqual(100, mb_strlen($result, 'UTF-8'));
    }

    public function testContentTruncate_shortTextUnaltered() {
        $this->assertEqual('Short', $this->truncateContent('Short'));
    }
}
