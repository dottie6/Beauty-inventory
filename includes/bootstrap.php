<?php
/**
 * Start-up file included at the top of every page.
 *
 *  - loads Composer (Twig), the database connection and helper functions
 *  - sends security headers
 *  - starts a hardened session
 *  - creates the Twig template engine
 */

$autoload = __DIR__ . '/../vendor/autoload.php';

if (!file_exists($autoload)) {
    http_response_code(500);
    exit('Twig is not installed. Run "composer install" in the project folder (see README.md).');
}

date_default_timezone_set('Europe/London');

require_once $autoload;
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';

/* ---------------------------------------------------------------
 * Security headers
 * ------------------------------------------------------------- */
header('X-Content-Type-Options: nosniff');            // stop MIME-type sniffing
header('X-Frame-Options: DENY');                      // stop click-jacking
header('Referrer-Policy: same-origin');
// Content Security Policy: only scripts/styles from this site may run.
// No inline JavaScript is used anywhere, so an injected <script> cannot execute (XSS defence in depth).
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
     . "img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

/* ---------------------------------------------------------------
 * Session
 * ------------------------------------------------------------- */
// Limit the session cookie to this application's folder (the student server is shared).
$cookie_path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';

session_name('beauty_inventory_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => $cookie_path,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,     // JavaScript cannot read the session cookie
    'samesite' => 'Lax',    // extra CSRF protection
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();

// Log users out after a period of inactivity.
if (isset($_SESSION['user_id'], $_SESSION['last_activity'])
    && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    $_SESSION = [];
    session_regenerate_id(true);
    set_flash('info', 'You were logged out after 30 minutes of inactivity. Please log in again.');
}
$_SESSION['last_activity'] = time();

/* ---------------------------------------------------------------
 * Twig template engine
 * ------------------------------------------------------------- */
$twig = new \Twig\Environment(
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates'),
    [
        'cache'       => false,
        'autoescape'  => 'html',   // every {{ variable }} is HTML-escaped automatically (XSS protection)
        'auto_reload' => true,
    ]
);
