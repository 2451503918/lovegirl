# Like Girl 项目测试文档

## 测试框架
- PHPUnit 9.6.35
- PHP 8.5.6

## 测试结构
```
tests/
├── bootstrap.php           # 测试引导文件
├── Unit/
│   └── FunctionTest.php     # 核心工具函数单元测试
├── Integration/
│   ├── MessageApiTest.php   # 留言API集成测试
│   └── InteractionApiTest.php # 交互API端点测试
└── Security/
    └── LoginSecurityTest.php # 登录系统安全测试
```

## 运行测试

### 运行所有测试
```bash
./vendor/bin/phpunit
```

### 运行特定测试套件
```bash
# 单元测试
./vendor/bin/phpunit --testsuite=Unit

# 集成测试
./vendor/bin/phpunit --testsuite=Integration

# 安全测试
./vendor/bin/phpunit --testsuite=Security
```

### 排除网络依赖测试
```bash
./vendor/bin/phpunit --exclude-group=network
```

### 生成测试覆盖率报告
```bash
./vendor/bin/phpunit --coverage-html coverage/
```

## 测试覆盖详情

### 1. 核心工具函数 (FunctionTest)
- **CSRF保护**: 8个测试用例
  - Token生成、验证、时序攻击防护
- **XSS防护**: 5个测试用例
  - HTML标签、属性注入、引号转义
- **输入验证**: 6个测试用例
  - QQ号格式、特殊字符过滤
- **时间转换**: 6个测试用例
  - 时间格式化逻辑
- **IP地址解析**: 4个测试用例
  - IP验证、本地IP处理、外部API调用

### 2. 登录系统安全 (LoginSecurityTest)
- **暴力破解防护**: 5个测试用例
  - 失败计数、锁定机制、IP隔离
- **密码验证**: 2个测试用例
  - 安全比较、时序攻击防护
- **会话管理**: 4个测试用例
  - 登录状态、session设置
- **CSRF保护**: 3个测试用例
  - POST请求验证

### 3. 留言API (MessageApiTest)
- **输入验证**: 7个测试用例
  - 内容长度、昵称验证、空值处理
- **XSS防护**: 3个测试用例
  - 标签转义、事件处理
- **防灌水**: 2个测试用例
  - 60秒间隔限制
- **极验验证**: 2个测试用例
  - 参数完整性检查
- **边界条件**: 5个测试用例
  - 多字节字符、特殊字符、ID验证

### 4. 交互API (InteractionApiTest)
- **参数验证**: 9个测试用例
  - action、type、id白名单验证
- **SQL注入防护**: 3个测试用例
  - 预处理语句、参数化查询
- **CORS验证**: 3个测试用例
  - Origin白名单、OPTIONS请求
- **API响应**: 6个测试用例
  - 成功/失败响应格式
- **边界条件**: 3个测试用例
  - 参数缺失、类型验证

## 测试统计
- 总测试数: 100
- 总断言数: 164
- 执行时间: ~4秒
- 内存使用: ~6MB

## 风险覆盖矩阵

| 风险类别 | 覆盖范围 | 测试文件 |
|---------|---------|---------|
| CSRF攻击 | 所有POST操作 | FunctionTest, LoginSecurityTest |
| XSS注入 | 用户输入处理 | FunctionTest, MessageApiTest |
| SQL注入 | 数据库查询 | InteractionApiTest |
| 暴力破解 | 登录认证 | LoginSecurityTest |
| 防灌水 | 留言提交 | MessageApiTest |
| 输入验证 | 所有表单 | FunctionTest, MessageApiTest |
| API安全 | 端点验证 | InteractionApiTest |

## CI/CD集成建议
```yaml
# GitHub Actions示例
- name: Run Tests
  run: |
    composer install
    ./vendor/bin/phpunit --testdox --exclude-group=network
```

## 注意事项
1. 某些测试需要数据库连接（实际环境中运行）
2. 网络依赖测试已标记为`@group network`，CI中可排除
3. 密码验证测试耗时较长，已标记为`@large`
4. 时序攻击测试在CI环境中可能需要放宽阈值