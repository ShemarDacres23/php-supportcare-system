<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}

$ticket_id = $_GET['id'] ?? null;
if (!$ticket_id) {
    header("Location: /index.php");
    exit;
}

// Handle Status Updates (Admin Only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['user_role'] === 'admin') {
    $new_status = $_POST['status'];
    $updateStmt = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    $updateStmt->execute([$new_status, $ticket_id]);
}

$stmt = $pdo->prepare("SELECT tickets.*, users.full_name, users.email FROM tickets JOIN users ON tickets.user_id = users.id WHERE tickets.id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    echo "<div class='alert alert-danger m-4'>Ticket not found.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Security Check: If user is not admin and doesn't own the ticket, block access
if ($_SESSION['user_role'] !== 'admin' && $ticket['user_id'] != $_SESSION['user_id']) {
    echo "<div class='alert alert-danger m-4'>Access Denied: You do not have permission to view this ticket.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Ticket #<?= $ticket['id'] ?>: <?= htmlspecialchars($ticket['title']) ?></h2>
    <a href="/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h5 class="card-title mb-3">Issue Description</h5>
                <p class="card-text"><?= nl2br(htmlspecialchars($ticket['description'])) ?></p>

                <?php if ($ticket['screenshot_path']): ?>
                    <hr>
                    <h6 class="mb-3">Attached Screenshot:</h6>
                    <a href="<?= $ticket['screenshot_path'] ?>" target="_blank">
                        <img src="<?= $ticket['screenshot_path'] ?>" class="img-fluid rounded border" style="max-height: 300px;" alt="Screenshot">
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h5 class="card-title mb-3">Details</h5>
                <p><strong>Submitted by:</strong> <?= htmlspecialchars($ticket['full_name']) ?> (<?= htmlspecialchars($ticket['email']) ?>)</p>
                <p><strong>Priority:</strong> <span class="badge bg-warning"><?= $ticket['priority'] ?></span></p>
                <p><strong>Status:</strong> <span class="badge bg-primary"><?= $ticket['status'] ?></span></p>
                <p><strong>Submitted on:</strong> <?= $ticket['created_at'] ?></p>

                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <hr>
                    <form method="POST" action="view_ticket.php?id=<?= $ticket['id'] ?>">
                        <label class="form-label"><strong>Update Status:</strong></label>
                        <select name="status" class="form-select mb-3">
                            <option value="Open" <?= $ticket['status'] === 'Open' ? 'selected' : '' ?>>Open</option>
                            <option value="In Progress" <?= $ticket['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="Resolved" <?= $ticket['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                            <option value="Closed" <?= $ticket['status'] === 'Closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                        <button type="submit" class="btn btn-success w-100">Save Changes</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>