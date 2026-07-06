<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Config.php';

/**
 * Session management helper
 * Demonstrates encapsulation and abstraction
 */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            Config::load();

            $sessionName = Config::get('SESSION_NAME', 'LibraryHubSession');
            session_name($sessionName);

            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_httponly', '1');

            // If running on HTTPS, enforce secure flag
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                ini_set('session.cookie_secure', '1');
            }

            session_start();

            // Regenerate session ID periodically
            if (!isset($_SESSION['created_at'])) {
                $_SESSION['created_at'] = time();
                session_regenerate_id(true);
            } elseif (time() - $_SESSION['created_at'] > 1800) {
                $_SESSION['created_at'] = time();
                session_regenerate_id(true);
            }
        }
    }

    /**
     * Set a session value
     */
    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Get a session value
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Remove a session value
     */
    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Check if session key exists
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * Destroy the session
     */
    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 3600,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Strict',
            ]
        );
        session_destroy();
    }

    /**
     * Set a flash message
     */
    public static function setFlash(string $type, string $message): void
    {
        self::start();
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * Get and clear flash messages
     */
    public static function getFlash(): array
    {
        self::start();
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flash;
    }

    /**
     * Generate or return CSRF token
     */
    public static function getCsrfToken(): string
    {
        self::start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF token from form submission
     */
    public static function validateCsrfToken(?string $token): bool
    {
        self::start();
        return $token !== null && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }

    /**
     * Check if user is logged in
     */
    public static function isLoggedIn(): bool
    {
        self::start();
        return !empty($_SESSION['user_id']) && !empty($_SESSION['role_id']);
    }

    /**
     * Check if current user has a specific role
     */
    public static function hasRole(int $roleId): bool
    {
        self::start();
        return (int) ($_SESSION['role_id'] ?? 0) === $roleId;
    }

    /**
     * Get current user ID
     */
    public static function getUserId(): ?int
    {
        self::start();
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    /**
     * Get current role ID
     */
    public static function getRoleId(): ?int
    {
        self::start();
        return isset($_SESSION['role_id']) ? (int) $_SESSION['role_id'] : null;
    }
}
