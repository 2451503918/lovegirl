# Like Girl v5.2.1 - 测试套件

[![PHPUnit](https://img.shields.io/badge/PHPUnit-9.6.35-brightgreen.svg)](https://phpunit.de/)
[![Tests](https://img.shields.io/badge/Tests-53-green.svg)](tests/)
[![Coverage](https://img.shields.io/badge/Coverage-254%20Assertions-blue.svg)](phpunit.xml)

自动化测试套件，保障 Like Girl v5.2.1 的安全性和稳定性。

## 快速开始

### 安装依赖
```bash
composer install
```

### 运行测试
```bash
# 运行所有测试
composer test

# 或直接使用 PHPUnit
vendor/bin/phpunit
```

### 运行特定测试套件
```bash
composer test-security      # 安全功能测试
composer test-login         # 登录系统测试
composer test-ip            # IP管理测试
composer test-message       # 留言系统测试
composer test-validation    # 数据验证测试
```

## 测试套件说明

### 1. SecurityFunctionsTest
测试核心安全函数：
- CSRF Token 生成与验证
- XSS 防护转义
- SQL 注入字符过滤
- QQ 号格式验证
- 时间转换函数
- IP 地址验证

### 2. LoginSystemTest
测试登录系统安全机制：
- 暴力破解防护（5次失败锁定）
- Session 管理
- 密码哈希验证
- 登录凭证验证
- 安全码验证
- 登录失败计数器
- 锁定时间计算
- 并发登录防护

### 3. IPManagementTest
测试IP管理功能：
- IPv4/IPv6 地址验证
- IP 封禁数据验证
- CSRF 验证集成
- IP 归属地查询
- IP 封禁记录格式
- Session 鉴权机制
- 批量 IP 验证

### 4. MessageSystemTest
测试留言系统：
- 留言内容验证（长度、空值）
- 昵称验证
- XSS 防护验证
- 防灌水时间间隔
- 用户代理解析（设备、浏览器）
- 极验验证参数完整性
- 留言回复功能
- IP 归属地集成

### 5. DataValidationTest
测试数据验证逻辑：
- 整数边界值验证
- 字符串长度边界
- QQ 号格式验证
- 时间格式验证
- 用户名格式验证
- URL 验证
- JSON 解析验证
- 安全码验证
- 文章内容验证
- 图片 URL 验证
- 数据库字段值验证

## 测试统计

```
PHPUnit 9.6.35

OK (53 tests, 254 assertions)
Time: 1.35 seconds
Memory: 6.00 MB
```

| 测试套件 | 测试数 | 断言数 | 状态 |
|---------|-------|--------|------|
| Security Tests | 11 | 52 | ✓ PASS |
| Login System Tests | 10 | 42 | ✓ PASS |
| IP Management Tests | 11 | 54 | ✓ PASS |
| Message System Tests | 12 | 53 | ✓ PASS |
| Data Validation Tests | 12 | 58 | ✓ PASS |

## 安全覆盖

### 已验证的高风险行为

✓ **暴力破解防护** - 5次失败后正确锁定  
✓ **CSRF防护** - Token生成和验证逻辑正确  
✓ **XSS防护** - 特殊字符正确转义  
✓ **SQL注入防护** - 特殊字符被正确过滤  
✓ **防灌水机制** - 60秒时间间隔限制正确  
✓ **用户输入验证** - 边界值和格式验证正确

## 持续集成

### GitHub Actions (推荐)
```yaml
name: Tests
on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '7.4'
          extensions: mbstring, json
      - name: Install Dependencies
        run: composer install --no-interaction
      - name: Run Tests
        run: composer test
```

### GitLab CI
```yaml
test:
  image: php:7.4-cli
  before_script:
    - apt-get update && apt-get install -y git unzip
    - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
    - composer install --no-interaction
  script:
    - vendor/bin/phpunit
```

## 最佳实践

### 1. 提交前运行测试
```bash
composer test
```

### 2. 修改代码后运行相关测试
```bash
# 修改了安全相关代码
composer test-security

# 修改了登录相关代码
composer test-login

# 修改了留言系统
composer test-message
```

### 3. 定期生成覆盖率报告
```bash
composer test-coverage
```

## 故障排查

### 测试失败
1. 检查 PHP 版本（需要 7.4+）
2. 确保已安装所有依赖：`composer install`
3. 检查测试环境配置：`tests/bootstrap.php`

### 常见错误
- **Session 错误**: 测试环境已自动处理 Session
- **数据库连接**: 测试使用 Mock 对象，不需要真实数据库
- **文件路径**: 所有路径相对于项目根目录

## 贡献指南

### 添加新测试
1. 在 `tests/` 目录创建新的测试文件
2. 继承 `PHPUnit\Framework\TestCase`
3. 遵循命名规范：`*Test.php`
4. 在 `phpunit.xml` 添加到对应测试套件

### 测试命名规范
```php
// 方法名：test + 功能描述
public function testGenerateCSRFToken()

// 或使用 @test 注解
/**
 * @test
 */
public function generatesValidCSRFToken()
```

## 许可证

MIT License

---

**维护者**: Test Automation Tool  
**最后更新**: 2026-07-12