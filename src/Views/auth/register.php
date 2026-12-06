<?php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="row justify-content-center align-items-center"
     style="min-height: 75vh;">

    <div class="col-md-6 col-lg-5">

        <div class="card shadow-sm border-0 rounded-4">

            <div class="card-body p-4 p-md-5">

                <h3 class="card-title text-center mb-4 text-primary fw-bold">
                    Create an Account
                </h3>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" role="status">
                        Registration successful!
                        <a href="/login.php">Sign in to your account</a>.
                    </div>
                <?php endif; ?>

                <form method="POST" action="/register.php">

                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="full_name"
                               class="form-label fw-semibold">
                            Full Name
                        </label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            class="form-control"
                            required
                            minlength="2"
                            maxlength="100"
                            autocomplete="name"
                            value="<?= e($full_name ?? '') ?>"
                            placeholder="John Doe"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="email"
                               class="form-label fw-semibold">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            required
                            maxlength="150"
                            autocomplete="email"
                            value="<?= e($email ?? '') ?>"
                            placeholder="john@example.com"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="password"
                               class="form-label fw-semibold">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="At least 8 characters"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password"
                               class="form-label fw-semibold">
                            Confirm Password
                        </label>

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-control"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Enter the same password again"
                        >
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary w-100 py-2 mb-3 fw-semibold"
                    >
                        Register
                    </button>

                    <div class="text-center">
                        <small class="text-muted">
                            Already have an account?

                            <a
                                href="/login.php"
                                class="text-decoration-none fw-semibold"
                            >
                                Sign In
                            </a>
                        </small>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
