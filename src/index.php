<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

// Fetch Tickets based on role authorization
if ($role === 'admin') {
    $stmt = $pdo->query("SELECT tickets.*, users.full_name, users.email FROM tickets JOIN users ON tickets.user_id = users.id ORDER BY tickets.created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT tickets.*, users.full_name, users.email FROM tickets JOIN users ON tickets.user_id = users.id WHERE tickets.user_id = ? ORDER BY tickets.created_at DESC");
    $stmt->execute([$user_id]);
}
$tickets = $stmt->fetchAll();

// Calculate Analytics Metrics
$total_tickets = count($tickets);
$open_tickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Open'));
$in_progress_tickets = count(array_filter($tickets, fn($t) => $t['status'] === 'In Progress'));
$resolved_tickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Resolved' || $t['status'] === 'Closed'));

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!-- Header Title & Call to Action -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold mb-1">Help Desk Overview</h3>
        <p class="text-muted mb-0">Manage, track, and resolve system issues effectively.</p>
    </div>
    <a href="/create_ticket.php" class="btn btn-primary px-3 shadow-sm d-inline-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i>
        <span>Create New Ticket</span>
    </a>
</div>

<!-- Modern Stat Cards Grid -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box bg-primary-subtle text-primary">
                    <i class="bi bi-ticket-detailed-fill"></i>
                </div>
                <div>
                    <span class="text-muted fs-7 fw-semibold">Total Tickets</span>
                    <h4 class="fw-bold mb-0 mt-1"><?= $total_tickets ?></h4>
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
                    <h4 class="fw-bold mb-0 mt-1"><?= $open_tickets ?></h4>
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
                    <h4 class="fw-bold mb-0 mt-1"><?= $in_progress_tickets ?></h4>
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
                    <h4 class="fw-bold mb-0 mt-1"><?= $resolved_tickets ?></h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Table Container -->
<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
    <!-- Filter and Search Header -->
    <div class="card-header bg-white py-3 border-0">
        <div class="row align-items-center g-3">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchInput" class="form-control bg-light border-start-0" placeholder="Search ticket title or requester...">
                </div>
            </div>
            <div class="col-md-6 text-md-end d-flex gap-2 justify-content-md-end">
                <select id="statusFilter" class="form-select bg-light w-auto">
                    <option value="">All Statuses</option>
                    <option value="Open">Open</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Table Content -->
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0" id="ticketsTable">
            <thead>
                <tr>
                    <th>Ticket ID</th>
                    <th>Requested By</th>
                    <th>Issue Summary</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Date Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($tickets) > 0): ?>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td class="fw-bold text-secondary">#TK-<?= str_pad($ticket['id'], 4, '0', STR_PAD_LEFT) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle bg-light text-primary border">
                                        <?= strtoupper(substr($ticket['full_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark fs-7"><?= htmlspecialchars($ticket['full_name']) ?></div>
                                        <div class="text-muted fs-8"><?= htmlspecialchars($ticket['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <a href="/view_ticket.php?id=<?= $ticket['id'] ?>" class="text-dark fw-semibold text-decoration-none hover-primary">
                                    <?= htmlspecialchars($ticket['title']) ?>
                                </a>
                                <?php if ($ticket['screenshot_path']): ?>
                                    <i class="bi bi-paperclip text-muted ms-1" title="Has attachment"></i>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                    $p_badge = match($ticket['priority']) {
                                        'Urgent' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                        'High' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                        'Medium' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                                        default => 'bg-secondary-subtle text-secondary border border-secondary-subtle'
                                    };
                                ?>
                                <span class="badge rounded-pill px-2.5 py-1.5 <?= $p_badge ?>">
                                    <?= $ticket['priority'] ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                    $s_dot = match($ticket['status']) {
                                        'Resolved' => 'bg-success',
                                        'In Progress' => 'bg-info',
                                        'Open' => 'bg-warning',
                                        default => 'bg-secondary'
                                    };
                                ?>
                                <span class="d-inline-flex align-items-center">
                                    <span class="status-dot <?= $s_dot ?>"></span>
                                    <span class="fw-semibold text-dark fs-7"><?= $ticket['status'] ?></span>
                                </span>
                            </td>
                            <td class="text-muted fs-7"><?= date('M d, Y', strtotime($ticket['created_at'])) ?></td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                        <li><a class="dropdown-item" href="/view_ticket.php?id=<?= $ticket['id'] ?>"><i class="bi bi-eye me-2"></i> View Ticket</a></li>
                                        <?php if ($role === 'admin'): ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="/delete_ticket.php?id=<?= $ticket['id'] ?>" onclick="return confirm('Delete this ticket?')"><i class="bi bi-trash me-2"></i> Delete</a></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            No tickets registered yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Client-side Search and Filter Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const tableRows = document.querySelectorAll('#ticketsTable tbody tr');

    function filterTable() {
        const query = searchInput.value.toLowerCase();
        const selectedStatus = statusFilter.value.toLowerCase();

        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const statusCell = row.children[4]?.textContent.toLowerCase() || '';

            const matchesSearch = text.includes(query);
            const matchesStatus = !selectedStatus || statusCell.includes(selectedStatus);

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    searchInput.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>