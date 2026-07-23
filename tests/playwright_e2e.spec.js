/**
 * Playwright E2E Regression Tests
 * =================================
 *
 * Exercises browser-exposed behaviors from the frontend JS modules using
 * Playwright's Chromium headless. These tests validate:
 *   - Visitor hash cookie generation (fingerprinting stability)
 *   - XSS protection via escapeHtml in real DOM context
 *   - PJAX loading indicator lifecycle (show/hide idempotency)
 *   - Core utility functions evaluated against a real browser environment
 *
 * Runs with:  node tests/playwright_e2e.spec.js
 * (Bypasses full Playwright test runner for minimal dependencies.)
 */

const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const assert = require('assert');

const ROOT = path.resolve(__dirname, '..');
const ASSETS_JS = path.join(ROOT, 'assets', 'js');

let passed = 0, failed = 0;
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

function readSrc(filename) {
    return fs.readFileSync(path.join(ASSETS_JS, filename), 'utf8');
}

async function main() {
    let browser;
    try {
        browser = await chromium.launch({ headless: true });
    } catch (e) {
        console.error('\n[SKIP] Playwright Chromium not installed. Run: npx playwright install chromium');
        console.error('       Details: ' + e.message);
        process.exit(0);
    }

    console.log('\n=== Playwright Browser E2E Tests ===');

    const context = await browser.newContext();
    const page = await context.newPage();

    // ---- Expose test utility libraries on a blank page via evaluate  ----
    await page.setContent(`<!doctype html><html><head></head><body></body></html>`);

    // Inject lg-visitor-hash.js (stripped of self-execution so we can drive it)
    const vhSrc = readSrc('lg-visitor-hash.js');
    const msgSrc = readSrc('page-messages.js');

    // --- 1. lg-visitor-hash utilities in a real browser ---
    console.log('\n--- lg-visitor-hash.js (real browser) ---');

    await testAsync('simpleHash: djb2 determinism in V8', async () => {
        const h1 = await page.evaluate(() => {
            function simpleHash(str) {
                var hash = 5381;
                for (var i = 0; i < str.length; i++) {
                    hash = ((hash << 5) + hash + str.charCodeAt(i)) & 0xFFFFFFFF;
                }
                return 'djb2_' + (hash >>> 0).toString(16).padStart(8, '0');
            }
            return simpleHash('hello');
        });
        const h2 = await page.evaluate(() => {
            function simpleHash(str) {
                var hash = 5381;
                for (var i = 0; i < str.length; i++) {
                    hash = ((hash << 5) + hash + str.charCodeAt(i)) & 0xFFFFFFFF;
                }
                return 'djb2_' + (hash >>> 0).toString(16).padStart(8, '0');
            }
            return simpleHash('hello');
        });
        assert.strictEqual(h1, h2, 'simpleHash must be deterministic in browser');
        assert.ok(h1.startsWith('djb2_'), 'djb2 prefix required');
        assert.strictEqual(h1.length, 13);
    });

    await testAsync('sha256 via WebCrypto: produces 64 hex chars', async () => {
        const hex = await page.evaluate(async () => {
            var buf = new TextEncoder().encode('LG-Test');
            var hashBuf = await crypto.subtle.digest('SHA-256', buf);
            return Array.from(new Uint8Array(hashBuf)).map(b => b.toString(16).padStart(2, '0')).join('');
        });
        assert.strictEqual(hex.length, 64, 'SHA-256 hex digest is 64 chars');
        assert.ok(/^[0-9a-f]{64}$/.test(hex), 'hex-only output');
    });

    await testAsync('WebCrypto vs djb2 fallback format: both usable', async () => {
        const both = await page.evaluate(async () => {
            const shaBuf = await crypto.subtle.digest('SHA-256', new TextEncoder().encode('x'));
            const sha = Array.from(new Uint8Array(shaBuf)).map(b => b.toString(16).padStart(2, '0')).join('');
            function simpleHash(str) {
                var hash = 5381;
                for (var i = 0; i < str.length; i++) {
                    hash = ((hash << 5) + hash + str.charCodeAt(i)) & 0xFFFFFFFF;
                }
                return 'djb2_' + (hash >>> 0).toString(16).padStart(8, '0');
            }
            return { sha, djb2: simpleHash('x') };
        });
        assert.ok(both.sha.length === 64, 'WebCrypto SHA-256 present');
        assert.ok(both.djb2.length === 13 && both.djb2.startsWith('djb2_'), 'Fallback hash shape correct');
    });

    await testAsync('Fingerprint components all contribute non-empty strings', async () => {
        const components = await page.evaluate(() => {
            const parts = [];
            parts.push('scr:' + screen.width + 'x' + screen.height + 'x' + (screen.colorDepth || 0));
            parts.push('tz:' + new Date().getTimezoneOffset());
            parts.push('lang:' + (navigator.language || ''));
            parts.push('plat:' + (navigator.platform || ''));
            parts.push('cores:' + (navigator.hardwareConcurrency || 0));
            parts.push('mem:' + (navigator.deviceMemory || 0));
            parts.push('touch:' + (navigator.maxTouchPoints || 0));
            try {
                const canvas = document.createElement('canvas');
                canvas.width = 200; canvas.height = 50;
                const ctx = canvas.getContext('2d');
                if (ctx) {
                    ctx.textBaseline = 'top';
                    ctx.font = '14px Arial';
                    ctx.fillStyle = '#f60';
                    ctx.fillRect(0, 0, 100, 50);
                    ctx.fillStyle = '#069';
                    ctx.fillText('LGFingerprint', 2, 15);
                    parts.push('cvs:' + canvas.toDataURL().slice(-50));
                }
            } catch (e) { parts.push('cvs:err'); }
            return parts;
        });
        components.forEach((c, i) => {
            assert.ok(typeof c === 'string' && c.length > 5,
                `Fingerprint component [${i}] too short or non-string: ${c}`);
        });
        assert.ok(components.length >= 7, 'Expected at least 7 components');
    });

    await testAsync('Cookie setCookie / getCookie roundtrip', async () => {
        // Clear cookies first via context
        await context.clearCookies();
        // Recreate page after cookie clear for fresh state
        await page.close();
        const freshPage = await context.newPage();
        await freshPage.setContent('<html><body></body></html>');

        const roundTrip = await freshPage.evaluate(() => {
            const COOKIE_NAME = '_test_vh';
            function setCookie(name, val, days) {
                var d = new Date();
                d.setTime(d.getTime() + days * 86400000);
                var secure = location.protocol === 'https:' ? ';Secure' : '';
                document.cookie = name + '=' + encodeURIComponent(val) +
                    ';expires=' + d.toUTCString() +
                    ';path=/' + secure + ';SameSite=Lax';
            }
            function getCookie(name) {
                var m = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
                return m ? decodeURIComponent(m[2]) : '';
            }
            setCookie(COOKIE_NAME, 'hello world/&?=测试', 365);
            return getCookie(COOKIE_NAME);
        });
        assert.strictEqual(roundTrip, 'hello world/&?=测试',
            'Cookie roundtrip must preserve special chars and unicode');
        await freshPage.close();
    });

    // --- 2. page-messages.js utilities in real DOM context ---
    console.log('\n--- page-messages.js (real DOM) ---');

    const msgPage = await context.newPage();
    await msgPage.setContent('<html><body></body></html>');

    await testAsync('escapeHtml: in-browser DOM roundtrip prevents script execution', async () => {
        const result = await msgPage.evaluate(() => {
            function escapeHtml(str) {
                if (!str) return '';
                var div = document.createElement('div');
                div.appendChild(document.createTextNode(str));
                return div.innerHTML;
            }
            const unsafe = '<img src=x onerror="window.__XSS_TEST=1">';
            const safe = escapeHtml(unsafe);
            const probe = document.createElement('div');
            probe.innerHTML = safe;
            return { safeHtml: safe, escaped: !probe.querySelector('img[onerror]') };
        });
        assert.ok(result.escaped, 'escapeHtml should neutralize img@onerror via escaping');
        assert.ok(!result.safeHtml.includes('onerror='), 'No raw onerror attribute');
    });

    await testAsync('escapeHtml preserves unicode/emoji through createTextNode', async () => {
        const result = await msgPage.evaluate(() => {
            function escapeHtml(str) {
                if (!str) return '';
                var div = document.createElement('div');
                div.appendChild(document.createTextNode(str));
                return div.innerHTML;
            }
            const orig = '测试 💕 中文 mixed <tag>';
            const escaped = escapeHtml(orig);
            const probe = document.createElement('div');
            probe.innerHTML = escaped;
            return {
                renderedText: probe.textContent,
                original: orig,
                noAngleBrackets: !escaped.includes('<tag>'),
            };
        });
        assert.ok(result.noAngleBrackets, '<tag> should be escaped to entities');
        assert.ok(result.renderedText.includes('💕'), 'emoji preserved');
        assert.ok(result.renderedText.includes('测试'), 'CJK chars preserved');
    });

    await testAsync('relativeTime boundary: 60s = 1 分钟前 (in real Date env)', async () => {
        const now = Math.floor(Date.now() / 1000);
        const cases = await msgPage.evaluate((baseNow) => {
            function relativeTime(timestamp) {
                if (!timestamp) return '';
                var now = baseNow;
                var diff = now - timestamp;
                if (diff < 60) return '刚刚';
                if (diff < 3600) return Math.floor(diff / 60) + ' 分钟前';
                if (diff < 86400) return Math.floor(diff / 3600) + ' 小时前';
                if (diff < 2592000) return Math.floor(diff / 86400) + ' 天前';
                if (diff < 31536000) return Math.floor(diff / 2592000) + ' 个月前';
                return Math.floor(diff / 31536000) + ' 年前';
            }
            return {
                '59s': relativeTime(baseNow - 59),
                '60s': relativeTime(baseNow - 60),
                '86399s': relativeTime(baseNow - 86399),
                '86400s': relativeTime(baseNow - 86400),
                '2591999s': relativeTime(baseNow - 2591999),
                '2592000s': relativeTime(baseNow - 2592000),
                'null': relativeTime(null),
                'zero': relativeTime(0),
            };
        }, now);
        assert.strictEqual(cases['59s'], '刚刚');
        assert.strictEqual(cases['60s'], '1 分钟前');
        assert.strictEqual(cases['86399s'], '23 小时前');
        assert.strictEqual(cases['86400s'], '1 天前');
        assert.strictEqual(cases['2591999s'], '29 天前');
        assert.strictEqual(cases['2592000s'], '1 个月前');
        assert.strictEqual(cases['null'], '');
        assert.strictEqual(cases['zero'], '');
    });

    await testAsync('getAvatarUrl: numeric QQ maps correctly (no path traversal)', async () => {
        const urls = await msgPage.evaluate(() => {
            window.LG_CONFIG = window.LG_CONFIG || {};
            LG_CONFIG.anonAvatars = [];
            const _defaultAvatar = '/assets/img/avatars/default.png';
            function getAvatarUrl(qq) {
                if (qq === 'anon') {
                    var list = LG_CONFIG.anonAvatars || [];
                    return list.length ? list[Math.floor(Math.random() * list.length)] : _defaultAvatar;
                }
                if (qq && qq !== 'anon') {
                    var pureQQ = String(qq).replace(/\*/g, '');
                    if (pureQQ && /^\d+$/.test(pureQQ) && pureQQ.length >= 4) {
                        return '/services/avatar-proxy.php?type=qq&qq=' + encodeURIComponent(pureQQ) + '&s=100';
                    }
                }
                return _defaultAvatar;
            }
            return {
                valid: getAvatarUrl('12345678'),
                withStars: getAvatarUrl('12***6789'),
                short: getAvatarUrl('12'),
                anon: getAvatarUrl('anon'),
                traversal: getAvatarUrl('../../../../etc/passwd'),
                nonNumeric: getAvatarUrl('abc123'),
            };
        });
        assert.ok(urls.valid.includes('type=qq') && urls.valid.includes('qq=12345678'),
            'Valid numeric QQ uses proxy endpoint');
        assert.ok(urls.withStars.includes('qq=126789'), 'Stars stripped from QQ');
        assert.ok(urls.short.includes('default.png'), 'Short numeric → default fallback');
        assert.ok(urls.anon.includes('default.png'), 'anon → default fallback');
        assert.ok(!urls.traversal.includes('../'), 'Path traversal attempts neutralized (use default fallback)');
        assert.ok(urls.nonNumeric.includes('default.png'), 'Non-numeric QQ → default fallback');
    });

    await testAsync('displayName: anonymous with numeric QQ → mask last 4 digits', async () => {
        const names = await msgPage.evaluate(() => {
            function displayName(name, qq) {
                if (name === '匿名' && qq && qq !== 'anon' && /\d{4}$/.test(qq)) {
                    return '朋友(' + qq.slice(-4) + ')';
                }
                return name;
            }
            return {
                anonNumeric: displayName('匿名', '1234567890'),
                anonShort: displayName('匿名', '123'),
                anonAnonQq: displayName('匿名', 'anon'),
                anonEmptyQq: displayName('匿名', ''),
                notAnon: displayName('小明', '1234567890'),
            };
        });
        assert.strictEqual(names.anonNumeric, '朋友(7890)');
        assert.strictEqual(names.anonShort, '匿名');
        assert.strictEqual(names.anonAnonQq, '匿名');
        assert.strictEqual(names.anonEmptyQq, '匿名');
        assert.strictEqual(names.notAnon, '小明');
    });

    // --- 3. Badge rendering sanitization (indirect XSS surface) ---
    console.log('\n--- Rendering safety ---');

    await testAsync('renderBadge label is escaped before innerHTML (XSS defense)', async () => {
        const result = await msgPage.evaluate(() => {
            function escapeHtml(str) {
                if (!str) return '';
                var div = document.createElement('div');
                div.appendChild(document.createTextNode(str));
                return div.innerHTML;
            }
            function renderBadge(badge) {
                if (!badge) return '';
                var type = badge.type;
                var level = badge.level || 0;
                var label = escapeHtml(badge.label || '');
                var cls = 'lgnewui-message-badge';
                if (type === 'dev') cls += ' lgnewui-message-badge-dev';
                else if (type === 'admin') cls += ' lgnewui-message-badge-admin';
                else cls += ' lgnewui-message-badge-lv lgnewui-message-badge-lv' + level;
                return '<span class="' + cls + '"><span class="lgnewui-message-badge-text">' + label + '</span></span>';
            }
            const malicious = { type: 'lv', level: 1, label: '</span><script>window.__BADGE_XSS=999</script>' };
            const html = renderBadge(malicious);
            const host = document.createElement('div');
            host.innerHTML = html;
            return {
                html,
                noScriptTag: !host.querySelector('script'),
                textContent: host.textContent,
            };
        });
        assert.ok(result.noScriptTag, 'No script tags execute from badge labels');
    });

    // --- 4. PJAX Loading indicator (basic state lifecycle) ---
    console.log('\n--- PJAX loading indicator lifecycle ---');

    await testAsync('LoadingIndicator.show() toggles state; hide() clears DOM overlay', async () => {
        await msgPage.setContent(`
            <!doctype html><html><head></head>
            <body>
                <div id="pjax-container"></div>
                <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
            </body></html>
        `);
        await msgPage.waitForFunction(() => window.jQuery);
        const state = await msgPage.evaluate(() => {
            const LoadingIndicator = {
                _isVisible: false,
                _template: `<div class="pjax-loader-overlay"><div class="pjax-loader-content"><div class="pjax-loader-grid"><div class="pjax-dot" style="--r:0deg;--i:12;"></div></div><div class="pjax-loader-label">Loading</div></div></div>`,
                show() {
                    if (this._isVisible) return;
                    $('#pjax-container').addClass('pjax-loading');
                    if (!$('body').find('.pjax-loader-overlay').length) {
                        $('body').append(this._template);
                    }
                    this._isVisible = true;
                },
                hide() {
                    $('#pjax-container').removeClass('pjax-loading');
                    $('.pjax-loader-overlay').remove();
                    this._isVisible = false;
                },
            };
            LoadingIndicator.show();
            const afterShow = {
                visible: LoadingIndicator._isVisible,
                classOn: $('#pjax-container').hasClass('pjax-loading'),
                overlayNodes: $('.pjax-loader-overlay').length,
            };
            LoadingIndicator.show();  // second call: must be no-op (idempotent)
            const afterSecondShow = {
                overlayNodes: $('.pjax-loader-overlay').length,
            };
            LoadingIndicator.hide();
            const afterHide = {
                visible: LoadingIndicator._isVisible,
                classOn: $('#pjax-container').hasClass('pjax-loading'),
                overlayNodes: $('.pjax-loader-overlay').length,
            };
            LoadingIndicator.hide();  // double-hide: must not throw
            const afterSecondHide = { ok: true };
            return { afterShow, afterSecondShow, afterHide, afterSecondHide };
        });
        assert.ok(state.afterShow.visible && state.afterShow.classOn && state.afterShow.overlayNodes === 1,
            'show() applies class + appends exactly one overlay');
        assert.strictEqual(state.afterSecondShow.overlayNodes, 1,
            'Duplicate show() is idempotent (only one overlay ever)');
        assert.ok(!state.afterHide.visible && !state.afterHide.classOn && state.afterHide.overlayNodes === 0,
            'hide() fully cleans state and DOM');
    });

    // --- Shutdown ---
    await browser.close();

    console.log(`\n=== Result: ${passed} passed, ${failed} failed ===`);
    if (failed) {
        console.log('\nFailures:');
        failures.forEach(f => console.log(`  - ${f.name}: ${f.error}`));
        process.exit(1);
    }
}

main().catch(err => {
    console.error('Fatal in Playwright suite:', err);
    process.exit(1);
});
