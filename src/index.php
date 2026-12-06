<?php
/**
 * SupportCare - Help Desk Dashboard
 */

require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'], $_SESSION['user_role'])) {
    header('Location: /login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$isAdmin = $_SESSION['user_role'] === 'admin';

try {
    if ($isAdmin) {
        $stmt = $pdo->query(
            'SELECT tickets.*, users.full_name, users.email
             FROM tickets
             INNER JOIN users ON tickets.user_id = users.id
             ORDER BY tickets.created_at DESC'
        );
    } else {
        $stmt = $pdo->prepare(
            'SELECT tickets.*, users.full_name, users.email
             FROM tickets
             INNER JOIN users ON tickets.user_id = users.id
             WHERE tickets.user_id = :user_id
             ORDER BY tickets.created_at DESC'
        );

        $stmt->execute(['user_id' => $userId]);
    }

    $tickets = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('SupportCare dashboard error: ' . $e->getMessage());
    http_response_code(500);
    exit('The dashboard could not be loaded. Please try again later.');
}

// Dashboard statistics.
$totalTickets = count($tickets);

$openTickets = count(array_filter(
    $tickets,
    fn($ticket) => $ticket['status'] === 'Open'
));

$inProgressTickets = count(array_filter(
    $tickets,
    fn($ticket) => $ticket['status'] === 'In Progress'
));

$resolvedTickets = count(array_filter(
    $tickets,
    fn($ticket) => $ticket['status'] === 'Resolved'
));

$closedTickets = count(array_filter(
    $tickets,
    fn($ticket) => $ticket['status'] === 'Closed'
));

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$priorityClasses = [
    'Urgent' => 'bg-danger-subtle text-danger border border-danger-subtle',
    'High' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
    'Medium' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
    'Low' => 'bg-secondary-subtle text-secondary border border-secondary-subtle'
];

$statusClasses = [
    'Open' => 'bg-warning-subtle text-warning-emphasis',
    'In Progress' => 'bg-info-subtle text-info-emphasis',
    'Resolved' => 'bg-success-subtle text-success',
    'Closed' => 'bg-secondary-subtle text-secondary'
];

$statusDots = [
    'Open' => 'bg-warning',
    'In Progress' => 'bg-info',
    'Resolved' => 'bg-success',
    'Closed' => 'bg-secondary'
];

$allowedStatuses = $isAdmin
    ? ['Open', 'In Progress', 'Resolved', 'Closed']
    : ['Open', 'Resolved', 'Closed'];
?>

<!-- Dashboard Heading -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Help Desk Overview</h3>
        <p class="text-muted mb-0">
            <?= $isAdmin
                ? 'Monitor and manage support requests across the system.'
                : 'Create, track and manage your support requests.' ?>
        </p>
    </div>

    <a href="/create_ticket.php"
       class="btn btn-primary px-3 shadow-sm d-inline-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i>
        Create New Ticket
    </a>
</div>

<!-- Dashboard Statistics -->
<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box bg-primary-subtle text-primary">
                    <i class="bi bi-ticket-detailed-fill"></i>
                </div>
                <div>
                    <span class="text-muted fs-7 fw-semibold">Total Tickets</span>
                    <h4 class="fw-bold mb-0 mt-1"><?= $totalTickets ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box bg-warning-subtle text-warning">
                    <i class="bi bi-exclamation-diamond-fill"></i>
                </div>
                <div>
                    <span class="text-muted fs-7 fw-semibold">Open Issues</span>
                    <h4 class="fw-bold mb-0 mt-1"><?= $openTickets ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box bg-info-subtle text-info">
                    <i class="bi bi-arrow-repeat"></i>
                </div>
                <div>
                    <span class="text-muted fs-7 fw-semibold">In Progress</span>
                    <h4 class="fw-bold mb-0 mt-1"><?= $inProgressTickets ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box bg-success-subtle text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div>
                    <span class="text-muted fs-7 fw-semibold">Resolved</span>
                    <h4 class="fw-bold mb-0 mt-1"><?= $resolvedTickets ?></h4>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Ticket Table -->
<div class="card border-0 shadow-sm rounded-3 overflow-hidden">

    <!-- Search and Filter -->
    <div class="card-header bg-white py-3 border-0">
        <div class="row align-items-center g-3">

            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control bg-light border-start-0"
                        placeholder="Search ticket title or requester..."
                    >
                </div>
            </div>

            <div class="col-md-6 text-md-end">
                <select id="statusFilter"
                        class="form-select bg-light w-auto ms-md-auto">
                    <option value="">All Statuses</option>
                    <option value="Open">Open</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>

        </div>
    </div>

    <!-- Tickets Table -->
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0" id="ticketsTable">

            <thead>
                <tr>
                    <th>Ticket ID</th>

                    <?php if ($isAdmin): ?>
                        <th>Requested By</th>
                    <?php endif; ?>

                    <th>Issue Summary</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Date Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($tickets)): ?>

                <?php foreach ($tickets as $ticket): ?>
                    <?php
                    $ticketId = (int) $ticket['id'];
                    $ticketStatus = $ticket['status'];
                    $ticketPriority = $ticket['priority'];

                    $priorityClass = $priorityClasses[$ticketPriority]
                        ?? $priorityClasses['Low'];

                    $statusClass = $statusClasses[$ticketStatus]
                        ?? $statusClasses['Open'];

                    $statusDot = $statusDots[$ticketStatus]
                        ?? 'bg-secondary';
                    ?>

                    <tr data-status="<?= e($ticketStatus) ?>">

                        <td class="fw-bold text-secondary">
                            #TK-<?= str_pad(
                                (string) $ticketId,
                                4,
                                '0',
                                STR_PAD_LEFT
                            ) ?>
                        </td>

                        <?php if ($isAdmin): ?>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle bg-light text-primary border">
                                        <?= e(strtoupper(substr($ticket['full_name'], 0, 1))) ?>
                                    </div>

                                    <div>
                                        <div class="fw-semibold text-dark fs-7">
                                            <?= e($ticket['full_name']) ?>
                                        </div>
                                        <div class="text-muted fs-8">
                                            <?= e($ticket['email']) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        <?php endif; ?>

                        <td>
                            <a href="/view_ticket.php?id=<?= $ticketId ?>"
                               class="text-dark fw-semibold text-decoration-none hover-primary">
                                <?= e($ticket['title']) ?>
                            </a>

                            <?php if (!empty($ticket['screenshot_path'])): ?>
                                <i class="bi bi-paperclip text-muted ms-1"
                                   title="Has attachment"></i>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="badge rounded-pill px-2 py-2 <?= e($priorityClass) ?>">
                                <?= e($ticketPriority) ?>
                            </span>
                        </td>

                        <td>
                            <span class="d-inline-flex align-items-center">
                                <span class="status-dot <?= e($statusDot) ?>"></span>
                                <span class="badge rounded-pill <?= e($statusClass) ?>">
                                    <?= e($ticketStatus) ?>
                                </span>
                            </span>
                        </td>

                        <td class="text-muted fs-7">
                            <?= e(date(
                                'M d, Y',
                                strtotime($ticket['created_at'])
                            )) ?>
                        </td>

                        <!-- Actions Menu -->
                        <td class="text-end">
                            <div class="dropdown">
                                <button
                                    class="btn btn-sm btn-light border-0"
                                    type="button"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                    aria-label="Ticket actions"
                                >
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                                                
                                <ul class="dropdown-menu dropdown-menu-end border-0 shadow">

                                    <!-- Both clients and admins can view tickets -->
                                    <li>
                                        <a class="dropdown-item"
                                        href="/view_ticket.php?id=<?= $ticketId ?>">
                                            <i class="bi bi-eye me-2"></i>
                                            View Ticket
                                        </a>
                                    </li>

                                    <?php if ($isAdmin): ?>

                                        <!-- Admin-only actions -->
                                        <li>
                                            <a class="dropdown-item"
                                            href="/view_ticket.php?id=<?= $ticketId ?>#edit-ticket">
                                                <i class="bi bi-pencil-square me-2"></i>
                                                Edit Ticket
                                            </a>
                                        </li>

                                        <li>
                                            <button
                                                type="button"
                                                class="dropdown-item"
                                                data-bs-toggle="modal"
                                                data-bs-target="#updateStatusModal"
                                                data-ticket-id="<?= $ticketId ?>"
                                                data-ticket-title="<?= e($ticket['title']) ?>"
                                                data-current-status="<?= e($ticketStatus) ?>"
                                            >
                                                <i class="bi bi-arrow-repeat me-2"></i>
                                                Update Status
                                            </button>
                                        </li>

                                        <li><hr class="dropdown-divider"></li>

                                        <li>
                                            <form
                                                method="POST"
                                                action="/delete_ticket.php"
                                                onsubmit="return confirm('Are you sure you want to delete this ticket? This action cannot be undone.');"
                                            >
                                                <?= csrf_field() ?>

                                                <input type="hidden"
                                                    name="id"
                                                    value="<?= $ticketId ?>">

                                                <button type="submit"
                                                        class="dropdown-item text-danger">
                                                    <i class="bi bi-trash me-2"></i>
                                                    Delete Ticket
                                                </button>
                                            </form>
                                        </li>

                                    <?php else: ?>

                                        <!-- Client-only action -->
                                        <li>
                                            <a class="dropdown-item"
                                            href="/view_ticket.php?id=<?= $ticketId ?>#send-message">
                                                <i class="bi bi-chat-dots me-2"></i>
                                                Send Message
                                            </a>
                                        </li>

                                    <?php endif; ?>

                                </ul>

                            </div>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="<?= $isAdmin ? 7 : 6 ?>"
                        class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                        <strong>No tickets registered yet.</strong>
                        <p class="small mb-0 mt-2">
                            Create a new ticket to get started.
                        </p>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<!-- Reusable Update Status Modal -->
