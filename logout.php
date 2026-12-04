<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Logging out must be a POST with a valid CSRF token, so another site cannot log users out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_csrf()) {
    redirect('index.php');
}

$_SESSION = [];

$cookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $cookie['path'],
    'secure'   => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'] ?? 'Lax',
]);

session_destroy();

redirect('login.php?logged_out=1');
