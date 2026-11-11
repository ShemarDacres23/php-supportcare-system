<?php
require_once __DIR__ . '/db.php';

$error = '';
$email = '';

// Retrieve a message from an expired, restricted or unavailable account.
$authNotice = $_SESSION['auth_notice'] ?? '';
unset($_SESSION['auth_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email !== '' && $password !== '') {
        try {
            $stmt = $pdo->prepare(
                'SELECT * FROM users WHERE email = ? LIMIT 1'
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                if ((int) $user['is_active'] !== 1) {
                    $error = 'This account has been restricted by an administrator.';

                } elseif (password_verify($password, $user['password'])) {
                    // Prevent session fixation after successful authentication.
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['role'];

                    // Create a fresh CSRF token for the authenticated session.
                    unset($_SESSION['csrf_token']);

                    header('Location: /index.php');
                    exit;

                } else {
                    $error = 'Invalid email or password.';
                }

            } else {
                $error = 'Invalid email or password.';
            }

        } catch (PDOException $e) {
            error_log('SupportCare login database error: ' . $e->getMessage());

            $error = 'We could not complete your sign-in right now. Please try again.';
        }

    } else {
        $error = 'Please fill in all fields.';
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="row justify-content-center align-items-center"
     style="min-height: 75vh;">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4 p-md-5">

                <h3 class="card-title text-center mb-4 text-primary fw-bold">
                    Sign In
                </h3>

                <?php if ($authNotice !== ''): ?>
                    <div class="alert alert-warning" role="alert">
                        <?= e($authNotice) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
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
                            value="<?= e($email) ?>"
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
