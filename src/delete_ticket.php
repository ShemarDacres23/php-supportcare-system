<?php

require_once __DIR__ . '/Core/bootstrap.php';
require_once __DIR__ . '/Controllers/TicketController.php';

// Only administrators may delete support tickets.
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

require_valid_csrf();

$ticketId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$ticketId || $ticketId < 1) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

$controller = new TicketController($pdo);
$result = $controller->deleteTicket((int) $ticketId);

if (!$result['success']) {
    http_response_code(($result['error'] ?? '') === 'Ticket not found.' ? 404 : 500);
    exit($result['error'] ?? 'The ticket could not be deleted. Please try again.');
}

header('Location: /index.php');
exit;
