<?php
/**
 * Avatar Proxy Service Tests
 * 测试头像代理服务的核心逻辑和安全性
 *
 * 覆盖风险：
 * - 输入验证（QQ号、邮箱、用户名）
 * - 文件缓存逻辑
 * - GD图像生成
 * - 默认头像fallback
 */

use PHPUnit\Framework\TestCase;

class AvatarProxyTest extends TestCase
{
    private $servicePath;
    private $cacheDir;
    private $defaultAvatarPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicePath = PROJECT_ROOT . '/services/avatar-proxy.php';
        $this->cacheDir = PROJECT_ROOT . '/assets/img/avatars/cache/';
        $this->defaultAvatarPath = PROJECT_ROOT . '/assets/img/default-avatar.svg';

        // 确保测试目录存在
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }

        resetTestEnvironment();
    }

    protected function tearDown(): void
    {
        resetTestEnvironment();
        parent::tearDown();
    }

    /**
     * @covers \avatar-proxy.php::serveQQAvatar
     * 测试QQ头像服务 - 有效QQ号
     */
    public function testQQAvatarWithValidQQ(): void
    {
        setGetParams(['type' => 'qq', 'qq' => '12345678']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        // 应返回PNG图片（缓存不存在时返回默认头像）
        $this->assertNotEmpty($output);
        // 验证输出是PNG图片格式
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveQQAvatar
     * 测试QQ头像服务 - 无效QQ号（应返回默认头像）
     */
    public function testQQAvatarWithInvalidQQ(): void
    {
        setGetParams(['type' => 'qq', 'qq' => 'invalid']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveQQAvatar
     * 测试QQ头像服务 - 空QQ号
     */
    public function testQQAvatarWithEmptyQQ(): void
    {
        setGetParams(['type' => 'qq', 'qq' => '']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveQQAvatar
     * 测试QQ头像服务 - QQ号包含特殊字符（SQL注入尝试）
     */
    public function testQQAvatarWithSqlInjectionAttempt(): void
    {
        setGetParams(['type' => 'qq', 'qq' => '123\' OR \'1\'=\'1']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        // 应拒绝无效QQ号，返回默认头像
        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveGravatarAvatar
     * 测试Gravatar头像 - 有效邮箱MD5
     */
    public function testGravatarAvatarWithValidEmail(): void
    {
        setGetParams(['type' => 'gravatar', 'email' => 'abc123']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveGravatarAvatar
     * 测试Gravatar头像 - 空邮箱（返回默认）
     */
    public function testGravatarAvatarWithEmptyEmail(): void
    {
        setGetParams(['type' => 'gravatar', 'email' => '']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveInitialsAvatar
     * 测试首字母头像生成 - 中文用户名
     */
    public function testInitialsAvatarWithChineseName(): void
    {
        setGetParams(['type' => 'initials', 'name' => '张三']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        // GD应成功生成PNG
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($output);
        $this->assertEquals('image/png', $mime);
    }

    /**
     * @covers \avatar-proxy.php::serveInitialsAvatar
     * 测试首字母头像生成 - 英文用户名
     */
    public function testInitialsAvatarWithEnglishName(): void
    {
        setGetParams(['type' => 'initials', 'name' => 'JohnDoe']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveInitialsAvatar
     * 测试首字母头像 - XSS尝试（应安全处理）
     */
    public function testInitialsAvatarWithXssAttempt(): void
    {
        setGetParams(['type' => 'initials', 'name' => '<script>alert(1)</script>']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        // 应成功生成图片，不抛出错误
        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveInitialsAvatar
     * 测试首字母头像 - 特殊Unicode字符
     */
    public function testInitialsAvatarWithSpecialUnicode(): void
    {
        setGetParams(['type' => 'initials', 'name' => '😀Emoji']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $this->assertEquals('image/png', (new finfo(FILEINFO_MIME_TYPE))->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveInitialsAvatar
     * 测试首字母头像 - 空用户名（使用默认'?')
     */
    public function testInitialsAvatarWithEmptyName(): void
    {
        setGetParams(['type' => 'initials', 'name' => '']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $this->assertEquals('image/png', (new finfo(FILEINFO_MIME_TYPE))->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php
     * 测试未指定类型（返回默认头像）
     */
    public function testDefaultType(): void
    {
        setGetParams([]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php
     * 测试无效类型（返回默认头像）
     */
    public function testInvalidType(): void
    {
        setGetParams(['type' => 'invalid_type']);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));
    }

    /**
     * @covers \avatar-proxy.php::serveCachedImage
     * 测试缓存逻辑 - 缓存文件存在
     */
    public function testCachedImageServed(): void
    {
        $testQQ = '99999999';
        $cacheFile = $this->cacheDir . 'qq_' . $testQQ . '.png';

        // 创建测试缓存文件
        if (!file_exists($cacheFile)) {
            $testImg = imagecreatetruecolor(100, 100);
            $color = imagecolorallocate($testImg, 255, 0, 0);
            imagefill($testImg, 0, 0, $color);
            imagepng($testImg, $cacheFile);
            imagedestroy($testImg);
        }

        setGetParams(['type' => 'qq', 'qq' => $testQQ]);

        ob_start();
        include $this->servicePath;
        $output = getOutputContent();
        ob_end_clean();

        $this->assertNotEmpty($output);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->assertEquals('image/png', $finfo->buffer($output));

        // 清理测试缓存
        if (file_exists($cacheFile)) {
            unlink($cacheFile);
        }
    }

    /**
     * @covers \avatar-proxy.php
     * 测试颜色分配一致性（相同名字应返回相同颜色）
     */
    public function testColorConsistency(): void
    {
        $name1 = 'TestUser';
        $name2 = 'TestUser';

        setGetParams(['type' => 'initials', 'name' => $name1]);
        ob_start();
        include $this->servicePath;
        $output1 = getOutputContent();
        ob_end_clean();

        resetTestEnvironment();
        setGetParams(['type' => 'initials', 'name' => $name2]);
        ob_start();
        include $this->servicePath;
        $output2 = getOutputContent();
        ob_end_clean();

        $this->assertEquals($output1, $output2, 'Same name should produce identical avatar');
    }
}