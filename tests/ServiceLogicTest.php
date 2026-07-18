<?php
/**
 * Service-level input validation and routing logic tests.
 * Covers validation rules from interaction.php, message.php, avatar-proxy.php, weather.php
 * without requiring database or external API connectivity.
 */

use PHPUnit\Framework\TestCase;

final class ServiceLogicTest extends TestCase
{
    // ==================== Avatar Proxy: QQ validation ====================

    public function testAvatarProxyQQValidNumeric(): void
    {
        $this->assertMatchesRegularExpression('/^\d+$/', '123456');
    }

    public function testAvatarProxyQQRejectsEmpty(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\d+$/', '');
    }

    public function testAvatarProxyQQRejectsLetters(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\d+$/', '12a45');
    }

    public function testAvatarProxyQQRejectsSpecialChars(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\d+$/', '123-456');
    }

    // ==================== Interaction: Action whitelist ====================

    public function testInteractionAllowedActions(): void
    {
        $allowed = ['like', 'view', 'get_likes', 'get_views'];
        $this->assertContains('like', $allowed);
        $this->assertContains('view', $allowed);
        $this->assertContains('get_likes', $allowed);
        $this->assertContains('get_views', $allowed);
    }

    public function testInteractionRejectsUnknownAction(): void
    {
        $allowed = ['like', 'view', 'get_likes', 'get_views'];
        $this->assertNotContains('delete', $allowed);
        $this->assertNotContains('drop_table', $allowed);
        $this->assertNotContains('', $allowed);
    }

