<?php

declare(strict_types=1);

require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Encryption.php';

/**
 * Librarian class
 * Demonstrates inheritance from User and polymorphism
 */
class Librarian extends User
{
    public const ROLE_ID = 2;

    public function __construct(string $email, string $password = '', string $status = 'active')
    {
        parent::__construct(self::ROLE_ID, $email, $password, $status);
    }

    public function getRoleName(): string
    {
        return 'librarian';
    }

    public function getProfileTable(): string
    {
        return 'librarians';
    }

    protected function createProfile(PDO $pdo, string $firstName, string $lastName, string $phone, ?string $extra): void
    {
        $hireDate = $extra ?? date('Y-m-d');

        $stmt = $pdo->prepare(
            "INSERT INTO librarians (user_id, encrypted_first_name, encrypted_last_name, encrypted_phone, hire_date, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $this->userId,
            Encryption::encrypt($firstName),
            Encryption::encrypt($lastName),
            Encryption::encrypt($phone),
            $hireDate,
        ]);
    }

    public function update(int $userId, array $data): bool
    {
        $pdo = Database::getConnection();
        Database::beginTransaction();

        try {
            if (isset($data['status'])) {
                $this->updateStatus($userId, $data['status']);
            }

            $fields = [];
            $params = [];

            if (isset($data['first_name'])) {
                $fields[] = 'encrypted_first_name = ?';
                $params[] = Encryption::encrypt($data['first_name']);
            }
            if (isset($data['last_name'])) {
                $fields[] = 'encrypted_last_name = ?';
                $params[] = Encryption::encrypt($data['last_name']);
            }
            if (isset($data['phone'])) {
                $fields[] = 'encrypted_phone = ?';
                $params[] = Encryption::encrypt($data['phone']);
            }
            if (isset($data['hire_date'])) {
                $fields[] = 'hire_date = ?';
                $params[] = $data['hire_date'];
            }

            if (!empty($fields)) {
                $sql = "UPDATE librarians SET " . implode(', ', $fields) . " WHERE user_id = ?";
                $params[] = $userId;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }

            Database::commit();

            AuditLog::log(Session::getUserId(), 'Updated librarian profile', ['target_user_id' => $userId]);

            return true;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    public function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT u.user_id, u.email, u.status, u.created_at, l.*
             FROM users u
             JOIN librarians l ON u.user_id = l.user_id
             WHERE u.role_id = ?
             ORDER BY u.created_at DESC"
        );
        $stmt->execute([self::ROLE_ID]);
        $rows = $stmt->fetchAll();

        return $this->decryptRows($rows);
    }

    private function decryptRows(array $rows): array
    {
        foreach ($rows as &$row) {
            $row['first_name'] = $this->safeDecrypt($row['encrypted_first_name'] ?? '');
            $row['last_name'] = $this->safeDecrypt($row['encrypted_last_name'] ?? '');
            $row['phone'] = $this->safeDecrypt($row['encrypted_phone'] ?? '');
        }
        return $rows;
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

    public function getLibrarianIdByUserId(int $userId): ?int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT librarian_id FROM librarians WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['librarian_id'] : null;
    }
}
