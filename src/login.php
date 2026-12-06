<?php

/**
 * SupportCare MVC - Login Entry Point
 *
 * Handles the login request through AuthController
 * and displays the authentication login view.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Controllers/AuthController.php';

$error = '';
$email = '';

// Retrieve a notice from an expired or restricted account.
$authNotice = $_SESSION['auth_notice'] ?? '';
unset($_SESSION['auth_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Reject requests with an invalid CSRF token.
    require_valid_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $authController = new AuthController($pdo);

    $result = $authController->login($email, $password);

    if ($result['success']) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    $error = $result['error'] ?? 'Unable to sign in. Please try again.';
}

// Display the login form through the MVC View.
require __DIR__ . '/Views/auth/login.php';