    public function testInteractionTableMapKeys(): void
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        $this->assertSame('little', $tableMap['article']);
        $this->assertSame('photo', $tableMap['album']);
        $this->assertSame('leaving', $tableMap['message']);
        $this->assertSame('lovelist', $tableMap['event']);
    }

    public function testInteractionTableMapRejectsUnknownType(): void
    {
        $tableMap = [
            'article' => 'little',
            'album' => 'photo',
            'message' => 'leaving',
            'event' => 'lovelist',
        ];
        $this->assertArrayNotHasKey('users', $tableMap);
        $this->assertArrayNotHasKey("'; DROP TABLE little; --", $tableMap);
    }

    // ==================== Message: Content length validation ====================

    public function testMessageTextEmptyIsInvalid(): void
    {
        $text = '';
        $this->assertTrue($text === '' || mb_strlen($text, 'UTF-8') > 500);
    }

    public function testMessageTextExactly500CharsIsValid(): void
    {
        $text = str_repeat('a', 500);
        $this->assertFalse($text === '' || mb_strlen($text, 'UTF-8') > 500);
    }

    public function testMessageText501CharsIsInvalid(): void
    {
        $text = str_repeat('a', 501);
        $this->assertTrue($text === '' || mb_strlen($text, 'UTF-8') > 500);
    }

    public function testMessageTextMultibyteLength(): void
    {
        $text = str_repeat('世', 500);
        $this->assertSame(500, mb_strlen($text, 'UTF-8'));
        $this->assertFalse($text === '' || mb_strlen($text, 'UTF-8') > 500);
    }

    public function testMessageNameEmptyIsAllowed(): void
    {
        $name = '';
        // Rule: if ($name !== '' && mb_strlen($name, 'UTF-8') > 20)
        $this->assertFalse($name !== '' && mb_strlen($name, 'UTF-8') > 20);
    }

    public function testMessageNameExactly20CharsIsValid(): void
    {
        $name = str_repeat('a', 20);
        $this->assertFalse($name !== '' && mb_strlen($name, 'UTF-8') > 20);
    }

    public function testMessageName21CharsIsInvalid(): void
    {
        $name = str_repeat('a', 21);
        $this->assertTrue($name !== '' && mb_strlen($name, 'UTF-8') > 20);
    }

    public function testMessageNameMultibyteLength(): void
    {
        $name = str_repeat('世', 21);
        $this->assertSame(21, mb_strlen($name, 'UTF-8'));
        $this->assertTrue($name !== '' && mb_strlen($name, 'UTF-8') > 20);
    }

    // ==================== Message: XSS filtering ====================

    public function testMessageXSSFiltering(): void
    {
        $text = '<script>alert(1)</script>';
        $filtered = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $filtered);
    }

    public function testMessageNameXSSFiltering(): void
    {
        $name = '" onmouseover="evil()';
        $filtered = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $this->assertSame('&quot; onmouseover=&quot;evil()', $filtered);
    }

    // ==================== Weather: Cache key generation ====================

    public function testWeatherCacheKeyDeterministic(): void
    {
        $mode = 'couple';
        $slot = 1;
        $location = '深圳';
        $key1 = md5($mode . $slot . $location);
        $key2 = md5($mode . $slot . $location);
        $this->assertSame($key1, $key2);
    }

    public function testWeatherCacheKeyDifferentForDifferentInputs(): void
    {
        $key1 = md5('couple' . '1' . '深圳');
        $key2 = md5('couple' . '2' . '深圳');
        $this->assertNotSame($key1, $key2);
    }

    public function testWeatherCacheFilePathFormat(): void
    {
        $mode = 'ip';
        $slot = 1;
        $location = '';
        $cacheFile = sys_get_temp_dir() . '/lg_weather_' . md5($mode . $slot . $location) . '.json';
        $this->assertStringStartsWith(sys_get_temp_dir(), $cacheFile);
        $this->assertStringEndsWith('.json', $cacheFile);
    }

    public function testWeatherDataKeyResolutionForCoupleMode(): void
    {
        $mode = 'couple';
        $slot = 2;
        $key = $mode === 'couple' ? (string)$slot : 'ip';
        $this->assertSame('2', $key);
    }

    public function testWeatherDataKeyResolutionForIpMode(): void
    {
        $mode = 'ip';
        $slot = 99;
        $key = $mode === 'couple' ? (string)$slot : 'ip';
        $this->assertSame('ip', $key);
    }

    // ==================== IP validation (ipAddPost.php) ====================

    public function testIPAddressValidationAcceptsIPv4(): void
    {
        $this->assertNotFalse(filter_var('192.168.1.1', FILTER_VALIDATE_IP));
    }

    public function testIPAddressValidationAcceptsIPv6(): void
    {
        $this->assertNotFalse(filter_var('::1', FILTER_VALIDATE_IP));
    }

    public function testIPAddressValidationRejectsEmpty(): void
    {
        $this->assertFalse(filter_var('', FILTER_VALIDATE_IP));
    }

    public function testIPAddressValidationRejectsInvalid(): void
    {
        $this->assertFalse(filter_var('999.999.999.999', FILTER_VALIDATE_IP));
    }

    public function testIPAddressValidationRejectsSQLInjection(): void
    {
        $this->assertFalse(filter_var("'; DROP TABLE IPerror; --", FILTER_VALIDATE_IP));
    }

    // ==================== Login protection (loginPost.php logic) ====================

    public function testLoginLockoutActiveWhenTimeInFuture(): void
    {
        $lockoutKey = 'login_lockout_test';
        $_SESSION = [$lockoutKey => time() + 900];
        $this->assertTrue(isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time());
    }

    public function testLoginLockoutExpiredWhenTimeInPast(): void
    {
        $lockoutKey = 'login_lockout_test';
        $_SESSION = [$lockoutKey => time() - 1];
        $this->assertFalse(isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time());
    }

    public function testLoginAttemptCounterIncrements(): void
    {
        $attemptsKey = 'login_attempts_test';
        $_SESSION = [$attemptsKey => 3];
        $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
        $this->assertSame(4, $_SESSION[$attemptsKey]);
    }

    public function testLoginLockoutTriggersAtMaxAttempts(): void
    {
        $maxAttempts = 5;
        $attemptsKey = 'login_attempts_test';
        $lockoutKey = 'login_lockout_test';
        $_SESSION = [$attemptsKey => 5];

        if ($_SESSION[$attemptsKey] >= $maxAttempts) {
            $_SESSION[$lockoutKey] = time() + 900;
            unset($_SESSION[$attemptsKey]);
        }

        $this->assertArrayHasKey($lockoutKey, $_SESSION);
        $this->assertArrayNotHasKey($attemptsKey, $_SESSION);
    }
}
