<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Controllers/TicketController.php';

// Require authentication.
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$error = '';
$title = '';
$description = '';
$priority = 'Medium';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $ticketController = new TicketController($pdo);

    $result = $ticketController->create(
        (int) $_SESSION['user_id'],
        $_POST,
        $_FILES
    );

    if ($result['success']) {
        set_flash(
            'success',
            'Your support ticket has been submitted successfully.'
        );

        header('Location: /index.php');
        exit;
    }

    $error = $result['error'] ?? 'Unable to submit your ticket.';
    $title = $result['title'] ?? '';
    $description = $result['description'] ?? '';
    $priority = $result['priority'] ?? 'Medium';

}

// Render the ticket creation view.
require __DIR__ . '/Views/tickets/create.php';
