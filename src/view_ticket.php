<?php
/**
 * SupportCare - View and Manage Support Tickets
 * MVC entry point: request handling is delegated to TicketController.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Controllers/TicketController.php';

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

$ticketController = new TicketController($pdo);
$error = '';
$success = '';

// Load the ticket and enforce ownership before processing any action.
$details = $ticketController->getTicketDetails($ticketId, $currentUserId, $isAdmin);
if (!$details['success']) {
    if (($details['error'] ?? '') === 'You are not authorized to view this ticket.') {
        http_response_code(403);
    } elseif (($details['error'] ?? '') === 'Ticket not found.') {
        http_response_code(404);
    }
    header('Location: /index.php');
    exit;
}

$ticket = $details['ticket'];
$messages = $details['messages'];

// Handle state-changing actions through the controller.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $result = ['success' => false, 'error' => 'Invalid ticket management action.'];

    if ($action === 'update_details') {
        if (!$isAdmin) {
            http_response_code(403);
            exit('Only administrators can edit ticket details.');
        }
        $result = $ticketController->updateDetails($ticketId, $_POST);
        if ($result['success']) {
            header('Location: /view_ticket.php?id=' . $ticketId . '&updated=1');
            exit;
        }
    } elseif ($action === 'update_status') {
        if (!$isAdmin) {
            http_response_code(403);
            exit('Only administrators can change ticket status.');
        }
        $result = $ticketController->updateStatus($ticketId, (string) ($_POST['status'] ?? ''));
        if ($result['success']) {
            if (($_POST['return_to'] ?? '') === 'dashboard') {
                header('Location: /index.php?status_updated=1');
                exit;
            }
            header('Location: /view_ticket.php?id=' . $ticketId . '&status_updated=1');
            exit;
        }
    } elseif ($action === 'send_message') {
        $result = $ticketController->sendMessage($ticketId, $currentUserId, $isAdmin, $_POST);
        if ($result['success']) {
            header('Location: /view_ticket.php?id=' . $ticketId . '&message_sent=1');
            exit;
        }
    }

    $error = $result['error'] ?? 'The operation could not be completed. Please try again.';
}

// Display confirmation messages after redirects.
if (isset($_GET['updated'])) {
    $success = 'Ticket details updated successfully.';
} elseif (isset($_GET['status_updated'])) {
    $success = 'Ticket status updated successfully.';
} elseif (isset($_GET['message_sent'])) {
    $success = 'Your message was sent successfully.';
}

// Reload ticket and conversation after a failed submission or successful GET.
$details = $ticketController->getTicketDetails($ticketId, $currentUserId, $isAdmin);
if (!$details['success']) {
    header('Location: /index.php');
    exit;
}
$ticket = $details['ticket'];
$messages = $details['messages'];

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
