<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

if ($_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_valid_csrf();

$ticketId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$ticketId || $ticketId < 1) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

try {
    $stmt = $pdo->prepare(
        'SELECT screenshot_path FROM tickets WHERE id = ?'
    );
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();

    if ($ticket) {
        $delete = $pdo->prepare('DELETE FROM tickets WHERE id = ?');
        $delete->execute([$ticketId]);

        if ($delete->rowCount() > 0 && !empty($ticket['screenshot_path'])) {
            $uploadPrefix = '/assets/uploads/';

            if (strpos($ticket['screenshot_path'], $uploadPrefix) === 0) {
                $fileName = basename($ticket['screenshot_path']);
                $filePath = __DIR__ . '/assets/uploads/' . $fileName;

                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }
        }
    }

    header('Location: /index.php');
    exit;

} catch (PDOException $e) {
    error_log('SupportCare ticket deletion failed: ' . $e->getMessage());
    http_response_code(500);
    exit('The ticket could not be deleted. Please try again.');
}
