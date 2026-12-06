<?php

/**
 * SupportCare MVC - Registration Entry Point
 *
 * Processes registration through AuthController
 * and displays the registration view.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Controllers/AuthController.php';

$error = '';
$success = false;
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate the CSRF token before processing registration.
    require_valid_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $authController = new AuthController($pdo);

    $result = $authController->register(
        $full_name,
        $email,
        $password,
        $confirmPassword
    );

    if ($result['success']) {
        $success = true;
        $full_name = '';
        $email = '';
    } else {
        $error = $result['error'] ?? 'Registration could not be completed.';
    }
}

// Display the registration form through the MVC View.
require __DIR__ . '/Views/auth/register.php';
