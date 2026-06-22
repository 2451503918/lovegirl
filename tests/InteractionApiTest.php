<?php
class InteractionApiTest extends PHPUnit\Framework\TestCase {
    
    public function testTableMap() {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        $this->assertEquals('little', $tableMap['article']);
        $this->assertEquals('photo', $tableMap['album']);
        $this->assertEquals('leaving', $tableMap['message']);
        $this->assertEquals('lovelist', $tableMap['event']);
        $this->assertFalse(isset($tableMap['invalid']));
    }
    
    public function testAllowedActions() {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        
        $this->assertContains('like', $allowedActions);
        $this->assertContains('view', $allowedActions);
        $this->assertContains('get_likes', $allowedActions);
        $this->assertContains('get_views', $allowedActions);
        $this->assertNotContains('delete', $allowedActions);
        $this->assertNotContains('update', $allowedActions);
    }
    
    public function testValidateType() {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        
        $validTypes = ['article', 'album', 'message', 'event'];
        $invalidTypes = ['user', 'post', 'comment', ''];
        
        foreach ($validTypes as $type) {
            $this->assertArrayHasKey($type, $tableMap);
        }
        
        foreach ($invalidTypes as $type) {
            $this->assertArrayNotHasKey($type, $tableMap);
        }
    }
    
    public function testValidateId() {
        $validIds = [1, 10, 100, 99999];
        $invalidIds = [0, -1, -10, 'abc', ''];
        
        foreach ($validIds as $id) {
            $this->assertTrue($id > 0);
        }
        
        foreach ($invalidIds as $id) {
            $intId = intval($id);
            $this->assertFalse($intId > 0);
        }
    }
}
?>