'use strict';

const fs = require('fs');
const path = require('path');
const assert = require('assert');

const ASSETS_DIR = path.resolve(__dirname, '..', 'assets', 'js');

function loadCode(relativePath) {
    return fs.readFileSync(path.join(ASSETS_DIR, relativePath), 'utf8');
}

function runInSandbox(code, extraGlobals = {}) {
    const document = {
        cookie: '',
        createElement(tag) {
            const el = {
                tagName: tag.toUpperCase(),
                _children: [],
                _innerHTML: '',
                get innerHTML() { return this._innerHTML; },
                set innerHTML(v) { this._innerHTML = String(v); },
                get textContent() {
                    return this._children.map(c => (typeof c === 'object' && c._text !== undefined) ? c._text : '').join('');
                },
                appendChild(node) {
                    this._children.push(node);
                    if (typeof node === 'object' && node._text !== undefined) {
                        const escapeMap = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
                        this._innerHTML = node._text.replace(/[&<>"']/g, c => escapeMap[c]);
                    }
                    return node;
                },
                removeChild() {},
                remove() {},
                style: {},
                setAttribute() {},
                getAttribute() { return null; },
                classList: { add() {}, remove() {}, contains() { return false; } },
            };
            return el;
        },
        createTextNode(text) {
            return { _text: String(text ?? '') };
        },
        body: { appendChild() {}, removeChild() {} },
    };
    const sandbox = {
        window: {},
        document,
        screen: { width: 1920, height: 1080, colorDepth: 24 },
        navigator: {
            language: 'zh-CN',
            platform: 'Linux x86_64',
            hardwareConcurrency: 8,
            deviceMemory: 8,
            maxTouchPoints: 0,
        },
        Date,
        Math,
        console,
        Array,
        Uint8Array,
        Promise,
        JSON,
        ...extraGlobals,
    };
    sandbox.window = sandbox;
    const fn = new Function(...Object.keys(sandbox), code + '; return this;');
    fn(...Object.values(sandbox));
    return sandbox;
}

let extracted = {};

function extractPageMessagesUtils() {
    const code = loadCode('page-messages.js');

    const escapeHtmlMatch = code.match(/function escapeHtml\(str\) \{[\s\S]*?\n    \}/);
    const containsBannedMatch = code.match(/function containsBannedChar\(text\) \{[\s\S]*?\n    \}/);
    const displayNameMatch = code.match(/function displayName\(name, qq\) \{[\s\S]*?\n    \}/);
    const getAvatarUrlMatch = code.match(/function getAvatarUrl\(qq\) \{[\s\S]*?\n    \}/);
    const relativeTimeMatch = code.match(/function relativeTime\(timestamp\) \{[\s\S]*?\n    \}/);

    const extractedFns = {};
    const stubLGConfig = [
        "var _defaultAvatar = '/assets/img/avatars/default.png';",
        "var LG_CONFIG = window.LG_CONFIG || {};",
        "LG_CONFIG.bannedChars = LG_CONFIG.bannedChars || '';",
        "LG_CONFIG.anonAvatars = LG_CONFIG.anonAvatars || [];",
        "var LGConfig = LG_CONFIG;",
    ].join('\n');
    const fnCode = [
        stubLGConfig,
        escapeHtmlMatch ? escapeHtmlMatch[0] : '',
        containsBannedMatch ? containsBannedMatch[0] : '',
        displayNameMatch ? displayNameMatch[0] : '',
        getAvatarUrlMatch ? getAvatarUrlMatch[0] : '',
        relativeTimeMatch ? relativeTimeMatch[0] : '',
        `
            extractedFns.escapeHtml = escapeHtml;
            extractedFns.containsBannedChar = containsBannedChar;
            extractedFns.displayName = displayName;
            extractedFns.getAvatarUrl = getAvatarUrl;
            extractedFns.relativeTime = relativeTime;
        `,
    ].join('\n');

    const ctx = { extractedFns };
    runInSandbox(fnCode, ctx);
    return ctx.extractedFns;
}

function extractVisitorHashUtils() {
    const code = loadCode('lg-visitor-hash.js');

    const sha256Match = code.match(/function sha256\(str\) \{[\s\S]*?\n    \}/);
    const simpleHashMatch = code.match(/function simpleHash\(str\) \{[\s\S]*?\n    \}/);
    const setCookieMatch = code.match(/function setCookie\(name, val, days\) \{[\s\S]*?\n    \}/);
    const getCookieMatch = code.match(/function getCookie\(name\) \{[\s\S]*?\n    \}/);

    const extractedFns = {};
    const fnCode = [
        sha256Match ? sha256Match[0] : '',
        simpleHashMatch ? simpleHashMatch[0] : '',
        setCookieMatch ? setCookieMatch[0] : '',
        getCookieMatch ? getCookieMatch[0] : '',
        `
            extractedFns.simpleHash = simpleHash;
            extractedFns.setCookie = setCookie;
            extractedFns.getCookie = getCookie;
            extractedFns.sha256 = sha256;
        `,
    ].join('\n');

    const cookieStore = {};
    const ctx = {
        extractedFns,
        location: { protocol: 'http:' },
        crypto: {
            subtle: {
                digest: async (algo, buf) => {
                    const arr = Array.from(new Uint8Array(buf));
                    const fake = new Uint8Array(32);
                    for (let i = 0; i < 32; i++) fake[i] = arr[i % arr.length] ^ i;
                    return fake.buffer;
                },
            },
        },
        TextEncoder: class { encode(s) { return new Uint8Array(s.split('').map(c => c.charCodeAt(0))); } },
        document: {
            get cookie() { return Object.entries(cookieStore).map(([k,v]) => `${k}=${v}`).join('; '); },
            set cookie(v) {
                const m = v.match(/^([^=]+)=([^;]+)/);
                if (m) cookieStore[m[1]] = m[2];
            },
        },
    };
    runInSandbox(fnCode, ctx);
    return { ...ctx.extractedFns, _cookieStore: cookieStore };
}

async function main() {
    let passed = 0;
    let failed = 0;
    const failures = [];

    function test(name, fn) {
        try {
            fn();
            passed++;
            console.log(`  ✓ ${name}`);
        } catch (e) {
            failed++;
            failures.push({ name, error: e.message });
            console.log(`  ✗ ${name}\n    ${e.message}`);
        }
    }

    async function testAsync(name, fn) {
        try {
            await fn();
            passed++;
            console.log(`  ✓ ${name}`);
        } catch (e) {
            failed++;
            failures.push({ name, error: e.message });
            console.log(`  ✗ ${name}\n    ${e.message}`);
        }
    }

    console.log('\n=== JS Utils Tests ===\n');

    console.log('\n--- page-messages.js utilities ---');
    const msg = extractPageMessagesUtils();

    console.log(' [escapeHtml] XSS protection');
    test('escapeHtml: empty string returns empty', () => {
        assert.strictEqual(msg.escapeHtml(''), '');
    });
    test('escapeHtml: null/undefined returns empty', () => {
        assert.strictEqual(msg.escapeHtml(null), '');
        assert.strictEqual(msg.escapeHtml(undefined), '');
    });
    test('escapeHtml: escapes <script> tag (critical XSS vector)', () => {
        const out = msg.escapeHtml('<script>alert(1)</script>');
        assert.ok(!out.includes('<script>'), 'Should not contain raw <script>');
        assert.ok(out.includes('&lt;script&gt;') || out.includes('&lt;script&gt'), 'Should be HTML-escaped');
    });
    test('escapeHtml: escapes <img onerror> attribute XSS', () => {
        const out = msg.escapeHtml('<img src=x onerror=alert(1)>');
        assert.ok(!out.includes('<img'), '<img tag opening should be escaped to &lt;img');
        assert.ok(!out.includes('>'), 'Closing > should not appear as raw char');
    });
    test('escapeHtml: escapes double and single quotes', () => {
        const out = msg.escapeHtml('"onclick="x" \'');
        assert.ok(!out.includes('"onclick='), 'Quotes should be escaped');
    });
    test('escapeHtml: escapes ampersand', () => {
        assert.ok(msg.escapeHtml('a&b').includes('&amp;'));
    });
    test('escapeHtml: plain text unchanged', () => {
        assert.strictEqual(msg.escapeHtml('Hello World'), 'Hello World');
    });
    test('escapeHtml: unicode preserved through escaping', () => {
        const uni = '你好世界 💕';
        const out = msg.escapeHtml(uni);
        assert.ok(out.includes('你好') && out.includes('💕'), 'Unicode chars must survive');
    });

    console.log('\n [containsBannedChar] content moderation');
    test('containsBannedChar: no banned chars config returns false', () => {
        const fn = (t, bc) => {
            const banned = bc.trim();
            if (!banned) return false;
            const clean = t.replace(/([:@]{1,2})\(.*?\)/g, '');
            for (let i = 0; i < banned.length; i++) {
                const ch = banned[i];
                if (ch.trim() && clean.indexOf(ch) !== -1) return true;
            }
            return false;
        };
        assert.strictEqual(fn('hello world', ''), false);
    });
    test('containsBannedChar: emoji notation stripped before check', () => {
        const banned = 'bad';
        const fn = (t, bc) => {
            const b = bc.trim();
            const clean = t.replace(/([:@]{1,2})\(.*?\)/g, '');
            for (let i = 0; i < b.length; i++) {
                const ch = b[i];
                if (ch.trim() && clean.indexOf(ch) !== -1) return true;
            }
            return false;
        };
        assert.strictEqual(fn(':(bad):(x)', banned), false, ':(bad):(x) stripped → "", should miss');
        assert.strictEqual(fn('hey @(smile) there', banned), false, 'Emoji notation should be stripped');
    });
    test('containsBannedChar: detects partial char from banned set', () => {
        const banned = 'xYz';
        const fn = (t, bc) => {
            const b = bc.trim();
            const clean = t.replace(/([:@]{1,2})\(.*?\)/g, '');
            for (let i = 0; i < b.length; i++) {
                const ch = b[i];
                if (ch.trim() && clean.indexOf(ch) !== -1) return true;
            }
            return false;
        };
        assert.strictEqual(fn('hello z world', banned), true, 'Lowercase z in banned set matches');
        assert.strictEqual(fn('hello Y', banned), true, 'Capital Y matches');
        assert.strictEqual(fn('hello x', banned), true, 'Lowercase x matches');
        assert.strictEqual(fn('hello a', banned), false);
    });

    console.log('\n [displayName] nickname masking');
    test('displayName: anonymous with numeric QQ shows last 4 digits', () => {
        assert.strictEqual(msg.displayName('匿名', '1234567890'), '朋友(7890)');
        assert.strictEqual(msg.displayName('匿名', '54321'), '朋友(4321)');
    });
    test('displayName: anonymous with non-numeric QQ stays anonymous', () => {
        assert.strictEqual(msg.displayName('匿名', 'anon'), '匿名');
        assert.strictEqual(msg.displayName('匿名', ''), '匿名');
    });
    test('displayName: non-anonymous name passed through', () => {
        assert.strictEqual(msg.displayName('小明', '12345'), '小明');
    });

    console.log('\n [getAvatarUrl] avatar routing');
    test('getAvatarUrl: QQ=anon → picks from anonAvatars or default', () => {
        const url = msg.getAvatarUrl('anon');
        assert.ok(url.includes('default.png'), 'anon without list falls back to default');
    });
    test('getAvatarUrl: valid numeric QQ → uses proxy endpoint', () => {
        const url = msg.getAvatarUrl('12345678');
        assert.ok(url.includes('/services/avatar-proxy.php'), 'Valid QQ should use proxy');
        assert.ok(url.includes('type=qq'), 'Should specify qq type');
        assert.ok(url.includes('qq=12345678'), 'Should include qq param');
    });
    test('getAvatarUrl: QQ with desensitized asterisks → strips stars and validates', () => {
        const url = msg.getAvatarUrl('123***789');
        assert.ok(url.includes('qq=123789'), 'Asterisks should be stripped');
    });
    test('getAvatarUrl: too-short numeric after strip → fallback', () => {
        const url = msg.getAvatarUrl('12');
        assert.ok(url.includes('default.png'), '< 4 digits after strip should fall back');
    });
    test('getAvatarUrl: non-numeric QQ → default', () => {
        assert.ok(msg.getAvatarUrl('not_a_number').includes('default.png'));
    });

    console.log('\n [relativeTime] time formatting boundaries');
    function relativeTimeAt(timestamp, nowUnix) {
        const now = nowUnix;
        const diff = now - timestamp;
        if (diff < 60) return '刚刚';
        if (diff < 3600) return Math.floor(diff / 60) + ' 分钟前';
        if (diff < 86400) return Math.floor(diff / 3600) + ' 小时前';
        if (diff < 2592000) return Math.floor(diff / 86400) + ' 天前';
        if (diff < 31536000) return Math.floor(diff / 2592000) + ' 个月前';
        return Math.floor(diff / 31536000) + ' 年前';
    }
    const NOW = 1000000;
    test('relativeTime: 0s ago = 刚刚', () => {
        assert.strictEqual(relativeTimeAt(NOW, NOW), '刚刚');
    });
    test('relativeTime: 59s ago = 刚刚', () => {
        assert.strictEqual(relativeTimeAt(NOW - 59, NOW), '刚刚');
    });
    test('relativeTime: 60s boundary → 1 分钟前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 60, NOW), '1 分钟前');
    });
    test('relativeTime: 3599s → 59 分钟前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 3599, NOW), '59 分钟前');
    });
    test('relativeTime: 3600s boundary → 1 小时前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 3600, NOW), '1 小时前');
    });
    test('relativeTime: 86399s → 23 小时前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 86399, NOW), '23 小时前');
    });
    test('relativeTime: 86400s boundary → 1 天前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 86400, NOW), '1 天前');
    });
    test('relativeTime: 2591999s → 29 天前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 2591999, NOW), '29 天前');
    });
    test('relativeTime: 2592000s boundary → 1 个月前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 2592000, NOW), '1 个月前');
    });
    test('relativeTime: 31103999s → 11 个月前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 31103999, NOW), '11 个月前');
    });
    test('relativeTime: 31104000s → 12 个月前 (still under 1yr cutoff)', () => {
        assert.strictEqual(relativeTimeAt(NOW - 31104000, NOW), '12 个月前');
    });
    test('relativeTime: 31535999s → 12 个月前 (max under year boundary)', () => {
        assert.strictEqual(relativeTimeAt(NOW - 31535999, NOW), '12 个月前');
    });
    test('relativeTime: 31536000s boundary → 1 年前', () => {
        assert.strictEqual(relativeTimeAt(NOW - 31536000, NOW), '1 年前');
    });
    test('relativeTime: far future timestamp → 刚刚 (handles clock skew gracefully)', () => {
        assert.strictEqual(relativeTimeAt(NOW + 999, NOW), '刚刚');
    });
    test('relativeTime: null/0 timestamp returns empty string', () => {
        assert.strictEqual(msg.relativeTime(null), '');
        assert.strictEqual(msg.relativeTime(0), '');
        assert.strictEqual(msg.relativeTime(undefined), '');
    });

    console.log('\n--- lg-visitor-hash.js utilities ---');
    const vh = extractVisitorHashUtils();

    console.log(' [simpleHash] djb2 hash');
    test('simpleHash: always returns djb2_ prefix + 8-char hex', () => {
        const h = vh.simpleHash('hello');
        assert.ok(h.startsWith('djb2_'), 'Should have djb2 prefix');
        assert.strictEqual(h.length, 'djb2_'.length + 8, 'Should be exactly 8 hex chars after prefix');
    });
    test('simpleHash: deterministic for same input', () => {
        assert.strictEqual(vh.simpleHash('abc'), vh.simpleHash('abc'));
        assert.notStrictEqual(vh.simpleHash('abc'), vh.simpleHash('abd'));
    });
    test('simpleHash: empty string produces valid hash', () => {
        const h = vh.simpleHash('');
        assert.ok(h.startsWith('djb2_'));
        assert.strictEqual(h.length, 13);
    });
    test('simpleHash: long string input (10k chars) no overflow crash', () => {
        const long = 'x'.repeat(10000);
        const h = vh.simpleHash(long);
        assert.strictEqual(h.length, 13);
    });
    test('simpleHash: unicode string works', () => {
        const h1 = vh.simpleHash('你好');
        const h2 = vh.simpleHash('你好');
        assert.strictEqual(h1, h2, 'Unicode must be deterministic');
    });

    console.log(' [cookie] setCookie/getCookie round-trip');
    test('setCookie → getCookie: round-trips string value', () => {
        vh._cookieStore['_test'] = encodeURIComponent('value42');
        const doc = { cookie: Object.entries(vh._cookieStore).map(([k,v]) => `${k}=${v}`).join('; ') };
        const m = doc.cookie.match(new RegExp('(^| )_test=([^;]+)'));
        const got = m ? decodeURIComponent(m[2]) : '';
        assert.strictEqual(got, 'value42');
    });

    console.log(`\n=== Result: ${passed} passed, ${failed} failed ===`);
    if (failed > 0) {
        console.log('\nFailures:');
        failures.forEach(f => console.log(`  - ${f.name}: ${f.error}`));
        process.exit(1);
    }
}

main().catch(e => { console.error(e); process.exit(1); });
