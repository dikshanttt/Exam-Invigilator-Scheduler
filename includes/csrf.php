<?php
/**
 * Session-based CSRF Protection Helpers
 */

declare(strict_types=1);

/**
 * Generate or retrieve the current session's CSRF token.
 */
function generate_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
        session_start();
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Return an HTML hidden input containing the CSRF token.
 */
function csrf_field(): string
{
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify a submitted CSRF token against the session token.
 */
function verify_csrf_token(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}

/**
 * Validate CSRF token for POST requests; halt or redirect on failure.
 */
function require_valid_csrf(string $redirectRoute = 'dashboard'): void
{
    $submitted = $_POST['csrf_token'] ?? null;
    if (!verify_csrf_token(is_string($submitted) ? $submitted : null)) {
        set_flash('error', 'Security verification failed (invalid or expired form token). Please try again.');
        redirect($redirectRoute);
    }
}
