<?php

/**
 * SupportCare MVC - Application Bootstrap
 *
 * Initializes sessions, security helpers and the database.
 */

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

// Load existing security helpers.
require_once __DIR__ . '/../includes/security.php';

// Load the new database class.
require_once __DIR__ . '/Database.php';

// Establish the shared database connection.
try {
    $pdo = Database::connect();

} catch (RuntimeException $exception) {
    http_response_code(500);
    exit('A database connection error occurred. Please try again later.');
}

/*
 * Verify authenticated accounts against the database.
 * This preserves the existing account restriction and role-refresh logic.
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

        if (
            !$currentAccount ||
            (int) $currentAccount['is_active'] !== 1
        ) {
            $notice = !$currentAccount
                ? 'Your account could not be found. Please contact an administrator.'
                : 'Your account has been restricted by an administrator. Please contact an administrator for assistance.';

            $_SESSION = [];
            session_regenerate_id(true);

            $_SESSION['auth_notice'] = $notice;

            $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

            if ($currentPage !== 'login.php') {
                header('Location: /login.php');
                exit;
            }

        } else {
            $_SESSION['user_id'] = $currentAccount['id'];
            $_SESSION['user_name'] = $currentAccount['full_name'];
            $_SESSION['user_role'] = $currentAccount['role'];
        }

    } catch (PDOException $exception) {
        error_log(
            'SupportCare authenticated account verification failed: ' .
            $exception->getMessage()
        );

        http_response_code(500);
        exit('Your account could not be verified. Please try again later.');
    }
}
