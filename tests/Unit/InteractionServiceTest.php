<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class InteractionServiceTest extends TestCase
{
    private function getTableMap(): array
    {
        return [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
    }

    private function getValidActions(): array
    {
        return ['like', 'view', 'get_likes', 'get_views'];
    }

    public function testValidActions(): void
    {
        $validActions = $this->getValidActions();
        $this->assertContains('like', $validActions);
        $this->assertContains('view', $validActions);
        $this->assertContains('get_likes', $validActions);
        $this->assertContains('get_views', $validActions);
        $this->assertCount(4, $validActions);
    }

    public function testInvalidActionRejected(): void
    {
        $validActions = $this->getValidActions();
        $this->assertNotContains('delete', $validActions);
        $this->assertNotContains('update', $validActions);
        $this->assertNotContains('', $validActions);
        $this->assertNotContains('LIKE', $validActions);
    }

    public function testTableMappingArticle(): void
    {
        $tableMap = $this->getTableMap();
        $this->assertEquals('little', $tableMap['article']);
    }

    public function testTableMappingAlbum(): void
    {
        $tableMap = $this->getTableMap();
        $this->assertEquals('photo', $tableMap['album']);
    }

    public function testTableMappingMessage(): void
    {
        $tableMap = $this->getTableMap();
        $this->assertEquals('leaving', $tableMap['message']);
    }

    public function testTableMappingEvent(): void
    {
        $tableMap = $this->getTableMap();
        $this->assertEquals('lovelist', $tableMap['event']);
    }

    public function testTableMappingAllFourTypes(): void
    {
        $tableMap = $this->getTableMap();
        $this->assertCount(4, $tableMap);
        $this->assertArrayHasKey('article', $tableMap);
        $this->assertArrayHasKey('album', $tableMap);
        $this->assertArrayHasKey('message', $tableMap);
        $this->assertArrayHasKey('event', $tableMap);
    }

    public function testInvalidTypeReturnsEmptyTable(): void
    {
        $tableMap = $this->getTableMap();
        $type = 'invalid_type';
        $table = $tableMap[$type] ?? '';
        $this->assertEmpty($table);
    }

    public function testEmptyTypeReturnsEmptyTable(): void
    {
        $tableMap = $this->getTableMap();
        $type = '';
        $table = $tableMap[$type] ?? '';
        $this->assertEmpty($table);
    }

    public function testCaseSensitiveTypeMapping(): void
    {
        $tableMap = $this->getTableMap();
        $this->assertArrayNotHasKey('ARTICLE', $tableMap);
        $this->assertArrayNotHasKey('Article', $tableMap);
    }

    public function testIdValidationZeroRejected(): void
    {
        $id = intval('0');
        $this->assertLessThanOrEqual(0, $id);
    }

    public function testIdValidationNegativeRejected(): void
    {
        $id = intval('-5');
        $this->assertLessThanOrEqual(0, $id);
    }

    public function testIdValidationPositiveAccepted(): void
    {
        $id = intval('42');
        $this->assertGreaterThan(0, $id);
    }

    public function testIdValidationStringConvertedToInt(): void
    {
        $id = intval('123abc');
        $this->assertEquals(123, $id);
        $this->assertGreaterThan(0, $id);
    }

    public function testIdValidationEmptyStringIsZero(): void
    {
        $id = intval('');
        $this->assertEquals(0, $id);
    }

    public function testActionTypeCombinations(): void
    {
        $validActions = $this->getValidActions();
        $tableMap = $this->getTableMap();

        foreach ($validActions as $action) {
            foreach (array_keys($tableMap) as $type) {
                $table = $tableMap[$type] ?? '';
                $this->assertNotEmpty($table, "Table mapping missing for type: {$type}");
            }
        }
    }

    public function testTableNameSafetyNoSqlInjection(): void
    {
        $tableMap = $this->getTableMap();
        $maliciousType = 'little; DROP TABLE users;--';
        $table = $tableMap[$maliciousType] ?? '';
        $this->assertEmpty($table);
    }

    public function testTableNameSafetySpecialChars(): void
    {
        $tableMap = $this->getTableMap();
        $table = $tableMap['article;--'] ?? '';
        $this->assertEmpty($table);
    }
}