<div class="modal fade"
     id="updateStatusModal"
     tabindex="-1"
     aria-labelledby="updateStatusModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="updateStatusModalLabel">
                        <i class="bi bi-arrow-repeat text-primary me-2"></i>
                        Update Ticket Status
                    </h5>
                    <p class="text-muted small mb-0 mt-1">
                        Change the status of this support request.
                    </p>
                </div>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>

            <form method="POST"
                  id="updateStatusForm"
                  action="/index.php">

                <?= csrf_field() ?>

                <input type="hidden" name="action" value="update_status">

                <!-- Return to dashboard after saving -->
                <input type="hidden" name="return_to" value="dashboard">

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label text-muted small">
                            Ticket
                        </label>

                        <div class="fw-semibold" id="modalTicketTitle">
                            Select a ticket
                        </div>

                        <div class="text-muted small" id="modalTicketId"></div>
                    </div>

                    <div class="mb-3">
                        <label for="modalTicketStatus"
                               class="form-label fw-semibold">
                            New Status
                        </label>

                        <select class="form-select"
                                id="modalTicketStatus"
                                name="status"
                                required>

                            <?php foreach ($allowedStatuses as $status): ?>
                                <option value="<?= e($status) ?>">
                                    <?= e($status) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <?php if (!$isAdmin): ?>
                        <div class="alert alert-light border small mb-0">
                            <i class="bi bi-info-circle text-primary me-1"></i>
                            You can reopen your ticket if you need further assistance.
                        </div>
                    <?php endif; ?>

                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2 me-1"></i>
                        Save Status
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- Dashboard JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Search and status filtering.
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');

    const tableRows = document.querySelectorAll(
        '#ticketsTable tbody tr[data-status]'
    );

    function filterTable() {
        const query = searchInput.value.toLowerCase().trim();
        const selectedStatus = statusFilter.value.toLowerCase();

        tableRows.forEach(function (row) {
            const text = row.textContent.toLowerCase();
            const rowStatus = (row.dataset.status || '').toLowerCase();

            const matchesSearch = text.includes(query);
            const matchesStatus =
                selectedStatus === '' || rowStatus === selectedStatus;

            row.style.display =
                matchesSearch && matchesStatus ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);

    // Populate the reusable status modal.
    const statusModal = document.getElementById('updateStatusModal');

    if (statusModal) {
        statusModal.addEventListener('show.bs.modal', function (event) {

            const trigger = event.relatedTarget;

            if (!trigger) {
                return;
            }

            const ticketId = trigger.getAttribute('data-ticket-id');
            const ticketTitle = trigger.getAttribute('data-ticket-title');
            const currentStatus = trigger.getAttribute('data-current-status');

            const form = document.getElementById('updateStatusForm');
            const titleElement = document.getElementById('modalTicketTitle');
            const idElement = document.getElementById('modalTicketId');
            const statusSelect = document.getElementById('modalTicketStatus');

            if (!/^[1-9][0-9]*$/.test(ticketId || '')) {
                event.preventDefault();
                return;
            }

            form.action = '/view_ticket.php?id=' + ticketId;

            titleElement.textContent = ticketTitle || 'Support request';

            idElement.textContent = 'Ticket #TK-' +
                ticketId.padStart(4, '0');

            statusSelect.value = currentStatus;

            if (statusSelect.value !== currentStatus) {
                statusSelect.selectedIndex = 0;
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
