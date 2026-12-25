<?php
// includes/functions.php
// Small helper functions used by many pages.

// Escape text before printing it in HTML (stops XSS - Chapter 7).
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Send the browser to another page of our project and stop.
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Flash message: saved now, shown once on the next page.
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
}

// CSRF protection (Chapter 7): every form carries a secret token.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(403);
        exit('Invalid request. Please go back, refresh the page and try again.');
    }
}

// The dashboard of each role.
function dashboard_path(string $role): string
{
    return '/pages/' . $role . '/dashboard.php';
}
