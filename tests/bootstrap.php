<?php
/**
 * PHPUnit Bootstrap
 * Sets up the testing environment
 */

// Define constants for testing
define('TESTING', true);

// Set error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Autoload from composer
$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}
