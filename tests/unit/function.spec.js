const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

function runPhpCode(code) {
  const tempFile = path.join(__dirname, '..', 'temp', `test_${Date.now()}.php`);
  fs.mkdirSync(path.dirname(tempFile), { recursive: true });
  fs.writeFileSync(tempFile, code);
  try {
    const result = execSync(`php ${tempFile}`, { encoding: 'utf-8' });
    return result.trim();
  } finally {
    fs.unlinkSync(tempFile);
  }
}

test.describe('Core Utility Functions', () => {
  test.describe('checkQQ', () => {
    test('should validate valid QQ numbers', () => {
      const validQqs = ['10000', '123456', '999999999', '1000000000'];
      for (const qq of validQqs) {
        const code = `<?php
          function checkQQ($qq) {
            return preg_match("/^[1-9][0-9]{4,}$/", $qq) === 1;
          }
          echo checkQQ('${qq}') ? 'true' : 'false';
        `;
        const result = runPhpCode(code);
        expect(result).toBe('true');
      }
    });

    test('should reject invalid QQ numbers', () => {
      const invalidQqs = ['', '1234', '012345', 'abc123', '123.45', ' 12345', '12345 '];
      for (const qq of invalidQqs) {
        const safeQq = qq.replace(/'/g, "\\'");
        const code = `<?php
          function checkQQ($qq) {
            return preg_match("/^[1-9][0-9]{4,}$/", $qq) === 1;
          }
          echo checkQQ('${safeQq}') ? 'true' : 'false';
        `;
        const result = runPhpCode(code);
        expect(result).toBe('false');
      }
    });
  });

  test.describe('escapeXSS', () => {
    test('should escape HTML special characters', () => {
      const code = `<?php
        function escapeXSS($str) {
          return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
        }
        echo escapeXSS('<script>alert("XSS")</script>');
      `;
      const result = runPhpCode(code);
      expect(result).toBe('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;');
    });

    test('should escape quotes', () => {
      const code = `<?php
        function escapeXSS($str) {
          return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
        }
        echo escapeXSS("test \\"quote\\" and 'single'");
      `;
      const result = runPhpCode(code);
      expect(result).toBe('test &quot;quote&quot; and &#039;single&#039;');
    });
  });

  test.describe('replaceSpecialChar', () => {
    test('should remove dangerous characters', () => {
      const code = `<?php
        function replaceSpecialChar($str) {
          $chars = array(chr(39), chr(34), chr(92), chr(96), chr(59));
          return str_replace($chars, '', $str);
        }
        $testStr = "test" . chr(39) . chr(34) . chr(92) . chr(96) . chr(59) . "string";
        echo replaceSpecialChar($testStr);
      `;
      const result = runPhpCode(code);
      expect(result).toBe('teststring');
    });
  });

  test.describe('time_tran', () => {
    test('should return empty string for zero time', () => {
      const code = `<?php
        function time_tran($time) {
          $text = '';
          if (!$time) {
            return $text;
          }
          $current = time();
          $t = $current - $time;
          if ($t < 0) {
            $text = date('Y-m-d', $time);
          } elseif ($t < 60) {
            $text = $t . '秒前';
          } elseif ($t < 3600) {
            $text = floor($t / 60) . '分钟前';
          } elseif ($t < 86400) {
            $text = floor($t / 3600) . '小时前';
          } elseif ($t < 2592000) {
            $text = floor($t / 86400) . '天前';
          } elseif ($t < 31536000) {
            $text = floor($t / 2592000) . '月前';
          } else {
            $text = floor($t / 31536000) . '年前';
          }
          return $text;
        }
        echo time_tran(0);
      `;
      const result = runPhpCode(code);
      expect(result).toBe('');
    });

    test('should handle future time', () => {
      const code = `<?php
        function time_tran($time) {
          $text = '';
          if (!$time) {
            return $text;
          }
          $current = time();
          $t = $current - $time;
          if ($t < 0) {
            $text = date('Y-m-d', $time);
          } elseif ($t < 60) {
            $text = $t . '秒前';
          } elseif ($t < 3600) {
            $text = floor($t / 60) . '分钟前';
          } elseif ($t < 86400) {
            $text = floor($t / 3600) . '小时前';
          } elseif ($t < 2592000) {
            $text = floor($t / 86400) . '天前';
          } elseif ($t < 31536000) {
            $text = floor($t / 2592000) . '月前';
          } else {
            $text = floor($t / 31536000) . '年前';
          }
          return $text;
        }
        echo time_tran(time() + 3600);
      `;
      const result = runPhpCode(code);
      expect(result).toMatch(/^\d{4}-\d{2}-\d{2}$/);
    });

    test('should return seconds ago for recent time', () => {
      const code = `<?php
        function time_tran($time) {
          $text = '';
          if (!$time) {
            return $text;
          }
          $current = time();
          $t = $current - $time;
          if ($t < 0) {
            $text = date('Y-m-d', $time);
          } elseif ($t < 60) {
            $text = $t . '秒前';
          } elseif ($t < 3600) {
            $text = floor($t / 60) . '分钟前';
          } elseif ($t < 86400) {
            $text = floor($t / 3600) . '小时前';
          } elseif ($t < 2592000) {
            $text = floor($t / 86400) . '天前';
          } elseif ($t < 31536000) {
            $text = floor($t / 2592000) . '月前';
          } else {
            $text = floor($t / 31536000) . '年前';
          }
          return $text;
        }
        echo time_tran(time() - 30);
      `;
      const result = runPhpCode(code);
      expect(result).toBe('30秒前');
    });

    test('should return minutes ago for time within hour', () => {
      const code = `<?php
        function time_tran($time) {
          $text = '';
          if (!$time) {
            return $text;
          }
          $current = time();
          $t = $current - $time;
          if ($t < 0) {
            $text = date('Y-m-d', $time);
          } elseif ($t < 60) {
            $text = $t . '秒前';
          } elseif ($t < 3600) {
            $text = floor($t / 60) . '分钟前';
          } elseif ($t < 86400) {
            $text = floor($t / 3600) . '小时前';
          } elseif ($t < 2592000) {
            $text = floor($t / 86400) . '天前';
          } elseif ($t < 31536000) {
            $text = floor($t / 2592000) . '月前';
          } else {
            $text = floor($t / 31536000) . '年前';
          }
          return $text;
        }
        echo time_tran(time() - 1800);
      `;
      const result = runPhpCode(code);
      expect(result).toBe('30分钟前');
    });
  });

  test.describe('generateCSRFToken', () => {
    test('should generate a valid token', () => {
      const code = `<?php
        function generateCSRFToken() {
          if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
          }
          return $_SESSION['csrf_token'];
        }
        session_start();
        $token = generateCSRFToken();
        echo strlen($token);
      `;
      const result = runPhpCode(code);
      expect(result).toBe('64');
    });
  });

  test.describe('verifyCSRFToken', () => {
    test('should verify valid token', () => {
      const code = `<?php
        function verifyCSRFToken($token) {
          if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
          }
          return hash_equals($_SESSION['csrf_token'], $token);
        }
        session_start();
        $_SESSION['csrf_token'] = 'test_token_123';
        echo verifyCSRFToken('test_token_123') ? 'true' : 'false';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('true');
    });

    test('should reject invalid token', () => {
      const code = `<?php
        function verifyCSRFToken($token) {
          if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
          }
          return hash_equals($_SESSION['csrf_token'], $token);
        }
        session_start();
        $_SESSION['csrf_token'] = 'test_token_123';
        echo verifyCSRFToken('wrong_token') ? 'true' : 'false';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('false');
    });

    test('should reject empty token', () => {
      const code = `<?php
        function verifyCSRFToken($token) {
          if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
          }
          return hash_equals($_SESSION['csrf_token'], $token);
        }
        session_start();
        $_SESSION['csrf_token'] = 'test_token_123';
        echo verifyCSRFToken('') ? 'true' : 'false';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('false');
    });
  });
});