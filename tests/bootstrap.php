<?php
require_once __DIR__ . '/../admin/Function.php';

session_start();

function getTestConnection() {
    $conn = new mysqli('localhost', 'test', 'test', 'test_db', 3306);
    if ($conn->connect_error) {
        return null;
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}