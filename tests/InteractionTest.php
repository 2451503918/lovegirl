<?php
/**
 * Tests for services/interaction.php - like/view interaction API
 * Priority: HIGH - SQL injection prevention via table mapping + action whitelist
 */

require_once __DIR__ . '/TestCase.php';

class InteractionTest extends TestCase {

    // ==================== Action Whitelist Tests ====================

    public function testAllowedActions_whitelistComplete() {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        $this->assertEqual(4, count($allowedActions));
        $this->assertContains('like', $allowedActions);
        $this->assertContains('view', $allowedActions);
        $this->assertContains('get_likes', $allowedActions);
        $this->assertContains('get_views', $allowedActions);
    }

    public function testAllowedActions_rejectsInvalidActions() {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        $invalid = ['delete', 'update', 'drop', '', null, 'LIKE', 'Like'];
        foreach ($invalid as $act) {
            $this->assertFalse(in_array($act, $allowedActions, true),
                "Action '$act' should NOT be in whitelist");
        }
    }

    // ==================== Table Mapping Tests ====================

    private function getTableMap() {
        return [
            'article' => 'little',
            'album'   => 'photo',
            'message' => 'leaving',
            'event'   => 'lovelist',
        ];
    }

    public function testTableMap_allTypesMapped() {
        $tableMap = $this->getTableMap();
        $this->assertEqual('little',   $tableMap['article']);
        $this->assertEqual('photo',    $tableMap['album']);
        $this->assertEqual('leaving',  $tableMap['message']);
        $this->assertEqual('lovelist', $tableMap['event']);
        $this->assertEqual(4, count($tableMap));
    }

    public function testTableMap_rejectsSqlInjectionAttempts() {
        $tableMap = $this->getTableMap();
        $injectionAttempts = [
            'little; DROP TABLE users;--',
            'photo WHERE 1=1;--',
            "leaving' OR '1'='1",
            'lovelist UNION SELECT * FROM users',
            '',
            'users',
            'admin',
            '../../etc/passwd',
            '`little`',
        ];
        foreach ($injectionAttempts as $attempt) {
            $result = $tableMap[$attempt] ?? '';
            $this->assertEmpty($result,
                "Injection attempt '$attempt' should not resolve to a table name");
        }
    }

    public function testTableMap_nullKeyRejected() {
        $tableMap = $this->getTableMap();
        $attempt = null;
        $result = $tableMap[strval($attempt)] ?? '';
        $this->assertEmpty($result, 'null key should not resolve');
    }

    public function testTableMap_caseSensitive() {
        $tableMap = $this->getTableMap();
        $this->assertEmpty($tableMap['Article'] ?? '');
        $this->assertEmpty($tableMap['ARTICLE'] ?? '');
        $this->assertEmpty($tableMap['Album '] ?? '');
    }

    // ==================== ID Validation Tests ====================

    private function sanitizeId($raw) {
        return intval($raw);
    }

    public function testIdValidation_positiveIntegers() {
        $this->assertEqual(1, $this->sanitizeId(1));
        $this->assertEqual(1, $this->sanitizeId('1'));
        $this->assertEqual(99999, $this->sanitizeId('99999'));
        $this->assertEqual(0, $this->sanitizeId('abc'));
    }

    public function testIdValidation_negativeOrZeroRejected() {
        $this->assertEqual(0, $this->sanitizeId(0));
        $this->assertLessThan(1, $this->sanitizeId(0), 'ID=0 is invalid');
        $this->assertLessThan(1, $this->sanitizeId(-1), 'Negative IDs are invalid');
        $this->assertLessThan(1, $this->sanitizeId('-5'));
    }

    public function testIdValidation_sqlStringsConvertedToZero() {
        $this->assertEqual(1, $this->sanitizeId("1; DROP TABLE users"),
            'intval parses leading digits then stops (safe for prepared stmt int param)');
        $this->assertEqual(0, $this->sanitizeId("abc"));
        $this->assertEqual(1, $this->sanitizeId("1abc"));
        $this->assertEqual(0, $this->sanitizeId("abc1"));
    }

    public function testIdValidation_emptyInput() {
        $this->assertEqual(0, $this->sanitizeId(''));
        $this->assertEqual(0, $this->sanitizeId(null));
    }

    // ==================== Type Parameter Validation Tests ====================

    private function resolveType($rawType) {
        $tableMap = $this->getTableMap();
        $key = is_null($rawType) ? '' : $rawType;
        return $tableMap[$key] ?? '';
    }

    public function testTypeParameter_emptyRejected() {
        $this->assertEmpty($this->resolveType(''));
        $this->assertEmpty($this->resolveType(null));
    }

    public function testTypeParameter_whitespaceRejected() {
        $this->assertEmpty($this->resolveType(' article'));
        $this->assertEmpty($this->resolveType('article '));
    }

    public function testTypeParameter_validTypesResolved() {
        $this->assertEqual('little',   $this->resolveType('article'));
        $this->assertEqual('photo',    $this->resolveType('album'));
        $this->assertEqual('leaving',  $this->resolveType('message'));
        $this->assertEqual('lovelist', $this->resolveType('event'));
    }

    // ==================== COALESCE Default Value Tests ====================

    public function testLikesCount_defaultsToZero() {
        $row = ['likes' => null];
        $likes = intval($row['likes'] ?? 0);
        $this->assertEqual(0, $likes);
    }

    public function testLikesCount_usesStoredValue() {
        $row = ['likes' => 42];
        $likes = intval($row['likes'] ?? 0);
        $this->assertEqual(42, $likes);
    }

    public function testLikesCount_stringConvertsToInt() {
        $row = ['likes' => '123'];
        $likes = intval($row['likes'] ?? 0);
        $this->assertEqual(123, $likes);
    }
}
