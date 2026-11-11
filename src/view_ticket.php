<?php
/**
 * SupportCare - View and Manage Support Tickets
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

// Handle ticket changes.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $action = $_POST['action'] ?? '';

    try {

        // EDIT TICKET DETAILS - OWNER OR ADMIN.
        if ($action === 'update_details') {

            if (!$isOwner && !$isAdmin) {
                http_response_code(403);
                exit('You are not authorized to edit this ticket.');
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

                if ($isAdmin && !$isOwner) {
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

                } else {
                    $update = $pdo->prepare(
                        'UPDATE tickets
                         SET title = :title,
                             description = :description,
                             priority = :priority
                         WHERE id = :ticket_id
                           AND user_id = :user_id'
                    );

                    $update->execute([
                        'title' => $title,
                        'description' => $description,
                        'priority' => $priority,
                        'ticket_id' => $ticketId,
                        'user_id' => $currentUserId
                    ]);
                }

                header(
                    'Location: /view_ticket.php?id=' .
                    $ticketId . '&updated=1'
                );
                exit;
            }
        }

        // UPDATE TICKET STATUS.
        elseif ($action === 'update_status') {

            $newStatus = $_POST['status'] ?? '';

            $allowedStatuses = $isAdmin
                ? ['Open', 'In Progress', 'Resolved', 'Closed']
                : ['Open', 'Resolved', 'Closed'];

            if (!in_array($newStatus, $allowedStatuses, true)) {
                $error = 'You are not permitted to select that ticket status.';

            } else {

                if ($isAdmin) {
                    $update = $pdo->prepare(
                        'UPDATE tickets
                         SET status = :status
                         WHERE id = :ticket_id'
                    );

                    $update->execute([
                        'status' => $newStatus,
                        'ticket_id' => $ticketId
                    ]);

                } else {
                    $update = $pdo->prepare(
                        'UPDATE tickets
                         SET status = :status
                         WHERE id = :ticket_id
                           AND user_id = :user_id'
                    );

                    $update->execute([
                        'status' => $newStatus,
                        'ticket_id' => $ticketId,
                        'user_id' => $currentUserId
                    ]);
                }

                if (
                    $update->rowCount() === 0 &&
                    $ticket['status'] !== $newStatus
                ) {
                    $error = 'The ticket status could not be updated.';

                } else {

                    // Dashboard modal requests return to the dashboard.
                    if (($_POST['return_to'] ?? '') === 'dashboard') {
                        header('Location: /index.php?status_updated=1');
                        exit;
                    }

                    // Normal ticket-page status updates stay on the ticket.
                    header(
                        'Location: /view_ticket.php?id=' .
                        $ticketId . '&status_updated=1'
                    );
                    exit;
                }
            }

        } else {
            $error = 'Invalid ticket management action.';
        }

    } catch (PDOException $e) {
        error_log('SupportCare ticket update error: ' . $e->getMessage());
        $error = 'The ticket could not be updated. Please try again.';
    }
}

// Display confirmation after successful redirect.
if (isset($_GET['updated'])) {
    $success = 'Ticket details updated successfully.';

} elseif (isset($_GET['status_updated'])) {
    $success = 'Ticket status updated successfully.';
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
            View and manage your support request.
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

    <!-- Ticket Information -->
    <div class="col-lg-8">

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

        <!-- Edit Ticket Details -->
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

        <!-- Status Management -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <h5 class="fw-bold mb-2">
                    <i class="bi bi-arrow-repeat me-2 text-primary"></i>
                    Ticket Status
                </h5>

                <?php if ($isAdmin): ?>
                    <p class="text-muted small">
                        As an administrator, you can manage the progress of this support request.
                    </p>
                <?php else: ?>
                    <p class="text-muted small">
                        If your issue has been resolved or you no longer need assistance, you can update your ticket here.
                    </p>
                <?php endif; ?>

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

                        <select id="status"
                                name="status"
                                class="form-select"
                                required>

                            <?php
                            $pageStatuses = $isAdmin
                                ? ['Open', 'In Progress', 'Resolved', 'Closed']
                                : ['Open', 'Resolved', 'Closed'];
                            ?>

                            <?php foreach ($pageStatuses as $status): ?>
                                <option
                                    value="<?= e($status) ?>"
                                    <?= $ticket['status'] === $status ? 'selected' : '' ?>
                                >
                                    <?= $status === 'Open' && !$isAdmin
                                        ? 'Open / Reopen Ticket'
                                        : e($status) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-check-circle me-1"></i>
                        Update Ticket Status
                    </button>

                </form>

                <?php if (!$isAdmin): ?>
                    <hr>

                    <div class="small text-muted">
                        <strong>Resolved:</strong>
                        Your issue has been fixed.

                        <br><br>

                        <strong>Closed:</strong>
                        You no longer need support for this request.

                        <br><br>

                        <strong>Open / Reopen:</strong>
                        You still need assistance or the issue has returned.
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
