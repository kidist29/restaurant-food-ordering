<?php
/**
 * Global configuration & bootstrap.
 * Included at the top of every public-facing page.
 */

// ---- Environment ----
// Set APP_ENV to 'production' before deploying live. In production, PHP
// errors are logged instead of printed to the browser.
define('APP_ENV', 'development');
define('APP_DEBUG', APP_ENV !== 'production');

// ---- Session hardening (must run before session_start) ----
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---- Site settings ----
define('SITE_NAME', 'Golden Fork');
define('SITE_TAGLINE', 'Premium Dining, Delivered.');
define('CURRENCY', '$');
define('DELIVERY_FEE', 2.99);
define('FREE_DELIVERY_THRESHOLD', 40.00);

// ---- Path helpers ----
define('BASE_URL', '/restaurant-food-ordering');
define('ROOT_PATH', dirname(__DIR__));

// ---- Error display ----
// Development: show errors on screen. Production: log only, never display
// (prevents leaking file paths / stack traces to visitors).
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
if (!APP_DEBUG) {
    ini_set('error_log', ROOT_PATH . '/logs/php-error.log');
}

// ---- Database ----
require_once __DIR__ . '/database.php';

// ---- Helpers & auth ----
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/auth.php';

// ---- CSRF token ----
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ---- Enforce blocked customers on every request ----
if (!empty($_SESSION['user_id'])) {
    $__st = $pdo->prepare("SELECT status FROM users WHERE id = ?");
    $__st->execute([$_SESSION['user_id']]);
    $__row = $__st->fetch();
    if (!$__row || $__row['status'] === 'blocked') {
        unset($_SESSION['user_id']);
    }
    unset($__st, $__row);
}
