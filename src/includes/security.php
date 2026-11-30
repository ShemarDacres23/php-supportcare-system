<?php
/**
 * SupportCare - Central Security and Flash Message Functions
 */

/**
 * Generate or retrieve the current CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Generate a hidden CSRF form field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') .
        '">';
}

/**
 * Verify the submitted CSRF token.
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
 * Reject requests with an invalid CSRF token.
 */
function require_valid_csrf(): void
{
    if (
        $_SERVER['REQUEST_METHOD'] !== 'POST' ||
        !verify_csrf_token()
    ) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page and try again.');
    }
}

/**
 * Escape output to prevent HTML injection.
 */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/**
 * Store a one-time flash message in the session.
 *
 * Allowed types: success, danger, warning, info.
 */
function set_flash(string $type, string $message): void
{
    $allowedTypes = ['success', 'danger', 'warning', 'info'];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Retrieve and remove the one-time flash message.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $flash = $_SESSION['flash_message'];

    unset($_SESSION['flash_message']);

    if (
        !is_array($flash) ||
        !isset($flash['type'], $flash['message'])
    ) {
        return null;
    }

    return $flash;
}