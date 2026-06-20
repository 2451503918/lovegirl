<?php
declare(strict_types=1);

namespace LG\Tests;

use LG\Tests\Support\ServiceRunner;
use PHPUnit\Framework\TestCase;

/**
 * Tests for services/weather.php.
 *
 * The weather service exposes a tiny, stable public contract (mode + slot
 * -> canned payload, file-based cache). Catching regressions here is
 * cheap and high value: every page renders the weather widget.
 */
final class WeatherServiceTest extends TestCase
{
    public function testReturnsIpPayloadByDefault(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/weather.php'
        );

        $this->assertSame(200, $result['status']);
        $this->assertSame(200, $result['json']['code']);
        $this->assertSame('本地', $result['json']['data']['city']);
        $this->assertSame('ip', $result['json']['mode']);
    }

    public function testCoupleModeSlot1ReturnsShenzhen(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/weather.php',
            ['mode' => 'couple', 'slot' => '1']
        );

        $this->assertSame(200, $result['status']);
        $this->assertSame('深圳', $result['json']['data']['city']);
        $this->assertSame('couple', $result['json']['mode']);
        $this->assertSame(1, $result['json']['slot']);
    }

    public function testCoupleModeSlot2ReturnsGuangzhou(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/weather.php',
            ['mode' => 'couple', 'slot' => '2']
        );

        $this->assertSame('广州', $result['json']['data']['city']);
    }

    public function testUnknownSlotFallsBackToIpPayload(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/weather.php',
            ['mode' => 'couple', 'slot' => '99']
        );

        $this->assertSame('本地', $result['json']['data']['city']);
    }

    public function testPayloadShape(): void
    {
        $result = ServiceRunner::run(
            __DIR__ . '/../services/weather.php'
        );

        $data = $result['json']['data'];
        $expectedKeys = ['city', 'temp', 'text', 'icon', 'humidity', 'vis', 'feelsLike', 'windDir', 'windScale'];
        foreach ($expectedKeys as $key) {
            $this->assertArrayHasKey($key, $data, "payload missing key $key");
        }
    }

    public function testCacheKeyIsStableAndDistinct(): void
    {
        $cacheKey = function (string $mode, int $slot, string $location): string {
            return md5($mode . $slot . $location);
        };

        $this->assertSame($cacheKey('couple', 1, ''), $cacheKey('couple', 1, ''));
        $this->assertNotSame($cacheKey('couple', 1, ''), $cacheKey('couple', 2, ''));
        $this->assertNotSame($cacheKey('couple', 1, ''), $cacheKey('ip', 1, ''));
        $this->assertNotSame($cacheKey('couple', 1, 'beijing'), $cacheKey('couple', 1, 'shanghai'));
    }
}
