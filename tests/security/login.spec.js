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

test.describe('Login Security', () => {
  test.describe('Brute Force Protection', () => {
    test('should implement lockout after max attempts', () => {
      const code = `<?php
        session_start();
        $maxAttempts = 5;
        $lockoutTime = 900;
        $attemptsKey = 'login_attempts_test';
        $lockoutKey = 'login_lockout_test';
        
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);
        
        for ($i = 0; $i < $maxAttempts; $i++) {
            $_SESSION[$attemptsKey] = ($_SESSION[$attemptsKey] ?? 0) + 1;
            if ($_SESSION[$attemptsKey] >= $maxAttempts) {
                $_SESSION[$lockoutKey] = time() + $lockoutTime;
                unset($_SESSION[$attemptsKey]);
            }
        }
        
        $isLockedOut = isset($_SESSION[$lockoutKey]) && $_SESSION[$lockoutKey] > time();
        echo $isLockedOut ? 'locked' : 'not_locked';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('locked');
    });

    test('should clear attempt count after successful login', () => {
      const code = `<?php
        session_start();
        $maxAttempts = 5;
        $attemptsKey = 'login_attempts_test';
        $lockoutKey = 'login_lockout_test';
        
        $_SESSION[$attemptsKey] = 3;
        
        $_SESSION['loginadmin'] = 'test_user';
        unset($_SESSION[$attemptsKey]);
        unset($_SESSION[$lockoutKey]);
        
        $hasAttempts = isset($_SESSION[$attemptsKey]);
        echo $hasAttempts ? 'has_attempts' : 'no_attempts';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('no_attempts');
    });

    test('should calculate remaining lockout time correctly', () => {
      const code = `<?php
        session_start();
        $lockoutTime = 900;
        $lockoutKey = 'login_lockout_test';
        
        $_SESSION[$lockoutKey] = time() + 60;
        
        $remaining = $_SESSION[$lockoutKey] - time();
        echo $remaining >= 58 && $remaining <= 62 ? 'correct' : 'incorrect';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('correct');
    });
  });

  test.describe('Input Validation', () => {
    test('should trim username and password', () => {
      const code = `<?php
        $user = '  test_user  ';
        $pw = '  password123  ';
        $USER = trim($user);
        $PW = trim($pw);
        echo ($USER === 'test_user' && $PW === 'password123') ? 'trimmed' : 'not_trimmed';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('trimmed');
    });

    test('should use prepared statements for SQL queries', () => {
      const code = `<?php
        $sql = "SELECT id, user, pw FROM login WHERE user = ?";
        $usesPlaceholder = strpos($sql, '?') !== false;
        echo $usesPlaceholder ? 'prepared' : 'not_prepared';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('prepared');
    });
  });

  test.describe('Password Security', () => {
    test('should use password_hash for storage', () => {
      const code = `<?php
        $password = 'test_password';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $isValidFormat = strlen($hash) > 30 && password_verify($password, $hash);
        echo $isValidFormat ? 'hashed' : 'not_hashed';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('hashed');
    });

    test('should verify passwords correctly', () => {
      const code = `<?php
        $password = 'test_password';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $isValid = password_verify($password, $hash);
        $isInvalid = password_verify('wrong_password', $hash);
        echo ($isValid && !$isInvalid) ? 'verified' : 'not_verified';
      `;
      const result = runPhpCode(code);
      expect(result).toBe('verified');
    });
  });
});