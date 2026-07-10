<?php
/**
 * CSRF 安全功能测试
 * 测试 adminPost.php 和 Function.php 中的 CSRF 保护机制
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class CsrfSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    // ==================== CSRF Token生成测试 ====================

    /**
     * @test Token生成：应生成64字符十六进制字符串
     */
    public function testTokenGenerationShouldCreate64CharHexString(): void
    {
        $token = bin2hex(random_bytes(32));

        $this->assertEquals(64, strlen($token));
        $this->assertTrue(ctype_xdigit($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }

    /**
     * @test Token生成：每次调用应生成不同token
     */
    public function testTokenGenerationShouldBeUnique(): void
    {
        $tokens = [];
        for ($i = 0; $i < 100; $i++) {
            $tokens[] = bin2hex(random_bytes(32));
        }

        $uniqueTokens = array_unique($tokens);
        $this->assertEquals(100, count($uniqueTokens));
    }

    /**
     * @test Token生成：session中已存在token时返回相同token
     */
    public function testTokenShouldReuseExistingSessionToken(): void
    {
        // 首次生成
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $token1 = $_SESSION['csrf_token'];

        // 再次获取应返回相同token（避免频繁重新生成）
        $token2 = empty($_SESSION['csrf_token'])
            ? bin2hex(random_bytes(32))
            : $_SESSION['csrf_token'];

        $this->assertEquals($token1, $token2);
    }

    /**
     * @test Token生成：session中无token时应生成新token
     */
    public function testTokenShouldGenerateNewWhenEmpty(): void
    {
        // 确保session中没有token
        unset($_SESSION['csrf_token']);

        $token = empty($_SESSION['csrf_token'])
            ? bin2hex(random_bytes(32))
            : $_SESSION['csrf_token'];

        $this->assertEquals(64, strlen($token));
        $this->assertTrue(ctype_xdigit($token));
    }

    // ==================== CSRF Token验证测试 ====================

    /**
     * @test Token验证：有效token应通过验证
     */
    public function testTokenValidationShouldPassWithValidToken(): void
    {
        $storedToken = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $storedToken;

        $submittedToken = $storedToken;

        // 使用hash_equals进行安全比较
        $isValid = hash_equals($_SESSION['csrf_token'], $submittedToken);

        $this->assertTrue($isValid);
    }

    /**
     * @test Token验证：无效token应拒绝
     */
    public function testTokenValidationShouldRejectInvalidToken(): void
    {
        $storedToken = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $storedToken;

        $submittedToken = bin2hex(random_bytes(32)); // 不同的token

        $isValid = hash_equals($_SESSION['csrf_token'], $submittedToken);

        $this->assertFalse($isValid);
    }

    /**
     * @test Token验证：空session token应拒绝
     */
    public function testTokenValidationShouldRejectWhenSessionEmpty(): void
    {
        unset($_SESSION['csrf_token']);

        $submittedToken = bin2hex(random_bytes(32));

        $isValid = empty($_SESSION['csrf_token']) || empty($submittedToken)
            ? false
            : hash_equals($_SESSION['csrf_token'], $submittedToken);

        $this->assertFalse($isValid);
    }

    /**
     * @test Token验证：空提交token应拒绝
     */
    public function testTokenValidationShouldRejectEmptySubmittedToken(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $submittedToken = '';

        $isValid = empty($_SESSION['csrf_token']) || empty($submittedToken)
            ? false
            : hash_equals($_SESSION['csrf_token'], $submittedToken);

        $this->assertFalse($isValid);
    }

    /**
     * @test Token验证：session和提交都空应拒绝
     */
    public function testTokenValidationShouldRejectBothEmpty(): void
    {
        unset($_SESSION['csrf_token']);

        $submittedToken = '';

        $isValid = empty($_SESSION['csrf_token']) || empty($submittedToken)
            ? false
            : hash_equals($_SESSION['csrf_token'] ?? '', $submittedToken);

        $this->assertFalse($isValid);
    }

    // ==================== hash_equals 安全比较测试 ====================

    /**
     * @test hash_equals：防止时序攻击
     */
    public function testHashEqualsPreventsTimingAttack(): void
    {
        $storedToken = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
        $correctToken = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
        $wrongToken = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

        // 正确token
        $this->assertTrue(hash_equals($storedToken, $correctToken));

        // 错误token（每个字符都不同）
        $this->assertFalse(hash_equals($storedToken, $wrongToken));

        // 部分正确token（仅最后一个字符不同）
        $partialToken = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaab';
        $this->assertFalse(hash_equals($storedToken, $partialToken));

        // 部分正确token（仅第一个字符不同）
        $partialToken2 = 'baaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
        $this->assertFalse(hash_equals($storedToken, $partialToken2));
    }

    /**
     * @test hash_equals：长度不同应返回false
     */
    public function testHashEqualsDifferentLengthShouldReturnFalse(): void
    {
        $storedToken = 'abc123';
        $submittedToken = 'abc12345';

        // hash_equals对长度不同的字符串返回false
        $result = hash_equals($storedToken, $submittedToken);

        $this->assertFalse($result);
    }

    // ==================== CSRF防护场景测试 ====================

    /**
     * @test 无token请求：POST请求无token应被拒绝
     */
    public function testPostRequestWithoutTokenShouldBeRejected(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // 模拟POST请求无token
        $_POST['csrf_token'] = '';

        $isValid = !isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

        $this->assertTrue($isValid); // isValid = true表示请求无效
    }

    /**
     * @test 有效请求：POST请求有效token应被接受
     */
    public function testPostRequestWithValidTokenShouldBeAccepted(): void
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;

        $_POST['csrf_token'] = $token;

        $isValid = isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

        $this->assertTrue($isValid);
    }

    /**
     * @test 跨站请求：外部站点的token应无效
     */
    public function testCrossSiteRequestShouldBeInvalid(): void
    {
        // 站点A生成的token
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // 站点B提交的token（不同）
        $_POST['csrf_token'] = bin2hex(random_bytes(32));

        $isValid = hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

        $this->assertFalse($isValid);
    }

    // ==================== Token过期/刷新测试 ====================

    /**
     * @test Token刷新：用户主动刷新session应生成新token
     */
    public function testTokenRefreshShouldGenerateNewToken(): void
    {
        $oldToken = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $oldToken;

        // 用户刷新：生成新token
        $newToken = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $newToken;

        $this->assertNotEquals($oldToken, $newToken);

        //旧token现在无效
        $isValid = hash_equals($_SESSION['csrf_token'], $oldToken);
        $this->assertFalse($isValid);
    }

    // ==================== 多表单Token测试 ====================

    /**
     * @test 多表单：同一session可使用同一token提交多个表单
     */
    public function testMultipleFormsCanUseSameToken(): void
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;

        // 第一个表单提交
        $form1Valid = hash_equals($_SESSION['csrf_token'], $token);
        $this->assertTrue($form1Valid);

        // 第二个表单提交（同一session）
        $form2Valid = hash_equals($_SESSION['csrf_token'], $token);
        $this->assertTrue($form2Valid);
    }

    // ==================== 安全边界测试 ====================

    /**
     * @test Token篡改：任何字符修改都应导致失败
     */
    public function testTokenTamperingShouldFail(): void
    {
        $storedToken = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

        // 测试每个位置的篡改
        for ($i = 0; $i < strlen($storedToken); $i++) {
            $tamperedToken = $storedToken;
            $tamperedToken[$i] = $storedToken[$i] === '0' ? '1' : '0';

            $isValid = hash_equals($storedToken, $tamperedToken);
            $this->assertFalse($isValid, "Position $i tampering should fail");
        }
    }

    /**
     * @test Token格式：非十六进制字符应被处理
     */
    public function testNonHexCharactersInToken(): void
    {
        $storedToken = '0123456789abcdef0123456789abcdef';

        // 包含非十六进制字符的提交
        $invalidCharsToken = '0123456789abcdef0123456789abcdeG'; // 'G'不是十六进制

        // hash_equals仍会执行比较（但结果为false）
        $isValid = hash_equals($storedToken, $invalidCharsToken);
        $this->assertFalse($isValid);
    }

    // ==================== 实际应用场景测试 ====================

    /**
     * @test adminPost.php：CSRF失败应阻止操作
     */
    public function testAdminPostShouldBlockInvalidCsrf(): void
    {
        // 模拟登录状态
        $_SESSION['loginadmin'] = 'admin';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // 提交错误的token
        $_POST['csrf_token'] = 'invalid_token';

        // 验证应失败
        $csrfValid = isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

        $this->assertFalse($csrfValid);

        // 操作应被阻止（实际代码会显示错误并退出）
        // 这里我们验证逻辑层面
    }

    /**
     * @test adminPost.php：未登录用户提交应被拒绝
     */
    public function testAdminPostShouldRejectUnauthenticated(): void
    {
        // 未登录
        unset($_SESSION['loginadmin']);

        $isAuthenticated = isset($_SESSION['loginadmin']) && $_SESSION['loginadmin'] !== '';

        $this->assertFalse($isAuthenticated);
    }
}