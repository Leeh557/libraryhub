<?php

declare(strict_types=1);

/**
 * Global helper functions for LibraryHub
 */

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header("Location: {$url}");
    exit;
}

function baseUrl(string $path = ''): string
{
    Config::load();
    $base = rtrim(Config::get('APP_URL', 'http://localhost/libraryhub/public'), '/');
    return $base . '/' . ltrim($path, '/');
}

function formatDate(?string $date): string
{
    return $date ? date('M j, Y', strtotime($date)) : '-';
}

function formatMoney(float $amount): string
{
    return 'TZS ' . number_format($amount, 2);
}

function roleName(int $roleId): string
{
    return match ($roleId) {
        1 => 'Admin',
        2 => 'Librarian',
        3 => 'Member',
        default => 'Unknown',
    };
}

function statusBadge(string $status): string
{
    $class = match ($status) {
        'active', 'available', 'returned', 'paid', 'fulfilled' => 'success',
        'borrowed', 'pending' => 'warning',
        'inactive', 'unavailable', 'suspended', 'overdue', 'pending fine' => 'danger',
        'cancelled', 'expired', 'archived', 'waived' => 'muted',
        default => 'default',
    };

    return "<span class=\"badge badge-{$class}\">" . e(ucfirst($status)) . "</span>";
}

function currentPage(): string
{
    return basename($_SERVER['PHP_SELF']);
}

function isActivePage(string $page): string
{
    return currentPage() === $page ? 'active' : '';
}

function old(string $key, array $data = []): string
{
    $value = $_POST[$key] ?? $data[$key] ?? '';
    return e((string) $value);
}

function showError(string $message): void
{
    echo "<div class='alert alert-danger'>" . e($message) . "</div>";
}

function showSuccess(string $message): void
{
    echo "<div class='alert alert-success'>" . e($message) . "</div>";
}

function requireAuth(): void
{
    if (!Session::isLoggedIn()) {
        Session::setFlash('error', 'Please log in to continue.');
        redirect(baseUrl('public/login.php'));
    }
}

function requireRole(int $roleId): void
{
    requireAuth();

    if (!Session::hasRole($roleId)) {
        Session::setFlash('error', 'You do not have permission to access that page.');
        redirect(baseUrl('public/dashboard.php'));
    }
}

function requireAdminOrLibrarian(): void
{
    requireAuth();

    $roleId = Session::getRoleId();
    if ($roleId !== 1 && $roleId !== 2) {
        Session::setFlash('error', 'You do not have permission to access that page.');
        redirect(baseUrl('public/dashboard.php'));
    }
}

function getUserDisplayName(): string
{
    return Session::get('email', 'User');
}
