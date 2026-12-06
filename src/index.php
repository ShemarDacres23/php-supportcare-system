<?php
/**
 * SupportCare - Help Desk Dashboard Entry Point
 * Retrieves dashboard data and passes it to the dashboard view.
 */

require_once __DIR__ . '/Core/bootstrap.php';
require_once __DIR__ . '/Controllers/DashboardController.php';

if (!isset($_SESSION['user_id'], $_SESSION['user_role'])) {
    header('Location: /login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$isAdmin = $_SESSION['user_role'] === 'admin';

$dashboardController = new DashboardController($pdo);
$dashboardResult = $dashboardController->getDashboardData($userId, $isAdmin);

if (!$dashboardResult['success']) {
    http_response_code(500);
    exit('The dashboard could not be loaded. Please try again later.');
}

$tickets = $dashboardResult['tickets'];
$statistics = $dashboardResult['statistics'];

$totalTickets = $statistics['total'];
$openTickets = $statistics['open'];
$inProgressTickets = $statistics['in_progress'];
$resolvedTickets = $statistics['resolved'];
$closedTickets = $statistics['closed'];

require __DIR__ . '/Views/dashboard/index.php';
