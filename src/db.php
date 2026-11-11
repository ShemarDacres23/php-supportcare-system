<?php
/**
 * SupportCare - Database Connection and Session Initialization
 */

// Configure secure session settings before starting the session.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Load reusable security functions.
require_once __DIR__ . '/includes/security.php';

// Read database credentials from environment variables.
$host = getenv('DB_HOST');
$db   = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');

$charset = 'utf8mb4';

// Verify that all required configuration values exist.
if (
    $host === false || $host === '' ||
    $db === false || $db === '' ||
    $user === false || $user === '' ||
    $pass === false || $pass === ''
) {
    error_log('SupportCare database configuration is incomplete.');
    http_response_code(500);
    exit('A database connection error occurred. Please try again later.');
}

// Configure PDO.
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('SupportCare database connection failed: ' . $e->getMessage());

    http_response_code(500);
    exit('A database connection error occurred. Please try again later.');
}
