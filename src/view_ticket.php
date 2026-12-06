<?php
/**
 * SupportCare - View and Manage Support Tickets
 * Includes role-based ticket management and ticket messaging.
 */

require_once __DIR__ . '/db.php';

// Require authentication.
if (!isset($_SESSION['user_id'], $_SESSION['user_role'])) {
    header('Location: /login.php');
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];
$isAdmin = $_SESSION['user_role'] === 'admin';

// Validate ticket ID.
$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$ticketId || $ticketId < 1) {
    header('Location: /index.php');
    exit;
}

$error = '';
$success = '';

// Retrieve ticket and its owner.
$stmt = $pdo->prepare(
    'SELECT tickets.*, users.full_name, users.email
     FROM tickets
     INNER JOIN users ON tickets.user_id = users.id
     WHERE tickets.id = :ticket_id
     LIMIT 1'
);

$stmt->execute(['ticket_id' => $ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    header('Location: /index.php');
    exit;
}

// Enforce ticket ownership.
$isOwner = (int) $ticket['user_id'] === $currentUserId;

if (!$isAdmin && !$isOwner) {
    http_response_code(403);
    header('Location: /index.php');
    exit;
}

// Handle submitted actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $action = $_POST['action'] ?? '';

    try {

        /*
         * ADMIN ONLY: UPDATE TICKET DETAILS.
         */
        if ($action === 'update_details') {

            if (!$isAdmin) {
                http_response_code(403);
                exit('Only administrators can edit ticket details.');
            }

            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $priority = $_POST['priority'] ?? '';

            $allowedPriorities = [
                'Low',
                'Medium',
                'High',
                'Urgent'
            ];

            if ($title === '' || $description === '') {
                $error = 'Please complete the ticket title and description.';
            } elseif (strlen($title) > 255) {
                $error = 'The ticket title cannot exceed 255 characters.';
            } elseif (!in_array($priority, $allowedPriorities, true)) {
                $error = 'Please select a valid ticket priority.';
            } else {
                $update = $pdo->prepare(
                    'UPDATE tickets
                     SET title = :title,
                         description = :description,
                         priority = :priority
                     WHERE id = :ticket_id'
                );

                $update->execute([
                    'title' => $title,
                    'description' => $description,
                    'priority' => $priority,
                    'ticket_id' => $ticketId
                ]);

                header(
                    'Location: /view_ticket.php?id=' .
                    $ticketId . '&updated=1'
                );
                exit;
            }
        }

        /*
         * ADMIN ONLY: UPDATE TICKET STATUS.
         * Send an email only when status changes TO Resolved.
         */
        elseif ($action === 'update_status') {

            if (!$isAdmin) {
                http_response_code(403);
                exit('Only administrators can change ticket status.');
            }

            $newStatus = $_POST['status'] ?? '';

            $allowedStatuses = [
                'Open',
                'In Progress',
                'Resolved',
                'Closed'
            ];

            if (!in_array($newStatus, $allowedStatuses, true)) {
                $error = 'Please select a valid ticket status.';
            } else {

                $previousStatus = $ticket['status'];

                $update = $pdo->prepare(
                    'UPDATE tickets
                     SET status = :status
                     WHERE id = :ticket_id'
                );

                $update->execute([
                    'status' => $newStatus,
                    'ticket_id' => $ticketId
                ]);

                // Notify the client only on a genuine transition
                // from another status to Resolved.
                if (
                    $newStatus === 'Resolved' &&
                    $previousStatus !== 'Resolved'
                ) {
                    require_once __DIR__ . '/includes/mailer.php';

                    $safeName = htmlspecialchars(
                        $ticket['full_name'],
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    );

                    $safeTitle = htmlspecialchars(
                        $ticket['title'],
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    );

                    $ticketNumber = (int) $ticket['id'];

                    $subject = 'Your SupportCare Ticket #' .
                        $ticketNumber . ' Has Been Resolved';

                    $htmlBody = '
                        <div style="font-family:Arial,sans-serif;line-height:1.6;">
                            <h2>SupportCare Corporate IT Solutions</h2>

                            <p>Hello ' . $safeName . ',</p>

                            <p>
                                We are pleased to inform you that your
                                support ticket has been marked as
                                <strong>Resolved</strong>.
                            </p>

                            <p>
                                <strong>Ticket Number:</strong> #' .
                                $ticketNumber . '<br>
                                <strong>Issue:</strong> ' . $safeTitle . '
                            </p>

                            <p>
                                Please log in to your SupportCare account
                                if you would like to review your ticket
                                or send us a message.
                            </p>

                            <p>
                                Thank you for using SupportCare.
                            </p>

                            <p>
                                SupportCare Corporate IT Solutions
                            </p>
                        </div>
                    ';

                    $plainBody =
                        "Hello " . $ticket['full_name'] . ",\n\n" .
                        "Your SupportCare ticket #" . $ticketNumber .
                        " (" . $ticket['title'] . ") has been marked Resolved.\n\n" .
                        "Please log in to your SupportCare account to review it.\n\n" .
                        "SupportCare Corporate IT Solutions";

                    // Email failure must not undo the status update.
                    $emailSent = send_supportcare_email(
                        $ticket['email'],
                        $ticket['full_name'],
                        $subject,
                        $htmlBody,
                        $plainBody
                    );

                    if (!$emailSent) {
                        error_log(
                            'Resolution notification could not be sent for ticket #' .
                            $ticketNumber
                        );
                    }
                }

                // Dashboard modal requests return to dashboard.
                if (($_POST['return_to'] ?? '') === 'dashboard') {
                    header('Location: /index.php?status_updated=1');
                    exit;
                }

                header(
                    'Location: /view_ticket.php?id=' .
                    $ticketId . '&status_updated=1'
                );
                exit;
            }
        }

        /*
         * CLIENT AND ADMIN: SEND A TICKET MESSAGE.
         */
        elseif ($action === 'send_message') {

            $message = trim($_POST['message'] ?? '');
            $messageType = $_POST['message_type'] ?? 'message';

            if ($message === '') {
                $error = 'Please enter a message before submitting.';
            } elseif (strlen($message) > 5000) {
                $error = 'Your message cannot exceed 5,000 characters.';
            } elseif (
                !in_array(
                    $messageType,
                    ['message', 'no_longer_needed'],
                    true
                )
            ) {
                $error = 'Please select a valid message type.';
            } elseif ($isAdmin && $messageType !== 'message') {
                $error = 'Administrators can only send normal replies.';
            } else {

                $insert = $pdo->prepare(
                    'INSERT INTO ticket_messages
                        (ticket_id, user_id, message, message_type)
                     VALUES
                        (:ticket_id, :user_id, :message, :message_type)'
                );

                $insert->execute([
                    'ticket_id' => $ticketId,
                    'user_id' => $currentUserId,
                    'message' => $message,
                    'message_type' => $messageType
                ]);
                
                // Update the ticket's Last Updated timestamp after a message is saved.
                $updateTicketDate = $pdo->prepare(
                    'UPDATE tickets
                    SET updated_at = NOW()
                    WHERE id = :ticket_id'
                );

                $updateTicketDate->execute([
                    'ticket_id' => $ticketId
                ]);

                header(
                    'Location: /view_ticket.php?id=' .
                    $ticketId . '&message_sent=1'
                );
                exit;
            }

        } else {
            $error = 'Invalid ticket management action.';
        }

    } catch (PDOException $e) {
        error_log(
            'SupportCare ticket operation error: ' . $e->getMessage()
        );

        $error = 'The operation could not be completed. Please try again.';
    }
}

