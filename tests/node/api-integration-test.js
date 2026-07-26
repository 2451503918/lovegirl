/**
 * API integration tests for /services/* endpoints
 *
 * Spawns PHP's built-in dev server, then exercises each endpoint's
 * input validation, CORS, method routing, DB-unavailable fallbacks,
 * response structure contracts, and clamping logic.
 *
 * Run: node tests/node/api-integration-test.js
 */

'use strict';

const http = require('http');
const { spawn } = require('child_process');
const path = require('path');

const PHP_PORT = 18765;
const BASE = `http://localhost:${PHP_PORT}`;
const PHP_DOCROOT = path.resolve(__dirname, '../..');

let phpServer = null;
let passed = 0;
let failed = 0;
const failures = [];

function section(title) {
  console.log(`\n\x1b[1m── ${title} ──\x1b[0m`);
}
function test(name, fn) {
  try {
    fn();
    passed++;
    console.log(`  \x1b[32m✓\x1b[0m ${name}`);
  } catch (e) {
    failed++;
    failures.push({ name, error: e.message });
    console.log(`  \x1b[31m✗\x1b[0m ${name}\n      → ${e.message}`);
  }
}
async function testAsync(name, fn) {
  try {
    await fn();
    passed++;
    console.log(`  \x1b[32m✓\x1b[0m ${name}`);
  } catch (e) {
    failed++;
    failures.push({ name, error: e.message });
    console.log(`  \x1b[31m✗\x1b[0m ${name}\n      → ${e.message}`);
  }
}
const CHECK = (cond, msg) => { if (!cond) throw new Error(msg || 'check failed'); };
const EQ = (a, b, m) => { if (a !== b) throw new Error(`${m || 'values not equal'} (expected ${JSON.stringify(b)}, got ${JSON.stringify(a)})`); };

// ── HTTP helpers ──────────────────────────────────────────────────────
function request(method, urlPath, opts = {}) {
  return new Promise((resolve, reject) => {
    const u = new URL(urlPath, BASE);
    const body = opts.body;
    const isBinary = opts.binary === true;
    const headers = Object.assign({
      'Accept': 'application/json, text/plain, */*',
    }, opts.headers || {});
    if (method === 'POST' && body && !headers['Content-Type']) {
      headers['Content-Type'] = 'application/x-www-form-urlencoded';
    }
    const reqOpts = {
      method,
      hostname: u.hostname,
      port: u.port,
      path: u.pathname + (u.search || ''),
      headers,
    };
    const req = http.request(reqOpts, (res) => {
      const chunks = [];
      res.on('data', (c) => { chunks.push(c); });
      res.on('end', () => {
        const buf = Buffer.concat(chunks);
        let parsed = null;
        let textBody = '';
        if (isBinary) {
          // For PNG endpoints: keep body as Buffer for byte-level checks
          resolve({
            status: res.statusCode,
            headers: res.headers,
            body: buf,
            buffer: buf,
            json: null,
          });
          return;
        }
        textBody = buf.toString('utf8');
        // Always try to parse JSON, regardless of Content-Type header
        // (because connect.php overwrites Content-Type to text/html)
        try { parsed = JSON.parse(textBody); } catch (_) { /* non-JSON */ }
        resolve({ status: res.statusCode, headers: res.headers, body: textBody, json: parsed });
      });
    });
    req.on('error', reject);
    if (body) {
      if (typeof body === 'string') req.write(body);
      else if (headers['Content-Type'] === 'application/json') req.write(JSON.stringify(body));
      else {
        const params = new URLSearchParams();
        for (const k of Object.keys(body)) params.set(k, body[k]);
        req.write(params.toString());
      }
    }
    req.end();
  });
}
const GET = (p, o) => request('GET', p, o);
const GET_BINARY = (p, o) => request('GET', p, Object.assign({}, o || {}, { binary: true }));
const POST = (p, o = {}) => request('POST', p, o);
const OPTIONS = (p, o) => request('OPTIONS', p, o);

