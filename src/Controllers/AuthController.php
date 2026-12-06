<?php

/**
 * SupportCare MVC - Authentication Controller
 *
 * Handles login and registration processing.
 * Presentation and form rendering remain in the Views layer.
 */

require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../includes/mailer.php';

class AuthController
{
    private User $userModel;

    public function __construct(PDO $pdo)
    {
        $this->userModel = new User($pdo);
    }

    /**
     * Authenticate an existing user.
     */
    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        if ($email === '' || $password === '') {
            return [
                'success' => false,
                'error' => 'Please fill in all fields.'
            ];
        }

        try {
            $user = $this->userModel->findByEmail($email);

            if (!$user) {
                return [
                    'success' => false,
                    'error' => 'Invalid email or password.'
                ];
            }

            if ((int) $user['is_active'] !== 1) {
                return [
                    'success' => false,
                    'error' => 'This account has been restricted by an administrator.'
                ];
            }

            if (!$this->userModel->verifyPassword(
                $password,
                $user['password']
            )) {
                return [
                    'success' => false,
                    'error' => 'Invalid email or password.'
                ];
            }

            // Prevent session fixation.
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];

            // Generate a fresh CSRF token for the authenticated session.
            unset($_SESSION['csrf_token']);

            return [
                'success' => true,
                'redirect' => '/index.php'
            ];

        } catch (PDOException $exception) {
            error_log(
                'SupportCare login database error: ' .
                $exception->getMessage()
            );

            return [
                'success' => false,
                'error' => 'We could not complete your sign-in right now. Please try again.'
            ];
        }
    }

    /**
     * Register a new client account.
     */
    public function register(
        string $fullName,
        string $email,
        string $password,
        string $confirmPassword
    ): array {
        $fullName = trim($fullName);
        $email = strtolower(trim($email));

        if (
            $fullName === '' ||
            $email === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {
            return [
                'success' => false,
                'error' => 'Please complete all required fields.'
            ];
        }

        if (strlen($fullName) < 2 || strlen($fullName) > 100) {
            return [
                'success' => false,
                'error' => 'Your full name must be between 2 and 100 characters.'
            ];
        }

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {
            return [
                'success' => false,
                'error' => 'Please enter a valid email address.'
            ];
        }

        if (strlen($password) < 8) {
            return [
                'success' => false,
                'error' => 'Your password must contain at least 8 characters.'
            ];
        }

        if ($password !== $confirmPassword) {
            return [
                'success' => false,
                'error' => 'The passwords do not match. Please try again.'
            ];
        }

        try {
            if ($this->userModel->emailExists($email)) {
                return [
                    'success' => false,
                    'error' => 'That email address is already registered.'
                ];
            }

            // Public registration must only create client accounts.
            $this->userModel->create(
                $fullName,
                $email,
                $password,
                'user'
            );

            // Send welcome email after the account has been created.
            // Email failure must not undo successful registration.
            $safeName = htmlspecialchars(
                $fullName,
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

            $plainBody = "Hello {$fullName},\n\n"
                . "Your SupportCare account has been created successfully.\n"
                . "You can now sign in to submit support tickets "
                . "and track your technical issues.\n\n"
                . "Thank you for choosing SupportCare Corporate IT Solutions.\n\n"
                . "Best regards,\n"
                . "SupportCare Support Team";

            send_supportcare_email(
                $email,
                $fullName,
                'Welcome to SupportCare',
                $htmlBody,
                $plainBody
            );

            // Rotate the token after successful registration.
            unset($_SESSION['csrf_token']);

            return [
                'success' => true,
                'message' => 'Registration successful!'
            ];

        } catch (PDOException $exception) {
            error_log(
                'SupportCare registration database error: ' .
                $exception->getMessage()
            );

            if ($exception->getCode() === '23000') {
                $error = 'That email address is already registered.';
            } else {
                $error = 'We could not complete registration right now. Please try again.';
            }

            return [
                'success' => false,
                'error' => $error
            ];

        } catch (RuntimeException $exception) {
            error_log(
                'SupportCare registration error: ' .
                $exception->getMessage()
            );

            return [
                'success' => false,
                'error' => 'We could not complete registration right now. Please try again.'
            ];
        }
    }
}
