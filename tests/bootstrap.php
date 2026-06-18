<?php
/**
 * Test bootstrap file
 * Sets up the testing environment
 */

// Start session for tests that need it
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Define test constants
define('TESTING', true);

// Mock database connection for tests
class MockConnection {
    public function prepare($sql) {
        return new MockStatement();
    }
    
    public function set_charset($charset) {
        return true;
    }
}

class MockStatement {
    public function bind_param($types, ...$vars) {
        return true;
    }
    
    public function execute() {
        return true;
    }
    
    public function fetch() {
        return false;
    }
    
    public function close() {
        return true;
    }
    
    public function get_result() {
        return new MockResult();
    }
}

class MockResult {
    public function fetch_assoc() {
        return null;
    }
    
    public function num_rows() {
        return 0;
    }
}

// Set global connection variables for tests
$GLOBALS['connect'] = null;
$GLOBALS['conn'] = null;

// Include Function.php for helper tests
if (file_exists(__DIR__ . '/../admin/Function.php')) {
    // We need to mock session for CSRF functions
    $_SESSION['csrf_token'] = 'test_token_1234567890abcdef';
    include_once __DIR__ . '/../admin/Function.php';
}