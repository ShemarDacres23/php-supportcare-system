<?php
$current_page = basename($_SERVER['PHP_SELF']);

$is_auth_page = in_array(
    $current_page,
    ['login.php', 'register.php'],
    true
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SupportCare Corporate IT Solutions</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark navbar-modern sticky-top shadow-sm">
    <div class="container-fluid px-3 px-md-4">

        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold"
           href="/index.php">

            <div class="bg-white text-primary rounded-2 p-1 px-2 d-inline-flex align-items-center justify-content-center">
                <i class="bi bi-shield-check fs-5"></i>
            </div>

            <span>
                SupportCare
                <span class="fw-light fs-6 opacity-75">IT Solutions</span>
            </span>
        </a>

        <div class="d-flex align-items-center gap-3">

            <?php if (isset($_SESSION['user_id'])): ?>

                <!-- Mobile navigation toggle -->
                <button
                    class="btn btn-outline-light d-md-none mobile-nav-toggle"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#mobileSidebar"
                    aria-controls="mobileSidebar"
                    aria-label="Open navigation menu"
                >
                    <i class="bi bi-list fs-4"></i>
                </button>

                <!-- User profile dropdown -->
                <div class="dropdown">

                    <button
                        class="btn btn-link text-white text-decoration-none dropdown-toggle d-flex align-items-center gap-2 p-0"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >
                        <div class="avatar-circle bg-white text-primary fw-bold">
                            <?= e(strtoupper(substr($_SESSION['user_name'], 0, 1))) ?>
                        </div>

                        <span class="d-none d-md-inline font-semibold">
                            <?= e($_SESSION['user_name']) ?>
                        </span>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">

                        <li>
                            <h6 class="dropdown-header">
                                Signed in as
                                <strong><?= e(ucfirst($_SESSION['user_role'])) ?></strong>
                            </h6>
                        </li>

                        <li>
                            <hr class="dropdown-divider">
                        </li>

                        <li>
                            <form method="POST" action="/logout.php" class="m-0">
                                <?= csrf_field() ?>

                                <button
                                    type="submit"
                                    class="dropdown-item text-danger d-flex align-items-center gap-2"
                                >
                                    <i class="bi bi-box-arrow-right"></i>
                                    Sign Out
                                </button>
                            </form>
                        </li>

                    </ul>
                </div>

            <?php else: ?>

                <?php if ($current_page === 'login.php'): ?>

                    <a href="/register.php"
                       class="btn btn-light btn-sm fw-semibold px-3">
                        Register
                    </a>

                <?php elseif ($current_page === 'register.php'): ?>

                    <a href="/login.php"
                       class="btn btn-light btn-sm fw-semibold px-3">
                        Sign In
                    </a>

                <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>
</nav>

<div class="container-fluid p-0">
    <div class="d-flex">
