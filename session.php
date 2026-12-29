<?php
date_default_timezone_set('Asia/Karachi');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$_SESSION['token'] ??= bin2hex(random_bytes(32));

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function checkToken() {
    if (!hash_equals($_SESSION['token'], (string)($_POST['token'] ?? ''))) {
        http_response_code(403);
        exit('Your form expired. Please reload the page and try again.');
    }
}
