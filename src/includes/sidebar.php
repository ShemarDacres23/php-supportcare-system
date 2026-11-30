<?php
$current_page = basename($_SERVER['PHP_SELF']);

$is_auth_page = in_array(
    $current_page,
    ['login.php', 'register.php'],
    true
);

$flashMessage = get_flash();

if (isset($_SESSION['user_id']) && !$is_auth_page):
?>

<aside class="sidebar-modern p-3 d-none d-md-flex flex-column">
    <div class="sidebar-nav">

        <small class="text-uppercase text-muted fw-bold fs-7 px-3 mb-2 d-block">
            Main Menu
        </small>

        <ul class="nav flex-column gap-1">

            <li class="nav-item">
                <a
                    class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>"
                    href="/index.php"
                >
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a
                    class="nav-link <?= $current_page === 'create_ticket.php' ? 'active' : '' ?>"
                    href="/create_ticket.php"
                >
                    <i class="bi bi-plus-circle-fill"></i>
                    <span>Submit Ticket</span>
                </a>
            </li>

            <?php if (
                isset($_SESSION['user_role']) &&
                $_SESSION['user_role'] === 'admin'
            ): ?>

            <li class="nav-item">
                <a
                    class="nav-link <?= $current_page === 'manage_users.php' ? 'active' : '' ?>"
                    href="/manage_users.php"
                >
                    <i class="bi bi-people-fill"></i>
                    <span>Manage Users</span>
                </a>
            </li>

            <?php endif; ?>

        </ul>
    </div>

    <!-- Sidebar Footer / Profile Card -->
    <div class="bg-light rounded-3 p-3 mt-auto border">

        <div class="d-flex align-items-center gap-2">

            <div class="avatar-circle bg-primary text-white">
                <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
            </div>

            <div class="overflow-hidden">

                <h6 class="mb-0 text-truncate fs-7 fw-bold">
                    <?= e($_SESSION['user_name']) ?>
                </h6>

                <span class="badge bg-secondary-subtle text-secondary fs-8">
                    <?= ucfirst(e($_SESSION['user_role'])) ?>
                </span>

            </div>
        </div>
    </div>

</aside>

<main class="flex-grow-1 p-4 overflow-y-auto">

<?php else: ?>

<main class="w-100 p-4">

<?php endif; ?>

<?php if ($flashMessage !== null): ?>

    <div
        class="alert alert-<?= e($flashMessage['type']) ?> alert-dismissible fade show shadow-sm"
        role="alert"
    >

        <?= e($flashMessage['message']) ?>

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
            aria-label="Close"
        ></button>

    </div>

<?php endif; ?>