<?php
require_once __DIR__ . '/../vendor/autoload.php';

$originalSessionStatus = session_status();
if ($originalSessionStatus === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../admin/Function.php';

if ($originalSessionStatus === PHP_SESSION_NONE) {
    session_destroy();
}