// Display confirmation messages.
if (isset($_GET['updated'])) {
    $success = 'Ticket details updated successfully.';

} elseif (isset($_GET['status_updated'])) {
    $success = 'Ticket status updated successfully.';

} elseif (isset($_GET['message_sent'])) {
    $success = 'Your message was sent successfully.';
}

// Reload ticket details.
$stmt = $pdo->prepare(
    'SELECT tickets.*, users.full_name, users.email
     FROM tickets
     INNER JOIN users ON tickets.user_id = users.id
     WHERE tickets.id = :ticket_id
     LIMIT 1'
);

$stmt->execute(['ticket_id' => $ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: /index.php');
    exit;
}

// Retrieve the ticket conversation.
$messageStmt = $pdo->prepare(
    'SELECT ticket_messages.*,
            users.full_name,
            users.role
     FROM ticket_messages
     INNER JOIN users
        ON ticket_messages.user_id = users.id
     WHERE ticket_messages.ticket_id = :ticket_id
     ORDER BY ticket_messages.created_at ASC,
              ticket_messages.id ASC'
);

$messageStmt->execute(['ticket_id' => $ticketId]);
$messages = $messageStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$priorityClasses = [
    'Low' => 'bg-secondary-subtle text-secondary',
    'Medium' => 'bg-info-subtle text-info-emphasis',
    'High' => 'bg-warning-subtle text-warning-emphasis',
    'Urgent' => 'bg-danger-subtle text-danger'
];

$statusClasses = [
    'Open' => 'bg-warning-subtle text-warning-emphasis',
    'In Progress' => 'bg-info-subtle text-info-emphasis',
    'Resolved' => 'bg-success-subtle text-success',
    'Closed' => 'bg-secondary-subtle text-secondary'
];

$priorityClass = $priorityClasses[$ticket['priority']]
    ?? 'bg-secondary-subtle text-secondary';

$statusClass = $statusClasses[$ticket['status']]
    ?? 'bg-secondary-subtle text-secondary';
?>

<!-- Page Heading -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">
            Ticket #<?= (int) $ticket['id'] ?>
        </h3>
        <p class="text-muted mb-0">
            View your support request and communicate with the support team.
        </p>
    </div>

    <a href="/index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>
        Back to Dashboard
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success" role="alert">
        <?= e($success) ?>
    </div>
<?php endif; ?>

<div class="row g-4">

    <!-- Main Ticket Area -->
    <div class="col-lg-8">

        <!-- Ticket Information -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">

                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <h4 class="fw-bold mb-0">
                        <?= e($ticket['title']) ?>
                    </h4>

                    <span class="badge rounded-pill px-3 py-2 <?= e($statusClass) ?>">
                        <?= e($ticket['status']) ?>
                    </span>
                </div>

                <hr>

                <h6 class="fw-bold mb-3">Issue Description</h6>

                <p class="text-secondary" style="white-space: pre-wrap;"><?= e($ticket['description']) ?></p>

                <?php if (!empty($ticket['screenshot_path'])): ?>
                    <hr>

                    <h6 class="fw-bold mb-3">
                        <i class="bi bi-paperclip me-1"></i>
                        Attached Screenshot
                    </h6>

                    <a
                        href="<?= e($ticket['screenshot_path']) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <img
                            src="<?= e($ticket['screenshot_path']) ?>"
                            class="img-fluid rounded border"
                            style="max-height: 350px;"
                            alt="Ticket screenshot"
                        >
                    </a>
                <?php endif; ?>

            </div>
        </div>

        <!-- Admin-Only Edit Ticket Details -->
        <?php if ($isAdmin): ?>
            <div class="card border-0 shadow-sm mb-4" id="edit-ticket">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-pencil-square me-2 text-primary"></i>
                        Edit Ticket Details
                    </h5>
                </div>

                <div class="card-body p-4">

                    <form method="POST"
                          action="/view_ticket.php?id=<?= (int) $ticketId ?>">

                        <?= csrf_field() ?>

                        <input type="hidden"
                               name="action"
                               value="update_details">

                        <div class="mb-3">
                            <label for="title" class="form-label fw-semibold">
                                Issue Title
                            </label>

                            <input
                                type="text"
                                id="title"
                                name="title"
                                class="form-control"
                                maxlength="255"
                                required
                                value="<?= e($ticket['title']) ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label for="description"
                                   class="form-label fw-semibold">
                                Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                class="form-control"
                                rows="5"
                                required
                            ><?= e($ticket['description']) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="priority"
                                   class="form-label fw-semibold">
                                Priority
                            </label>

                            <select id="priority"
                                    name="priority"
                                    class="form-select"
                                    required>

                                <?php foreach (['Low', 'Medium', 'High', 'Urgent'] as $priority): ?>
                                    <option
                                        value="<?= e($priority) ?>"
                                        <?= $ticket['priority'] === $priority ? 'selected' : '' ?>
                                    >
                                        <?= e($priority) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            Save Ticket Changes
                        </button>

                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Ticket Conversation -->
        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-chat-dots me-2 text-primary"></i>
                    Ticket Conversation
                </h5>
            </div>

            <div class="card-body p-4">

                <?php if (empty($messages)): ?>
                    <p class="text-muted mb-0">
                        No messages have been sent for this ticket yet.
                    </p>
                <?php else: ?>

                    <?php foreach ($messages as $message): ?>
                        <?php
                        $messageFromAdmin = $message['role'] === 'admin';
                        ?>

                        <div class="border rounded p-3 mb-3
                            <?= $messageFromAdmin ? 'bg-light' : 'bg-white' ?>">

                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">

                                <div>
                                    <strong>
                                        <?= e($message['full_name']) ?>
                                    </strong>

                                    <?php if ($messageFromAdmin): ?>
                                        <span class="badge bg-primary ms-1">
                                            Support Team
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary ms-1">
                                            Client
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <small class="text-muted">
                                    <?= e(date(
                                        'M d, Y g:i A',
                                        strtotime($message['created_at'])
                                    )) ?>
                                </small>
                            </div>

                            <?php if ($message['message_type'] === 'no_longer_needed'): ?>
                                <div class="alert alert-warning py-2 mb-2">
                                    <strong>
                                        <i class="bi bi-info-circle me-1"></i>
                                        Client no longer needs assistance
                                    </strong>
                                </div>
                            <?php endif; ?>

                            <p class="mb-0" style="white-space: pre-wrap;"><?= e($message['message']) ?></p>

                        </div>
                    <?php endforeach; ?>

                <?php endif; ?>

            </div>
        </div>

        <!-- Send Message -->
        <div class="card border-0 shadow-sm mb-4" id="send-message" tabindex="-1">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-reply me-2 text-primary"></i>
                    <?= $isAdmin ? 'Reply to Client' : 'Send a Message to Support' ?>
                </h5>
            </div>

            <div class="card-body p-4">

                <?php if (!$isAdmin): ?>
                    <p class="text-muted small">
                        Use this section to communicate with the support team.
                        You can also let us know if you no longer need assistance.
                    </p>
                <?php endif; ?>

                <form method="POST"
                      action="/view_ticket.php?id=<?= (int) $ticketId ?>">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="action"
                           value="send_message">

                    <?php if (!$isAdmin): ?>
                        <div class="mb-3">
                            <label for="message_type"
                                   class="form-label fw-semibold">
                                Message Type
                            </label>

                            <select
                                id="message_type"
                                name="message_type"
                                class="form-select"
                                required
                            >
                                <option value="message">
                                    General Message
                                </option>

                                <option value="no_longer_needed">
                                    I No Longer Need Assistance
                                </option>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden"
                               name="message_type"
                               value="message">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="message"
                               class="form-label fw-semibold">
                            <?= $isAdmin ? 'Your Reply' : 'Your Message' ?>
                        </label>

                        <textarea
                            id="message"
                            name="message"
                            class="form-control"
                            rows="4"
                            maxlength="5000"
                            placeholder="<?= $isAdmin
                                ? 'Type your reply to the client...'
                                : 'Type your message to the support team...' ?>"
                            required
                        ></textarea>

                        <small class="text-muted">
                            Maximum 5,000 characters.
                        </small>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i>
                        Send Message
                    </button>

                </form>
            </div>
        </div>

    </div>

    <!-- Ticket Details and Status -->
    <div class="col-lg-4">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">Ticket Information</h5>

                <p class="mb-3">
                    <strong>Submitted by:</strong><br>
                    <?= e($ticket['full_name']) ?>
                </p>

                <p class="mb-3">
                    <strong>Email:</strong><br>
                    <?= e($ticket['email']) ?>
                </p>

                <p class="mb-3">
                    <strong>Priority:</strong><br>
                    <span class="badge rounded-pill px-3 py-2 <?= e($priorityClass) ?>">
                        <?= e($ticket['priority']) ?>
                    </span>
                </p>

                <p class="mb-3">
                    <strong>Current Status:</strong><br>
                    <span class="badge rounded-pill px-3 py-2 <?= e($statusClass) ?>">
                        <?= e($ticket['status']) ?>
                    </span>
                </p>

                <p class="mb-3">
                    <strong>Submitted:</strong><br>
                    <?= e(date('M d, Y', strtotime($ticket['created_at']))) ?>
                </p>

                <p class="mb-0">
                    <strong>Last Updated:</strong><br>
                    <?= e(date('M d, Y', strtotime($ticket['updated_at']))) ?>
                </p>

            </div>
        </div>

        <!-- Admin-Only Status Management -->
        <?php if ($isAdmin): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-2">
                        <i class="bi bi-arrow-repeat me-2 text-primary"></i>
                        Ticket Status
                    </h5>

                    <p class="text-muted small">
                        Manage the progress of this support request.
                        The client will receive an email when the ticket
                        is changed to Resolved.
                    </p>

                    <form method="POST"
                          action="/view_ticket.php?id=<?= (int) $ticketId ?>">

                        <?= csrf_field() ?>

                        <input type="hidden"
                               name="action"
                               value="update_status">

                        <div class="mb-3">
                            <label for="status"
                                   class="form-label fw-semibold">
                                Select Status
                            </label>

                            <select
                                id="status"
                                name="status"
                                class="form-select"
                                required
                            >
                                <?php foreach (['Open', 'In Progress', 'Resolved', 'Closed'] as $status): ?>
                                    <option
                                        value="<?= e($status) ?>"
                                        <?= $ticket['status'] === $status ? 'selected' : '' ?>
                                    >
                                        <?= e($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-check-circle me-1"></i>
                            Update Ticket Status
                        </button>

                    </form>

                </div>
            </div>
        <?php else: ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <h5 class="fw-bold mb-2">
                        <i class="bi bi-info-circle me-2 text-primary"></i>
                        Ticket Progress
                    </h5>

                    <p class="text-muted small mb-0">
                        Your support team manages ticket status and
                        resolution. Use the conversation section to
                        provide updates or let us know if you no longer
                        need assistance.
                    </p>

                </div>
            </div>

        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
