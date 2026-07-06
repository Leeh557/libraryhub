<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Encryption.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/AuditLog.php';

/**
 * Authentication class
 * Demonstrates encapsulation
 */
class Auth
{
    private Database $db;

    public function __construct()
    {
    }

    /**
     * Attempt to log in a user
     */
    public function login(string $email, string $password): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT user_id, role_id, email, password_hash, status FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            AuditLog::log(null, 'Failed login attempt: user not found', ['email' => $email]);
            return null;
        }

        if ($user['status'] !== 'active') {
            AuditLog::log((int) $user['user_id'], 'Failed login attempt: inactive account');
            return null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            AuditLog::log((int) $user['user_id'], 'Failed login attempt: invalid password');
            return null;
        }

        // Rehash if necessary
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $update->execute([$newHash, $user['user_id']]);
        }

        // Update last login
        $updateLogin = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
        $updateLogin->execute([$user['user_id']]);

        // Regenerate session ID to prevent session fixation
        Session::start();
        session_regenerate_id(true);

        Session::set('user_id', (int) $user['user_id']);
        Session::set('role_id', (int) $user['role_id']);
        Session::set('email', $user['email']);

        AuditLog::log((int) $user['user_id'], 'User logged in');

        return [
            'user_id' => (int) $user['user_id'],
            'role_id' => (int) $user['role_id'],
            'email'   => $user['email'],
        ];
    }

    /**
     * Log out the current user
     */
    public function logout(): void
    {
        $userId = Session::getUserId();
        Session::destroy();

        if ($userId) {
            AuditLog::log($userId, 'User logged out');
        }
    }

    /**
     * Hash a password securely
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
