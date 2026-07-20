<?php

require_once __DIR__ . '/../vendor/autoload.php';

define('TEST_ROOT', __DIR__);

function mockSession()
{
    if (!isset($_SESSION)) {
        $_SESSION = [];
    }
}

function clearSession()
{
    $_SESSION = [];
}

function clearServerVars()
{
    $keysToClear = ['REQUEST_METHOD', 'HTTP_ORIGIN', 'REMOTE_ADDR', 'HTTP_HOST', 'DOCUMENT_ROOT'];
    foreach ($keysToClear as $key) {
        if (isset($_SERVER[$key])) {
            unset($_SERVER[$key]);
        }
    }
}