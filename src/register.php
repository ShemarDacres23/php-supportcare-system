<?php
require_once __DIR__ . '/db.php';

// Feedback messages shown to the user.
$error = '';
$success = false;

// Preserve non-sensitive form values if validation fails.
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 1. Check that required fields are supplied.
    if ($full_name === '' || $email === '' ||
        $password === '' || $confirm_password === '') {
        $error = 'Please complete all required fields.';

    // 2. Validate the full name.
    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $error = 'Your full name must be between 2 and 100 characters.';

    // 3. Validate the email address on the server.
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
              strlen($email) > 150) {
        $error = 'Please enter a valid email address.';

    // 4. Require a stronger minimum password length.
    } elseif (strlen($password) < 8) {
        $error = 'Your password must contain at least 8 characters.';

    // 5. Make sure both password entries match.
    } elseif ($password !== $confirm_password) {
        $error = 'The passwords do not match. Please try again.';

    } else {
        try {
            // Use a prepared statement to check for duplicate emails.
            $check = $pdo->prepare(
                'SELECT id FROM users WHERE email = ?'
            );
            $check->execute([$email]);

            if ($check->fetch()) {
                $error = 'That email address is already registered.';
            } else {
                // Never store the original password in the database.
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // New registrations receive the regular user role.
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password, role)
                     VALUES (?, ?, ?, 'user')"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $hashed_password
                ]);

                $success = true;

                // Clear the form values after successful registration.
                $full_name = '';
                $email = '';
            }
        } catch (PDOException $e) {
            // Log technical details on the server, not in the browser.
            error_log('Registration failed: ' . $e->getMessage());
            $error = 'We could not complete registration right now. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="row justify-content-center align-items-center"
     style="min-height: 75vh;">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4 p-md-5">

                <h3 class="card-title text-center mb-4 text-primary fw-bold">
                    Create an Account
                </h3>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success" role="status">
                        Registration successful!
                        <a href="/login.php">Sign in to your account</a>.
                    </div>
                <?php endif; ?>

                <form method="POST" action="/register.php">
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold">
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
                            value="<?= htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="John Doe"
                        >
                    </div>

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
                            maxlength="150"
                            autocomplete="email"
                            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="john@example.com"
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

                    <button type="submit"
                            class="btn btn-primary w-100 py-2 mb-3 fw-semibold">
                        Register
                    </button>

                    <div class="text-center">
                        <small class="text-muted">
                            Already have an account?
                            <a href="/login.php"
                               class="text-decoration-none fw-semibold">
                                Sign In
                            </a>
                        </small>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
