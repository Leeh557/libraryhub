<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Encryption.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/AuditLog.php';

/**
 * Abstract User base class
 * Demonstrates abstraction, encapsulation, and inheritance foundation
 */
abstract class User
{
    protected ?int $userId = null;
    protected int $roleId;
    protected string $email;
    protected string $passwordHash;
    protected string $status;

    public function __construct(int $roleId, string $email, string $password = '', string $status = 'active')
    {
        $this->roleId = $roleId;
        $this->email = $email;
        $this->passwordHash = $password !== '' ? Auth::hashPassword($password) : '';
        $this->status = $status;
    }

    /**
     * Get the role-specific table name
     */
    abstract public function getProfileTable(): string;

    /**
     * Get role name
     */
    abstract public function getRoleName(): string;

    /**
     * Create a new user in users table and profile table
     */
    public function create(string $firstName, string $lastName, string $phone = '', ?string $extra = null): int
    {
        $pdo = Database::getConnection();

        // Check if email already exists
        $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $check->execute([$this->email]);
        if ($check->fetch()) {
            throw new RuntimeException('Email address is already registered.');
        }

        Database::beginTransaction();

        try {
            // Insert into users table
            $stmt = $pdo->prepare(
                "INSERT INTO users (role_id, email, password_hash, status, created_at)
                 VALUES (?, ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $this->roleId,
                $this->email,
                $this->passwordHash !== '' ? $this->passwordHash : Auth::hashPassword('changeme123'),
                $this->status,
            ]);

            $this->userId = (int) $pdo->lastInsertId();

            // Insert into role-specific profile table
            $this->createProfile($pdo, $firstName, $lastName, $phone, $extra);

            Database::commit();

            AuditLog::log($this->userId, "Created new {$this->getRoleName()} account", [
                'email' => $this->email,
            ]);

            return $this->userId;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Create profile record in subclass-specific table
     */
    abstract protected function createProfile(PDO $pdo, string $firstName, string $lastName, string $phone, ?string $extra): void;

    /**
     * Read a user by ID, decrypting sensitive fields
     */
    public function read(int $userId): ?array
    {
        $pdo = Database::getConnection();
        $profileTable = $this->getProfileTable();

        $stmt = $pdo->prepare(
            "SELECT u.*, p.*
             FROM users u
             LEFT JOIN {$profileTable} p ON u.user_id = p.user_id
             WHERE u.user_id = ? LIMIT 1"
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        // Decrypt sensitive fields if present
        $user['first_name'] = $this->safeDecrypt($user['encrypted_first_name'] ?? '');
        $user['last_name'] = $this->safeDecrypt($user['encrypted_last_name'] ?? '');
        $user['phone'] = $this->safeDecrypt($user['encrypted_phone'] ?? '');

        return $user;
    }

    /**
     * Update user status and profile
     */
    abstract public function update(int $userId, array $data): bool;

    /**
     * Delete a user (and profile due to CASCADE)
     */
    public function delete(int $userId): bool
    {
        $pdo = Database::getConnection();

        // Prevent deleting own account
        if (Session::getUserId() === $userId) {
            throw new RuntimeException('You cannot delete your own account.');
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $result = $stmt->execute([$userId]);

        if ($result) {
            AuditLog::log(Session::getUserId(), "Deleted {$this->getRoleName()} account", [
                'deleted_user_id' => $userId,
            ]);
        }

        return $result;
    }

    /**
     * Update user status only
     */
    public function updateStatus(int $userId, string $status): bool
    {
        $allowed = ['active', 'inactive', 'suspended'];
        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('Invalid status value.');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?");
        $result = $stmt->execute([$status, $userId]);

        AuditLog::log(Session::getUserId(), "Updated user status to {$status}", [
            'target_user_id' => $userId,
        ]);

        return $result;
    }

    /**
     * Find user ID by email
     */
    public function findByEmail(string $email): ?int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ? (int) $row['user_id'] : null;
    }

    /**
     * Get all users of this role with decrypted profile data
     */
    abstract public function getAll(): array;

    /**
     * Getters
     */
    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getRoleId(): int
    {
        return $this->roleId;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    protected function safeDecrypt(string $value): string
    {
        if ($value === '' || $value === 'PLACEHOLDER_ENC') {
            return '';
        }
        try {
            return Encryption::decrypt($value);
        } catch (Exception $e) {
            return '[encrypted]';
        }
    }
}
