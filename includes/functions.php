<?php
/**
 * Shared Application Helper Functions
 *
 * Provides HTML escaping, URL generation, flash messages,
 * date/time formatting, and reusable domain validation helpers.
 */

declare(strict_types=1);

/**
 * Escape output for safe HTML rendering (XSS prevention).
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an application URL routed through the root index.php.
 */
function route_url(string $route, array $params = []): string
{
    $route = ltrim($route, '/');
    $query = array_merge(['route' => $route], $params);
    return 'index.php?' . http_build_query($query);
}

/**
 * Build a URL for a static asset inside public/assets/.
 */
function asset_url(string $path): string
{
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $publicRoot = realpath(BASE_PATH . '/public');
    $prefix = $documentRoot === $publicRoot ? '/assets/' : '/public/assets/';
    return $prefix . ltrim($path, '/');
}

/**
 * Return the current route name (set by the front controller).
 */
function current_route(): string
{
    return defined('CURRENT_ROUTE') ? (string) CURRENT_ROUTE : 'dashboard';
}

/**
 * Check if the current route matches or starts with the given prefix.
 */
function is_active_route(string $prefix): bool
{
    $current = current_route();
    $prefix = trim($prefix, '/');

    if ($current === $prefix) {
        return true;
    }

    return str_starts_with($current, $prefix . '/');
}

/**
 * Redirect to another application route and terminate execution.
 */
function redirect(string $route, array $params = []): never
{
    header('Location: ' . route_url($route, $params));
    exit;
}

/**
 * Check whether the current HTTP request uses the POST method.
 */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Store a one-time flash message in the session.
 */
function set_flash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
        session_start();
    }

    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message from the session.
 *
 * @return array{type: string, message: string}|null
 */
function get_flash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    if (!is_array($flash) || !isset($flash['type'], $flash['message'])) {
        return null;
    }

    return [
        'type'    => (string) $flash['type'],
        'message' => (string) $flash['message'],
    ];
}

/**
 * Format a YYYY-MM-DD date string for display.
 */
function format_date(?string $date): string
{
    if ($date === null || trim($date) === '') {
        return '-';
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr(trim($date), 0, 10));
    if ($dt === false) {
        return e($date);
    }

    return $dt->format('d M Y');
}

/**
 * Format a TIME value (HH:MM or HH:MM:SS) as 12-hour readable time.
 */
function format_time(?string $time): string
{
    if ($time === null || trim($time) === '') {
        return '-';
    }

    $trimmed = trim($time);
    $dt = DateTimeImmutable::createFromFormat('H:i:s', $trimmed)
        ?: DateTimeImmutable::createFromFormat('H:i', $trimmed);

    if ($dt === false) {
        return e($trimmed);
    }

    return $dt->format('h:i A');
}

/**
 * Validate a strict YYYY-MM-DD calendar date.
 */
function is_valid_date(string $date): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Normalize an H:i or H:i:s time string to H:i:s, or return null if invalid.
 */
function normalize_time(string $time): ?string
{
    $time = trim($time);
    foreach (['H:i:s', 'H:i'] as $format) {
        $dt = DateTimeImmutable::createFromFormat($format, $time);
        if ($dt !== false && $dt->format($format) === $time) {
            return $dt->format('H:i:s');
        }
    }

    return null;
}

/**
 * Trim and lowercase a subject name for case-insensitive comparison.
 */
function normalize_subject(string $subject): string
{
    $collapsed = preg_replace('/\s+/', ' ', trim($subject));
    return mb_strtolower($collapsed ?? '', 'UTF-8');
}

/**
 * Return true if two subject names match (ignoring case and extra whitespace).
 */
function subjects_match(string $subjectA, string $subjectB): bool
{
    $normA = normalize_subject($subjectA);
    $normB = normalize_subject($subjectB);
    return $normA !== '' && $normA === $normB;
}

/**
 * Check whether two time intervals [startA, endA) and [startB, endB) overlap.
 * Implements: existing_start < new_end AND new_start < existing_end
 */
function times_overlap(string $startA, string $endA, string $startB, string $endB): bool
{
    $normStartA = normalize_time($startA);
    $normEndA = normalize_time($endA);
    $normStartB = normalize_time($startB);
    $normEndB = normalize_time($endB);

    if ($normStartA === null || $normEndA === null || $normStartB === null || $normEndB === null) {
        return false;
    }

    return $normStartA < $normEndB && $normStartB < $normEndA;
}

/**
 * Map a database status value to a CSS badge modifier class.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Active', 'Assigned' => 'badge-success',
        'Scheduled'          => 'badge-info',
        'Inactive'           => 'badge-muted',
        'Cancelled'          => 'badge-danger',
        default              => 'badge-muted',
    };
}

/**
 * Render a standard safe database error banner message.
 */
function safe_db_error_message(): string
{
    return 'A database error occurred. Please check that PostgreSQL is running and configured in .env.';
}
