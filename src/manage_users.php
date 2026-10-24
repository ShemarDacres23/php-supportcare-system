<?php
require_once __DIR__ . '/db.php';

// Security: Only Admin allowed
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: /index.php");
    exit;
}

$error = '';
$success = '';

// Handle Actions (Add, Update, Delete, Toggle Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ADD USER
    if ($action === 'add') {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];

        if (!empty($full_name) && !empty($email) && !empty($password)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = "Email address is already registered.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
                if ($stmt->execute([$full_name, $email, $hashed_password, $role])) {
                    $success = "User successfully added!";
                } else {
                    $error = "Failed to add user.";
                }
            }
        } else {
            $error = "All fields are required to add a user.";
        }
    }

    // UPDATE USER
    elseif ($action === 'update') {
        $user_id = $_POST['user_id'];
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $new_password = $_POST['password'] ?? '';

        if (!empty($full_name) && !empty($email)) {
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, password = ? WHERE id = ?");
                $stmt->execute([$full_name, $email, $role, $hashed_password, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$full_name, $email, $role, $user_id]);
            }
            $success = "User successfully updated!";
        } else {
            $error = "Name and email cannot be empty.";
        }
    }
}

// Handle GET Actions (Toggle Restriction & Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $target_id = $_GET['id'];
    $get_action = $_GET['action'];

    // Prevent admin from deleting or restricting themselves
    if ($target_id == $_SESSION['user_id']) {
        $error = "You cannot modify your own active admin status.";
    } else {
        if ($get_action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$target_id]);
            $success = "User deleted successfully.";
        } elseif ($get_action === 'toggle_restrict') {
            // Fetch current status
            $stmt = $pdo->prepare("SELECT is_active FROM users WHERE id = ?");
            $stmt->execute([$target_id]);
            $u = $stmt->fetch();
            if ($u) {
                $new_status = ($u['is_active'] == 1) ? 0 : 1;
                $update = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                $update->execute([$new_status, $target_id]);
                $success = "User status updated successfully.";
            }
        }
    }
}

// Fetch all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">User Management</h3>
        <p class="text-muted mb-0">Add, edit, restrict, or remove user accounts.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus-fill me-1"></i> Add New User
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger shadow-sm"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success shadow-sm"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- Users Table Card -->
<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-bold text-secondary">#USR-<?= str_pad($u['id'], 3, '0', STR_PAD_LEFT) ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle bg-light text-primary border">
                                    <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                </div>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($u['full_name']) ?></span>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <span class="badge bg-<?= $u['role'] === 'admin' ? 'primary' : 'secondary' ?>-subtle text-<?= $u['role'] === 'admin' ? 'primary' : 'secondary' ?> border">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!isset($u['is_active']) || $u['is_active'] == 1): ?>
                                <span class="badge bg-success-subtle text-success border">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger border">Restricted</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted fs-7"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                    <li>
                                        <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $u['id'] ?>">
                                            <i class="bi bi-pencil-square me-2 text-primary"></i> Edit User
                                        </button>
                                    </li>
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <li>
                                            <a class="dropdown-item text-<?= (isset($u['is_active']) && $u['is_active'] == 0) ? 'success' : 'warning' ?>" href="manage_users.php?action=toggle_restrict&id=<?= $u['id'] ?>">
                                                <i class="bi bi-slash-circle me-2"></i> <?= (isset($u['is_active']) && $u['is_active'] == 0) ? 'Unrestrict' : 'Restrict' ?>
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="manage_users.php?action=delete&id=<?= $u['id'] ?>" onclick="return confirm('Are you sure you want to delete this user? All their tickets will also be deleted.')">
                                                <i class="bi bi-trash me-2"></i> Delete User
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>

                    <!-- Edit User Modal for each user -->
                    <div class="modal fade" id="editUserModal<?= $u['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content border-0 shadow">
                                <form method="POST" action="manage_users.php">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <div class="modal-header bg-light">
                                        <h5 class="modal-title fw-bold">Edit User: <?= htmlspecialchars($u['full_name']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Full Name</label>
                                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($u['full_name']) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Email Address</label>
                                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($u['email']) ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Role</label>
                                            <select name="role" class="form-select">
                                                <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">New Password <small class="text-muted">(Leave blank to keep current)</small></label>
                                            <input type="password" name="password" class="form-control" placeholder="••••••••">
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="manage_users.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required placeholder="Jane Doe">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="jane@supportcare.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required placeholder="At least 6 characters">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Role</label>
                        <select name="role" class="form-select">
                            <option value="user" selected>User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>