<?php
require_once __DIR__ . '/db.php';

// Only administrators may access this page.
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header('Location: /index.php');
    exit;
}

$currentAdminId = (int) $_SESSION['user_id'];
$error = '';
$success = '';
$allowedRoles = ['user', 'admin'];

// Process account changes securely through POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $fullName = trim($_POST['full_name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'user';

            if ($fullName === '' || $email === '' || $password === '') {
                throw new RuntimeException('All fields are required.');
            }

            if (strlen($fullName) > 100) {
                throw new RuntimeException('Name must not exceed 100 characters.');
            }

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 150
            ) {
                throw new RuntimeException('Enter a valid email address.');
            }

            if (strlen($password) < 8) {
                throw new RuntimeException('Password must contain at least 8 characters.');
            }

            if (!in_array($role, $allowedRoles, true)) {
                throw new RuntimeException('Invalid account role.');
            }

            $check = $pdo->prepare(
                'SELECT id FROM users WHERE email = ? LIMIT 1'
            );
            $check->execute([$email]);

            if ($check->fetch()) {
                throw new RuntimeException('That email address is already registered.');
            }

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO users
                    (full_name, email, password, role, is_active)
                 VALUES (?, ?, ?, ?, 1)'
            );

            $stmt->execute([
                $fullName,
                $email,
                $hashedPassword,
                $role
            ]);

            $success = 'User account created successfully.';

        } elseif ($action === 'update') {
            $userId = filter_var(
                $_POST['user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $fullName = trim($_POST['full_name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $role = $_POST['role'] ?? '';
            $newPassword = $_POST['password'] ?? '';

            if (!$userId || $userId < 1) {
                throw new RuntimeException('Invalid user account.');
            }

            if ($fullName === '' || $email === '') {
                throw new RuntimeException('Name and email are required.');
            }

            if (strlen($fullName) > 100) {
                throw new RuntimeException('Name must not exceed 100 characters.');
            }

            if (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 150
            ) {
                throw new RuntimeException('Enter a valid email address.');
            }

            if (!in_array($role, $allowedRoles, true)) {
                throw new RuntimeException('Invalid account role.');
            }

            if (
                $userId === $currentAdminId &&
                $role !== 'admin'
            ) {
                throw new RuntimeException(
                    'You cannot remove your own administrator role.'
                );
            }

            if ($newPassword !== '' && strlen($newPassword) < 8) {
                throw new RuntimeException(
                    'A new password must contain at least 8 characters.'
                );
            }

            $existingUser = $pdo->prepare(
                'SELECT id FROM users WHERE id = ? LIMIT 1'
            );
            $existingUser->execute([$userId]);

            if (!$existingUser->fetch()) {
                throw new RuntimeException('User account not found.');
            }

            $emailCheck = $pdo->prepare(
                'SELECT id FROM users
                 WHERE email = ? AND id <> ?
                 LIMIT 1'
            );
            $emailCheck->execute([$email, $userId]);

            if ($emailCheck->fetch()) {
                throw new RuntimeException('That email address is already in use.');
            }

            if ($newPassword !== '') {
                $hashedPassword = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET full_name = ?, email = ?, role = ?, password = ?
                     WHERE id = ?'
                );

                $stmt->execute([
                    $fullName,
                    $email,
                    $role,
                    $hashedPassword,
                    $userId
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET full_name = ?, email = ?, role = ?
                     WHERE id = ?'
                );

                $stmt->execute([
                    $fullName,
                    $email,
                    $role,
                    $userId
                ]);
            }

            if ($userId === $currentAdminId) {
                $_SESSION['user_name'] = $fullName;
                $_SESSION['user_role'] = $role;
            }

            $success = 'User account updated successfully.';

        } elseif ($action === 'toggle_status') {
            $userId = filter_var(
                $_POST['user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$userId || $userId < 1) {
                throw new RuntimeException('Invalid user account.');
            }

            if ($userId === $currentAdminId) {
                throw new RuntimeException(
                    'You cannot restrict your own account.'
                );
            }

            $stmt = $pdo->prepare(
                'SELECT id, is_active
                 FROM users
                 WHERE id = ?
                 LIMIT 1'
            );
            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch();

            if (!$targetUser) {
                throw new RuntimeException('User account not found.');
            }

            $newStatus = ((int) $targetUser['is_active'] === 1) ? 0 : 1;

            $update = $pdo->prepare(
                'UPDATE users SET is_active = ? WHERE id = ?'
            );
            $update->execute([$newStatus, $userId]);

            $success = $newStatus === 1
                ? 'User account activated successfully.'
                : 'User account restricted successfully.';

        } elseif ($action === 'delete') {
            $userId = filter_var(
                $_POST['user_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$userId || $userId < 1) {
                throw new RuntimeException('Invalid user account.');
            }

            if ($userId === $currentAdminId) {
                throw new RuntimeException(
                    'You cannot delete your own administrator account.'
                );
            }

            // Check account existence and ticket count.
            $stmt = $pdo->prepare(
                'SELECT
                    u.id,
                    COUNT(t.id) AS ticket_count
                 FROM users u
                 LEFT JOIN tickets t ON t.user_id = u.id
                 WHERE u.id = ?
                 GROUP BY u.id'
            );

            $stmt->execute([$userId]);
            $targetUser = $stmt->fetch();

            if (!$targetUser) {
                throw new RuntimeException('User account not found.');
            }

            // Protect all existing support ticket records.
            if ((int) $targetUser['ticket_count'] > 0) {
                throw new RuntimeException(
                    'This account cannot be deleted because it has support tickets. Restrict the account instead to preserve its ticket history.'
                );
            }

            // Delete only accounts with no associated tickets.
            $delete = $pdo->prepare(
                'DELETE FROM users WHERE id = ?'
            );

            $delete->execute([$userId]);

            $success = 'User account deleted successfully.';

        } else {
            throw new RuntimeException('Invalid user management action.');
        }

    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();

    } catch (PDOException $exception) {
        error_log(
            'User management database error: ' .
            $exception->getMessage()
        );

        $error = 'The account could not be updated. Please check the information and try again.';
    }
}

// Retrieve users and their ticket counts.
$userQuery = $pdo->query(
    "SELECT
        u.id,
        u.full_name,
        u.email,
        u.role,
        u.is_active,
        u.created_at,
        COUNT(t.id) AS ticket_count
     FROM users u
     LEFT JOIN tickets t ON t.user_id = u.id
     GROUP BY
        u.id,
        u.full_name,
        u.email,
        u.role,
        u.is_active,
        u.created_at
     ORDER BY u.created_at DESC"
);

$users = $userQuery->fetchAll();

// Retrieve ticket information for ticket-view modals.
$ticketQuery = $pdo->query(
    'SELECT id, user_id, title, priority, status, created_at
     FROM tickets
     ORDER BY created_at DESC'
);

$ticketsByUser = [];

foreach ($ticketQuery->fetchAll() as $ticket) {
    $ticketsByUser[(int) $ticket['user_id']][] = $ticket;
}

// Calculate account totals.
$totalUsers = count($users);
$activeUsers = 0;
$adminUsers = 0;

foreach ($users as $user) {
    if ((int) $user['is_active'] === 1) {
        $activeUsers++;
    }

    if ($user['role'] === 'admin') {
        $adminUsers++;
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!-- Page heading -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">User Management</h3>
        <p class="text-muted mb-0">
            Manage accounts, permissions and user support tickets.
        </p>
    </div>

    <button
        class="btn btn-primary"
        type="button"
        data-bs-toggle="modal"
        data-bs-target="#addUserModal"
    >
        <i class="bi bi-person-plus-fill me-1"></i>
        Add New User
    </button>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger shadow-sm" role="alert">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success shadow-sm" role="alert">
        <?= e($success) ?>
    </div>
<?php endif; ?>

<!-- Account summary cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body">
                <div class="text-muted small">Total Accounts</div>
                <h3 class="fw-bold mb-0"><?= $totalUsers ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body">
                <div class="text-muted small">Active Accounts</div>
                <h3 class="fw-bold text-success mb-0"><?= $activeUsers ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body">
                <div class="text-muted small">Administrator Accounts</div>
                <h3 class="fw-bold text-primary mb-0"><?= $adminUsers ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- User table -->
<div class="card border-0 shadow-sm rounded-3 overflow-hidden">

    <div class="card-body border-bottom">
        <div class="row g-3 align-items-center">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>

                    <input
                        type="search"
                        id="userSearch"
                        class="form-control bg-light border-start-0"
                        placeholder="Search by name or email..."
                    >
                </div>
            </div>

            <div class="col-md-5">
                <select id="roleFilter" class="form-select bg-light">
                    <option value="">All Roles</option>
                    <option value="admin">Administrators</option>
                    <option value="user">Users</option>
                </select>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0" id="usersTable">
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Tickets</th>
                    <th>Joined Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                    $userId = (int) $user['id'];
                    $isActive = (int) $user['is_active'] === 1;
                    $isCurrentAdmin = $userId === $currentAdminId;
                    $hasTickets = (int) $user['ticket_count'] > 0;
                    ?>

                    <tr class="user-row" data-role="<?= e($user['role']) ?>">
                        <td class="fw-bold text-secondary">
                            #USR-<?= str_pad(
                                (string) $userId,
                                3,
                                '0',
                                STR_PAD_LEFT
                            ) ?>
                        </td>

                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle bg-light text-primary border">
                                    <?= e(strtoupper(substr($user['full_name'], 0, 1))) ?>
                                </div>

                                <span class="fw-semibold text-dark">
                                    <?= e($user['full_name']) ?>
                                </span>

                                <?php if ($isCurrentAdmin): ?>
                                    <span class="badge bg-light text-muted border">
                                        You
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td><?= e($user['email']) ?></td>

                        <td>
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="badge bg-primary-subtle text-primary border">
                                    Administrator
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    User
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($isActive): ?>
                                <span class="badge bg-success-subtle text-success border">
                                    Active
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border">
                                    Restricted
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#ticketsModal<?= $userId ?>"
                            >
                                <?= (int) $user['ticket_count'] ?>
                                <i class="bi bi-eye ms-1"></i>
                            </button>
                        </td>

                        <td class="text-muted small">
                            <?= $user['created_at']
                                ? e(date('M d, Y', strtotime($user['created_at'])))
                                : '—' ?>
                        </td>

                        <td class="text-end">
                            <div class="dropdown">
                                <button
                                    class="btn btn-sm btn-light border-0"
                                    type="button"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                    aria-label="User actions"
                                >
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>

                                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                    <li>
                                        <button
                                            class="dropdown-item"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editUserModal<?= $userId ?>"
                                        >
                                            <i class="bi bi-pencil-square me-2 text-primary"></i>
                                            Edit User
                                        </button>
                                    </li>

                                    <?php if (!$isCurrentAdmin): ?>
                                        <li><hr class="dropdown-divider"></li>

                                        <li>
                                            <form method="POST" action="/manage_users.php">
                                                <?= csrf_field() ?>

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="toggle_status"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= $userId ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="dropdown-item text-<?= $isActive ? 'warning' : 'success' ?>"
                                                    onclick="return confirm('<?= $isActive
                                                        ? 'Restrict this account? The user will no longer be able to log in.'
                                                        : 'Activate this account?' ?>')"
                                                >
                                                    <i class="bi bi-<?= $isActive ? 'lock' : 'unlock' ?> me-2"></i>
                                                    <?= $isActive
                                                        ? 'Restrict Account'
                                                        : 'Activate Account' ?>
                                                </button>
                                            </form>
                                        </li>

                                        <li><hr class="dropdown-divider"></li>

                                        <li>
                                            <?php if ($hasTickets): ?>
                                                <button
                                                    type="button"
                                                    class="dropdown-item text-muted"
                                                    disabled
                                                    title="This account has support tickets."
                                                >
                                                    <i class="bi bi-shield-lock me-2"></i>
                                                    Delete Unavailable
                                                </button>
                                            <?php else: ?>
                                                <form method="POST" action="/manage_users.php">
                                                    <?= csrf_field() ?>

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="delete"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="user_id"
                                                        value="<?= $userId ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="dropdown-item text-danger"
                                                        onclick="return confirm('Permanently delete this account? This action cannot be undone.')"
                                                    >
                                                        <i class="bi bi-trash me-2"></i>
                                                        Delete User
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($users) === 0): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            No user accounts found.
                        </td>
                    </tr>
                <?php endif; ?>

                <tr id="noUsersFound" style="display:none;">
                    <td colspan="8" class="text-center py-4 text-muted">
                        No users match your search.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Add user modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="/manage_users.php">
                <?= csrf_field() ?>

                <input type="hidden" name="action" value="add">

                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Add New User</h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"
                    ></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input
                            type="text"
                            name="full_name"
                            class="form-control"
                            maxlength="100"
                            required
                            placeholder="Jane Doe"
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            maxlength="150"
                            required
                            placeholder="jane@supportcare.com"
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                            required
                            placeholder="At least 8 characters"
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="user" selected>User</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit user modals -->
<?php foreach ($users as $user): ?>
    <?php
    $userId = (int) $user['id'];
    $isCurrentAdmin = $userId === $currentAdminId;
    ?>

    <div
        class="modal fade"
        id="editUserModal<?= $userId ?>"
        tabindex="-1"
        aria-hidden="true"
    >
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <form method="POST" action="/manage_users.php">
                    <?= csrf_field() ?>

                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="user_id" value="<?= $userId ?>">

                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold">Edit User</h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close"
                        ></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Full Name</label>
                            <input
                                type="text"
                                name="full_name"
                                class="form-control"
                                maxlength="100"
                                value="<?= e($user['full_name']) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email Address</label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                maxlength="150"
                                value="<?= e($user['email']) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Role</label>

                            <select
                                name="role"
                                class="form-select"
                                <?= $isCurrentAdmin ? 'disabled' : '' ?>
                            >
                                <option
                                    value="user"
                                    <?= $user['role'] === 'user' ? 'selected' : '' ?>
                                >
                                    User
                                </option>

                                <option
                                    value="admin"
                                    <?= $user['role'] === 'admin' ? 'selected' : '' ?>
                                >
                                    Administrator
                                </option>
                            </select>

                            <?php if ($isCurrentAdmin): ?>
                                <input
                                    type="hidden"
                                    name="role"
                                    value="admin"
                                >

                                <small class="text-muted">
                                    You cannot change your own administrator role.
                                </small>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                New Password
                            </label>

                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Leave blank to keep current password"
                            >

                            <small class="text-muted">
                                Minimum 8 characters if changing the password.
                            </small>
                        </div>
                    </div>

                    <div class="modal-footer bg-light">
                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >
                            Cancel
                        </button>

                        <button type="submit" class="btn btn-primary">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- User ticket modals -->
<?php foreach ($users as $user): ?>
    <?php
    $userId = (int) $user['id'];
    $userTickets = $ticketsByUser[$userId] ?? [];
    ?>

    <div
        class="modal fade"
        id="ticketsModal<?= $userId ?>"
        tabindex="-1"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <div>
                        <h5 class="modal-title fw-bold mb-1">User Tickets</h5>

                        <small class="text-muted">
                            <?= e($user['full_name']) ?>
                        </small>
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"
                    ></button>
                </div>

                <div class="modal-body">
                    <?php if (count($userTickets) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Ticket</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th></th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($userTickets as $ticket): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">
                                                    #TK-<?= str_pad(
                                                        (string) $ticket['id'],
                                                        4,
                                                        '0',
                                                        STR_PAD_LEFT
                                                    ) ?>
                                                </div>

                                                <small class="text-muted">
                                                    <?= e($ticket['title']) ?>
                                                </small>
                                            </td>

                                            <td><?= e($ticket['priority']) ?></td>
                                            <td><?= e($ticket['status']) ?></td>

                                            <td class="small text-muted">
                                                <?= e(date(
                                                    'M d, Y',
                                                    strtotime($ticket['created_at'])
                                                )) ?>
                                            </td>

                                            <td>
                                                <a
                                                    href="/view_ticket.php?id=<?= (int) $ticket['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary"
                                                >
                                                    View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                            This user has not submitted any tickets.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Search and role filtering -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('userSearch');
    const roleFilter = document.getElementById('roleFilter');
    const rows = document.querySelectorAll('.user-row');
    const noUsersFound = document.getElementById('noUsersFound');

    function filterUsers() {
        const search = searchInput.value.toLowerCase().trim();
        const selectedRole = roleFilter.value;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.textContent.toLowerCase();
            const rowRole = row.dataset.role;

            const matchesSearch = rowText.includes(search);
            const matchesRole =
                selectedRole === '' || rowRole === selectedRole;

            const visible = matchesSearch && matchesRole;

            row.style.display = visible ? '' : 'none';

            if (visible) {
                visibleCount++;
            }
        });

        if (noUsersFound) {
            noUsersFound.style.display =
                visibleCount === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterUsers);
    roleFilter.addEventListener('change', filterUsers);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
