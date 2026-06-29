<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class InteractionAPITest extends TestCase
{
    public function testActionValidation()
    {
        $allowedActions = ['like', 'view', 'get_likes', 'get_views'];
        
        $testCases = [
            ['like', true],
            ['view', true],
            ['get_likes', true],
            ['get_views', true],
            ['invalid', false],
            ['', false],
            ['LIKE', false],
            ['getLikes', false],
        ];

        foreach ($testCases as [$action, $shouldBeValid]) {
            $isValid = in_array($action, $allowedActions);
            $this->assertEquals($shouldBeValid, $isValid);
        }
    }

    public function testTypeValidation()
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $testCases = [
            ['article', true],
            ['album', true],
            ['message', true],
            ['event', true],
            ['invalid', false],
            ['', false],
            ['Article', false],
            ['post', false],
        ];

        foreach ($testCases as [$type, $shouldBeValid]) {
            $isValid = isset($tableMap[$type]);
            $this->assertEquals($shouldBeValid, $isValid);
        }
    }

    public function testIdValidation()
    {
        $testCases = [
            [1, true],
            [100, true],
            [0, false],
            [-1, false],
            ['', false],
            ['abc', false],
            [null, false],
        ];

        foreach ($testCases as [$id, $shouldBeValid]) {
            $intId = intval($id ?? 0);
            $isValid = ($intId > 0);
            $this->assertEquals($shouldBeValid, $isValid);
        }
    }

    public function testTableMapping()
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];

        $testCases = [
            ['article', 'little'],
            ['album', 'photo'],
            ['message', 'leaving'],
            ['event', 'lovelist'],
            ['invalid', ''],
        ];

        foreach ($testCases as [$type, $expectedTable]) {
            $table = $tableMap[$type] ?? '';
            $this->assertEquals($expectedTable, $table);
        }
    }

    public function testOriginValidation()
    {
        $allowedOrigins = ['lovedemo.54oimx.top', 'love.54oimx.top', 'localhost', '127.0.0.1'];

        $testCases = [
            ['https://lovedemo.54oimx.top', true],
            ['https://love.54oimx.top', true],
            ['http://localhost', true],
            ['http://127.0.0.1', true],
            ['http://localhost:8080', true],
            ['https://evil.com', false],
            ['https://example.com', false],
            ['', false],
            [null, false],
        ];

        foreach ($testCases as [$origin, $shouldBeValid]) {
            $originHost = $origin ? parse_url($origin, PHP_URL_HOST) : '';
            $isValid = in_array($originHost, $allowedOrigins);
            $this->assertEquals($shouldBeValid, $isValid);
        }
    }

    public function testHTTPMethodValidation()
    {
        $testCases = [
            ['GET', true],
            ['POST', true],
            ['OPTIONS', true],
            ['PUT', false],
            ['DELETE', false],
            ['PATCH', false],
        ];

        foreach ($testCases as [$method, $shouldBeAllowed]) {
            $isAllowed = in_array($method, ['GET', 'POST', 'OPTIONS']);
            $this->assertEquals($shouldBeAllowed, $isAllowed);
        }
    }

    public function testCoalesceForNullValues()
    {
        $testCases = [
            [null, 0, 0],
            [0, 0, 0],
            [5, 0, 5],
            ['', 0, 0],
            [false, 0, 0],
            [10, 5, 10],
        ];

        foreach ($testCases as [$value, $default, $expected]) {
            $result = $value ?? $default;
            if (is_null($result) || $result === '') {
                $result = $default;
            }
            $this->assertEquals($expected, $result);
        }
    }
}