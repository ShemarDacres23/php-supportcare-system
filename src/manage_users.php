<?php

require_once __DIR__ . '/Core/bootstrap.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Controllers/UserController.php';

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrator access is required.');
}

$currentAdminId = (int) ($_SESSION['user_id'] ?? 0);
if ($currentAdminId < 1) {
    http_response_code(403);
    exit('Unable to verify the administrator account. Please sign in again.');
}

$controller = new UserController($pdo);
$pageData = $controller->handleRequest($currentAdminId);
extract($pageData, EXTR_SKIP);

require __DIR__ . '/Views/users/index.php';
