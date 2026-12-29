<?php
require 'session.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
    $_SESSION = [];
    session_destroy();
}
header('Location: index.php', true, 303);
