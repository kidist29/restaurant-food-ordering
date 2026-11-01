<?php
/**
 * Database Connection (PDO)
 * Update these credentials to match your XAMPP MySQL setup.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurant_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP password is empty

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    $detail = (defined('APP_DEBUG') && APP_DEBUG)
        ? '<p style="color:#888;font-size:13px;">' . htmlspecialchars($e->getMessage()) . '</p>'
        : '';
    die('<div style="font-family:sans-serif;padding:40px;color:#b91c1c;">
        <h2>Database Connection Failed</h2>
        <p>Please make sure MySQL is running in XAMPP and that the
        <strong>restaurant_db</strong> database has been imported.</p>
        ' . $detail . '
        </div>');
}
