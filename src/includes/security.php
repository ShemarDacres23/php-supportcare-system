<?php
/**
 * SupportCare - Central Security Functions
 */

/**
 * Generate or retrieve the current session's CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Generate a hidden CSRF input for HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') .
        '">';
}

/**
 * Validate a submitted CSRF token.
 */
function verify_csrf_token(): bool
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    return is_string($submittedToken) &&
        is_string($sessionToken) &&
        $submittedToken !== '' &&
        $sessionToken !== '' &&
        hash_equals($sessionToken, $submittedToken);
}

/**
 * Require a valid CSRF token for state-changing POST requests.
 */
function require_valid_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
        !verify_csrf_token()) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page and try again.');
    }
}

/**
 * Safely escape values before displaying them in HTML.
 */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