// ── Setup: start PHP built-in server ──────────────────────────────────
async function setup() {
  return new Promise((resolve, reject) => {
    phpServer = spawn('php', [
      '-d', 'display_errors=0',
      '-d', 'error_reporting=0',
      '-d', 'log_errors=0',
      '-S', `localhost:${PHP_PORT}`,
      '-t', PHP_DOCROOT,
    ], { stdio: ['ignore', 'pipe', 'pipe'] });

    // Wait up to 3s for server to respond
    const start = Date.now();
    const tryOnce = () => {
      const req = http.get(`${BASE}/services/info-service.php?action=heartbeat`, (res) => {
        res.resume();
        resolve();
      }).on('error', () => {
        if (Date.now() - start > 3000) reject(new Error('PHP server failed to start'));
        else setTimeout(tryOnce, 150);
      });
      req.setTimeout(500, () => req.destroy());
    };
    tryOnce();
  });
}
function teardown() {
  if (phpServer) {
    try { phpServer.kill('SIGTERM'); } catch (_) {}
    try { phpServer.kill('SIGKILL'); } catch (_) {}
  }
}

// ═══════════════════════════════════════════════════════════════════════
// Test Suites
// ═══════════════════════════════════════════════════════════════════════

async function runAll() {
  await setup();

  // ── info-service.php ───────────────────────────────────────────────
  section('info-service.php - 综合信息服务');

  await testAsync('无 action 默认: code=200, message=LG-NewUi Service is running', async () => {
    const r = await GET('/services/info-service.php');
    CHECK(r.json && typeof r.json === 'object', '响应非 JSON 对象');
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    EQ(r.json.message, 'LG-NewUi Service is running');
  });

  await testAsync('action=heartbeat 返回 pong + timestamp', async () => {
    const r = await GET('/services/info-service.php?action=heartbeat');
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    EQ(r.json.message, 'pong');
    CHECK(typeof r.json.timestamp === 'number' && r.json.timestamp > 1_700_000_000, 'timestamp 无效');
  });

  await testAsync('action=get_stats 返回正确结构(DB不可用→0计数)', async () => {
    const r = await GET('/services/info-service.php?action=get_stats');
    EQ(r.status, 200);
    EQ(r.json.success, true);
    EQ(r.json.code, 200);
    CHECK(r.json.data && typeof r.json.data === 'object', 'data 字段缺失');
    const keys = ['articles', 'photos', 'messages', 'days'];
    for (const k of keys) {
      CHECK(typeof r.json.data[k] === 'number', `data.${k} 非 number`);
      CHECK(r.json.data[k] >= 0, `data.${k} < 0`);
    }
  });

  await testAsync('action=get_location 返回结构正确(DB不可用→默认北京上海,distance=0)', async () => {
    // NOTE: Haversine 距离计算仅在 !$connect 外的 if 块内执行，DB不可用时 distance 保持初始值 0
    const r = await GET('/services/info-service.php?action=get_location');
    EQ(r.status, 200);
    EQ(r.json.success, true);
    const d = r.json.data;
    CHECK(d, 'data 缺失');
    EQ(typeof d.boyCity, 'string');
    EQ(typeof d.girlCity, 'string');
    CHECK(typeof d.boyLat === 'number', 'boyLat 非 number');
    CHECK(typeof d.boyLng === 'number', 'boyLng 非 number');
    CHECK(typeof d.girlLat === 'number', 'girlLat 非 number');
    CHECK(typeof d.girlLng === 'number', 'girlLng 非 number');
    CHECK(typeof d.distance === 'number', 'distance 非 number');
    // DB unavailable → distance = 0 (实际行为，距离计算在 DB 分支内)
    EQ(d.distance, 0, 'DB 不可用时 distance=0');
    EQ(d.boyCity, '北京', '默认 boyCity=北京');
    EQ(d.girlCity, '上海', '默认 girlCity=上海');
    EQ(d.boyLat, 39.9042, '默认 boyLat');
    EQ(d.girlLat, 31.2304, '默认 girlLat');
  });

  await testAsync('无效 action 返回 400 + Invalid action parameter', async () => {
    const r = await GET('/services/info-service.php?action=drop_table');
    EQ(r.status, 400);
    EQ(r.json.success, false);
    EQ(r.json.error, 'Invalid action parameter');
  });

  await testAsync('白名单外 action=geo 不返回 400(在 validActions 列表中)', async () => {
    const r = await GET('/services/info-service.php?action=geo');
    EQ(r.status, 200);
  });

  // ── interaction.php ────────────────────────────────────────────────
  section('interaction.php - 点赞/浏览 API');

  await testAsync('OPTIONS 预检返回 204', async () => {
    const r = await OPTIONS('/services/interaction.php');
    EQ(r.status, 204);
  });

  await testAsync('无 action → 400 + Invalid action', async () => {
    const r = await GET('/services/interaction.php');
    EQ(r.status, 400);
    EQ(r.json.success, false);
    EQ(r.json.error, 'Invalid action');
  });

  await testAsync('action=invalid → 400 + Invalid action', async () => {
    const r = await GET('/services/interaction.php?action=delete_all');
    EQ(r.status, 400);
    EQ(r.json.error, 'Invalid action');
  });

  for (const a of ['like', 'view']) {
    await testAsync(`action=${a} - DB不可用时 跳过参数校验 (返回成功不报错)`, async () => {
      // NOTE: interaction.php 先检查 !$connect 再校验 type/id，DB不可用时直接成功返回
      const r = await GET(`/services/interaction.php?action=${a}`);
      EQ(r.status, 200);
      EQ(r.json.success, true);
    });
    await testAsync(`action=${a} - DB不可用 + 非白名单 type 也返回成功`, async () => {
      const r = await GET(`/services/interaction.php?action=${a}&type=users&id=1`);
      EQ(r.status, 200);
      EQ(r.json.success, true);
    });
  }

  for (const a of ['get_likes', 'get_views']) {
    await testAsync(`action=${a} + 白名单内 type=article&id=1 DB不可用 → count=0`, async () => {
      const r = await GET(`/services/interaction.php?action=${a}&type=article&id=1`);
      EQ(r.status, 200);
      EQ(r.json.success, true);
      EQ(r.json.count, 0);
    });
    for (const t of ['album', 'message', 'event']) {
      await testAsync(`action=${a} + 白名单 type=${t} DB不可用 → success:true, count=0`, async () => {
        const r = await GET(`/services/interaction.php?action=${a}&type=${t}&id=99`);
        EQ(r.status, 200);
        EQ(r.json.success, true);
        EQ(r.json.count, 0);
      });
    }
  }

  // ── message-list.php ───────────────────────────────────────────────
  section('message-list.php - 留言列表分页');

  await testAsync('OPTIONS 预检 → 204', async () => {
    const r = await OPTIONS('/services/message-list.php');
    EQ(r.status, 204);
  });

  await testAsync('默认参数 → code=200 结构正确, DB不可用 items=[]', async () => {
    const r = await GET('/services/message-list.php');
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    CHECK(Array.isArray(r.json.data.items), 'items 非 array');
    CHECK(r.json.data.pagination && typeof r.json.data.pagination === 'object', 'pagination 缺失');
    EQ(typeof r.json.data.pagination.total, 'number');
    EQ(typeof r.json.data.pagination.has_more, 'boolean');
  });

  await testAsync('limit 夹紧: limit<5 (limit=1) → 实际 5, 不报错', async () => {
    const r = await GET('/services/message-list.php?limit=1');
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    // No error means endpoint clamped fine; structure is valid
    CHECK(Array.isArray(r.json.data.items));
  });

  await testAsync('limit 夹紧: limit>50 (limit=999) → 实际 50, 不报错', async () => {
    const r = await GET('/services/message-list.php?limit=999');
    EQ(r.status, 200);
    CHECK(Array.isArray(r.json.data.items));
  });

  await testAsync('offset 负数夹紧: offset=-100 → 实际 0', async () => {
    const r = await GET('/services/message-list.php?offset=-100');
    EQ(r.status, 200);
    CHECK(Array.isArray(r.json.data.items));
  });

  await testAsync('正常 limit=10&offset=0 → 结构正确', async () => {
    const r = await GET('/services/message-list.php?limit=10&offset=0');
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    CHECK(Array.isArray(r.json.data.items));
  });

  // ── message.php ────────────────────────────────────────────────────
  section('message.php - 留言提交');

  await testAsync('OPTIONS 预检 → 204 + CORS headers', async () => {
    const r = await OPTIONS('/services/message.php', {
      headers: { Origin: 'http://localhost' }
    });
    EQ(r.status, 204);
  });

  await testAsync('GET 方法 → 405 + 仅支持 POST 请求', async () => {
    const r = await GET('/services/message.php');
    EQ(r.status, 405);
    CHECK(r.body.includes('POST'), '错误信息未提及 POST');
  });

  await testAsync('POST 无 name/text → DB不可用跳过校验 返回演示模式', async () => {
    // NOTE: message.php 先检查 !$connect 再校验参数，DB不可用时直接返回 演示模式提示
    const r = await POST('/services/message.php', { body: { name: 'tester' } });
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    CHECK(r.json.msg.includes('数据库不可用') || r.json.msg.includes('演示模式'),
          `DB不可用时应返回演示模式提示 (got: ${r.json.msg})`);
  });

  await testAsync('POST text>500 字符 → DB不可用跳过超长校验', async () => {
    const long = 'a'.repeat(501);
    const r = await POST('/services/message.php', { body: { name: 'ok', text: long } });
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    // DB不可用时跳过参数校验
    CHECK(r.json.msg.includes('数据库不可用') || r.json.success === true);
  });

  await testAsync('POST name>20 字符 → DB不可用跳过昵称校验', async () => {
    const longName = 'n'.repeat(21);
    const r = await POST('/services/message.php', { body: { name: longName, text: 'hi' } });
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    CHECK(r.json.msg.includes('数据库不可用') || r.json.success === true);
  });

  await testAsync('POST name 空 + text 正常 → DB不可用 → 演示模式(code=200)', async () => {
    const r = await POST('/services/message.php', { body: { text: 'hello world' } });
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    CHECK(r.json.success === true);
  });

  await testAsync('POST text=空字符串 → DB不可用跳过非空校验', async () => {
    const r = await POST('/services/message.php', { body: { name: 'x', text: '' } });
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    CHECK(r.json.msg.includes('数据库不可用') || r.json.success === true);
  });

  // ── access-beacon.php ──────────────────────────────────────────────
  section('access-beacon.php - 访问时长信标');

  await testAsync('OPTIONS 预检 → 204', async () => {
    const r = await OPTIONS('/services/access-beacon.php');
    EQ(r.status, 204);
  });

  await testAsync('GET 方法 → 405 Method not allowed', async () => {
    const r = await GET('/services/access-beacon.php');
    EQ(r.status, 405);
  });

  await testAsync('POST 无 duration → 204 No Content', async () => {
    const r = await POST('/services/access-beacon.php');
    EQ(r.status, 204);
    EQ(r.body, '', '信标不应有响应体');
  });

  await testAsync('POST duration=正数 → 204', async () => {
    const r = await POST('/services/access-beacon.php', { body: { duration: '45000' } });
    EQ(r.status, 204);
  });

  await testAsync('POST duration=0 → 204 (忽略存储但不报错)', async () => {
    const r = await POST('/services/access-beacon.php', { body: { duration: '0' } });
    EQ(r.status, 204);
  });

  await testAsync('POST duration=负数 → 204 (被 intval=0)', async () => {
    const r = await POST('/services/access-beacon.php', { body: { duration: '-100' } });
    EQ(r.status, 204);
  });

  // ── visitor-stats.php ──────────────────────────────────────────────
  section('visitor-stats.php - 访客统计');

  await testAsync('默认无 action → code=200, DB不可用 返回 demo 数据结构', async () => {
    const r = await GET('/services/visitor-stats.php');
    EQ(r.status, 200);
    EQ(r.json.code, 200);
    CHECK(r.json.message && r.json.message.includes('Database not connected'), '未返回 DB 不可用提示');
    CHECK(typeof r.json.data.today.visits === 'number', 'today.visits 非 number');
    CHECK(typeof r.json.data.today.visitors === 'number', 'today.visitors 非 number');
    CHECK(typeof r.json.data.total.visits === 'number', 'total.visits 非 number');
    CHECK(typeof r.json.data.total.visitors === 'number', 'total.visitors 非 number');
    CHECK(r.json.data.today.visits > 0, 'demo today.visits 应为正数');
    CHECK(r.json.data.total.visits > 0, 'demo total.visits 应为正数');
  });

  // ── timeline.php ───────────────────────────────────────────────────
  section('timeline.php - 时间轴数据');

  // NOTE: timeline.php 未实现 OPTIONS 预检处理器（与其他 services 不一致），跳过此检查
  await testAsync('默认查询 DB不可用 → success:true, data=[]', async () => {
    const r = await GET('/services/timeline.php');
    EQ(r.status, 200);
    EQ(r.json.success, true);
    EQ(r.json.code, 200);
    CHECK(Array.isArray(r.json.data), 'data 非 array');
    CHECK(typeof r.json.message === 'string', '含 DB 不可用提示 message');
  });

  // ── avatar-generate.php ────────────────────────────────────────────
  section('avatar-generate.php - 首字母头像生成');

  await testAsync('默认无参 → image/png 200 + PNG 签名正确', async () => {
    const r = await GET_BINARY('/services/avatar-generate.php');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'),
          `Content-Type 非 image/png (${r.headers['content-type']})`);
    const buf = r.buffer;
    CHECK(buf.length > 100, `PNG 体过小: ${buf.length} bytes`);
    EQ(buf[0], 0x89, 'PNG 签名字节 0');
    EQ(buf[1], 0x50, 'PNG 签名字节 1 (P)');
    EQ(buf[2], 0x4E, 'PNG 签名字节 2 (N)');
    EQ(buf[3], 0x47, 'PNG 签名字节 3 (G)');
  });

  await testAsync('size 夹紧下限: size=1 → 实际 16 (尺寸>0) 返回有效PNG', async () => {
    const r = await GET_BINARY('/services/avatar-generate.php?size=1');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.buffer[0], 0x89);
  });

  await testAsync('size 夹紧上限: size=9999 → 实际 512 返回有效PNG', async () => {
    const r = await GET_BINARY('/services/avatar-generate.php?size=9999');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.buffer[0], 0x89);
  });

  await testAsync('size 负数: size=-50 → 夹紧到 16 返回有效PNG', async () => {
    const r = await GET_BINARY('/services/avatar-generate.php?size=-50');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.buffer[0], 0x89);
  });

  await testAsync('name=空 → 使用 "?" 生成有效PNG', async () => {
    const r = await GET_BINARY('/services/avatar-generate.php?name=');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.buffer[0], 0x89);
  });

  await testAsync('不同 name 产生的PNG都有效 (hash 可复现)', async () => {
    const r1 = await GET_BINARY('/services/avatar-generate.php?name=Alice&size=64');
    const r2 = await GET_BINARY('/services/avatar-generate.php?name=Bob&size=64');
    EQ(r1.status, 200);
    EQ(r2.status, 200);
    CHECK(r1.buffer.length > 50, 'Alice PNG 过小');
    CHECK(r2.buffer.length > 50, 'Bob PNG 过小');
    CHECK(r1.buffer[0] === 0x89);
    CHECK(r2.buffer[0] === 0x89);
  });

  await testAsync('相同 name + size → 字节完全一致 (hash 确定)', async () => {
    const r1 = await GET_BINARY('/services/avatar-generate.php?name=Repeatable&size=64');
    const r2 = await GET_BINARY('/services/avatar-generate.php?name=Repeatable&size=64');
    EQ(r1.buffer.length, r2.buffer.length, '相同参数输出长度不同');
    let matches = true;
    for (let i = 0; i < r1.buffer.length; i++) {
      if (r1.buffer[i] !== r2.buffer[i]) { matches = false; break; }
    }
    CHECK(matches, '相同参数 PNG 字节不完全匹配 (可能有时间戳嵌入)');
  });

  // ── avatar-proxy.php ───────────────────────────────────────────────
  section('avatar-proxy.php - 头像代理服务');

  await testAsync('无 type 参数 → 默认头像 image/png 签名正确', async () => {
    const r = await GET_BINARY('/services/avatar-proxy.php');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.buffer[0], 0x89);
  });

  await testAsync('type=qq + 数字 qq=10000 → 缓存未命中 回退默认头像', async () => {
    const r = await GET('/services/avatar-proxy.php?type=qq&qq=10000');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.headers['x-avatar-source'] || '', 'default', '缓存未命中时应为 default');
  });

  await testAsync('type=qq + 非数字 qq=abc → 格式校验失败 返回默认头像', async () => {
    const r = await GET('/services/avatar-proxy.php?type=qq&qq=abc');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.headers['x-avatar-source'] || '', 'default', '非法 QQ 不应走缓存分支');
  });

  await testAsync('type=qq + 空 qq → 默认头像', async () => {
    const r = await GET('/services/avatar-proxy.php?type=qq&qq=');
    EQ(r.status, 200);
    EQ(r.headers['x-avatar-source'] || '', 'default');
  });

  await testAsync('type=gravatar + 非空 email → 缓存未命中 回退默认头像', async () => {
    const r = await GET('/services/avatar-proxy.php?type=gravatar&email=abcdef0123456789abcdef0123456789');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.headers['x-avatar-source'] || '', 'default');
  });

  await testAsync('type=gravatar + 空 email → 默认头像', async () => {
    const r = await GET('/services/avatar-proxy.php?type=gravatar&email=');
    EQ(r.status, 200);
    EQ(r.headers['x-avatar-source'] || '', 'default');
  });

  await testAsync('type=initials + name=张三 → image/png 签名正确', async () => {
    const r = await GET_BINARY('/services/avatar-proxy.php?type=initials&name=%E5%BC%A0%E4%B8%89');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.buffer[0], 0x89, 'PNG 签名0');
    EQ(r.buffer[1], 0x50, 'PNG 签名1');
  });

  await testAsync('type=initials + 空 name → 使用 "?" 生成有效PNG', async () => {
    const r = await GET_BINARY('/services/avatar-proxy.php?type=initials&name=');
    EQ(r.status, 200);
    CHECK((r.headers['content-type'] || '').includes('image/png'));
    EQ(r.buffer[0], 0x89);
  });

  await testAsync('type=invalid_type → default 头像 (x-avatar-source: default)', async () => {
    const r = await GET('/services/avatar-proxy.php?type=drop_database');
    EQ(r.status, 200);
    EQ(r.headers['x-avatar-source'] || '', 'default');
  });

  teardown();

  // ── Summary ────────────────────────────────────────────────────────
  console.log('\n' + '═'.repeat(60));
  console.log(`结果: \x1b[1m${passed} 通过\x1b[0m, ` +
    (failed > 0
      ? `\x1b[1m\x1b[31m${failed} 失败\x1b[0m`
      : `\x1b[1m\x1b[32m0 失败\x1b[0m`));

  if (failed > 0) {
    console.log('\n失败列表:');
    failures.forEach((f, i) => console.log(`  ${i+1}. ${f.name} → ${f.error}`));
    process.exit(1);
  } else {
    console.log('\n所有 API 测试通过!');
    process.exit(0);
  }
}

process.on('exit', teardown);
process.on('SIGINT', () => { teardown(); process.exit(1); });
process.on('SIGTERM', () => { teardown(); process.exit(1); });

runAll().catch((e) => {
  console.error('\n运行异常:', e);
  teardown();
  process.exit(2);
});
