<?php
/**
 * SupportCare - Database Connection, Session Initialization
 * and Authenticated Account Verification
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

/*
 * Verify authenticated accounts against the database on every request.
 * This immediately applies account restrictions and role changes to
 * existing sessions.
 */
if (!empty($_SESSION['user_id'])) {
    try {
        $accountStmt = $pdo->prepare(
            'SELECT id, full_name, role, is_active
             FROM users
             WHERE id = ?
             LIMIT 1'
        );

        $accountStmt->execute([$_SESSION['user_id']]);
        $currentAccount = $accountStmt->fetch();

        // Sign out accounts that no longer exist or are restricted.
        if (
            !$currentAccount ||
            (int) $currentAccount['is_active'] !== 1
        ) {
            $notice = !$currentAccount
                ? 'Your account could not be found. Please contact an administrator.'
                : 'Your account has been restricted by an administrator. Please contact an administrator for assistance.';

            // Clear the old authenticated session and rotate its ID.
            $_SESSION = [];
            session_regenerate_id(true);

            // Preserve a message for the next login page visit.
            $_SESSION['auth_notice'] = $notice;

            // Do not redirect if already viewing the login page.
            $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

            if ($currentPage !== 'login.php') {
                header('Location: /login.php');
                exit;
            }
        } else {
            // Refresh account information to prevent stale permissions.
            $_SESSION['user_id'] = $currentAccount['id'];
            $_SESSION['user_name'] = $currentAccount['full_name'];
            $_SESSION['user_role'] = $currentAccount['role'];
        }

    } catch (PDOException $e) {
        error_log(
            'SupportCare authenticated account verification failed: ' .
            $e->getMessage()
        );

        http_response_code(500);
        exit('Your account could not be verified. Please try again later.');
    }
}
