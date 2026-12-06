<?php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="row justify-content-center align-items-center"
     style="min-height: 75vh;">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4 p-md-5">

                <h3 class="card-title text-center mb-4 text-primary fw-bold">
                    Sign In
                </h3>

                <?php if (!empty($authNotice)): ?>
                    <div class="alert alert-warning" role="alert">
                        <?= e($authNotice) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/login.php">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            required
                            autocomplete="email"
                            value="<?= e($email ?? '') ?>"
                            placeholder="admin@supportcare.com"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                        >
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary w-100 py-2 mb-3 fw-semibold"
                    >
                        Sign In
                    </button>

                    <div class="text-center">
                        <small class="text-muted">
                            Don't have an account?
                            <a
                                href="/register.php"
                                class="text-decoration-none fw-semibold"
                            >
                                Register
                            </a>
                        </small>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
