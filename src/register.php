<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/mailer.php';

$error = '';
$success = false;

$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        $full_name === '' ||
        $email === '' ||
        $password === '' ||
        $confirm_password === ''
    ) {
        $error = 'Please complete all required fields.';

    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $error = 'Your full name must be between 2 and 100 characters.';

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 8) {
        $error = 'Your password must contain at least 8 characters.';

    } elseif ($password !== $confirm_password) {
        $error = 'The passwords do not match. Please try again.';

    } else {
        try {
            $check = $pdo->prepare(
                'SELECT id FROM users WHERE email = ?'
            );

            $check->execute([$email]);

            if ($check->fetch()) {
                $error = 'That email address is already registered.';

            } else {
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($hashed_password === false) {
                    throw new RuntimeException(
                        'Password hashing failed.'
                    );
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password, role)
                     VALUES (?, ?, ?, 'user')"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $hashed_password
                ]);

                /*
                 * Send welcome email after successful registration.
                 * Email failure must not affect account creation.
                 */

                $safeName = htmlspecialchars(
                    $full_name,
                    ENT_QUOTES,
                    'UTF-8'
                );

                $htmlBody = "
                    <div style='font-family: Arial, sans-serif;
                                color: #333;
                                line-height: 1.6;'>

                        <h2 style='color: #003B70;'>
                            Welcome to SupportCare!
                        </h2>

                        <p>Hello {$safeName},</p>

                        <p>
                            Your SupportCare account has been
                            created successfully.
                        </p>

                        <p>
                            You can now sign in to submit support
                            tickets and track your technical issues.
                        </p>

                        <p>
                            Thank you for choosing
                            SupportCare Corporate IT Solutions.
                        </p>

                        <p>
                            Best regards,<br>
                            <strong>SupportCare Support Team</strong>
                        </p>
                    </div>
                ";

                $plainBody = "Hello {$full_name},\n\n"
                    . "Your SupportCare account has been created successfully.\n"
                    . "You can now sign in to submit support tickets "
                    . "and track your technical issues.\n\n"
                    . "Thank you for choosing SupportCare Corporate IT Solutions.\n\n"
                    . "Best regards,\n"
                    . "SupportCare Support Team";

                send_supportcare_email(
                    $email,
                    $full_name,
                    'Welcome to SupportCare',
                    $htmlBody,
                    $plainBody
                );

                $success = true;

                $full_name = '';
                $email = '';

                // Rotate the token after successful registration.
                unset($_SESSION['csrf_token']);
            }

        } catch (PDOException $e) {
            error_log(
                'Registration failed: ' . $e->getMessage()
            );

            if ($e->getCode() === '23000') {
                $error = 'That email address is already registered.';
            } else {
                $error = 'We could not complete registration right now. Please try again.';
            }

        } catch (RuntimeException $e) {
            error_log(
                'Registration security error: ' . $e->getMessage()
            );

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
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success" role="status">
                        Registration successful!
                        <a href="/login.php">Sign in to your account</a>.
                    </div>
                <?php endif; ?>

                <form method="POST" action="/register.php">

                    <?= csrf_field() ?>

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
                            value="<?= e($full_name) ?>"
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
                            value="<?= e($email) ?>"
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
