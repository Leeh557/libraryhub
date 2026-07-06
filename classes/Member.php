<?php

declare(strict_types=1);

require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Encryption.php';

/**
 * Member class
 * Demonstrates inheritance from User and polymorphism
 */
class Member extends User
{
    public const ROLE_ID = 3;

    public function __construct(string $email, string $password = '', string $status = 'active')
    {
        parent::__construct(self::ROLE_ID, $email, $password, $status);
    }

    public function getRoleName(): string
    {
        return 'member';
    }

    public function getProfileTable(): string
    {
        return 'members';
    }

    protected function createProfile(PDO $pdo, string $firstName, string $lastName, string $phone, ?string $extra): void
    {
        $address = $extra ?? '';
        $membershipDate = date('Y-m-d');

        $stmt = $pdo->prepare(
            "INSERT INTO members (user_id, encrypted_first_name, encrypted_last_name, encrypted_phone, encrypted_address, membership_date, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $this->userId,
            Encryption::encrypt($firstName),
            Encryption::encrypt($lastName),
            Encryption::encrypt($phone),
            Encryption::encrypt($address),
            $membershipDate,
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
            if (isset($data['address'])) {
                $fields[] = 'encrypted_address = ?';
                $params[] = Encryption::encrypt($data['address']);
            }
            if (isset($data['membership_date'])) {
                $fields[] = 'membership_date = ?';
                $params[] = $data['membership_date'];
            }

            if (!empty($fields)) {
                $sql = "UPDATE members SET " . implode(', ', $fields) . " WHERE user_id = ?";
                $params[] = $userId;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }

            Database::commit();

            AuditLog::log(Session::getUserId(), 'Updated member profile', ['target_user_id' => $userId]);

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
            "SELECT u.user_id, u.email, u.status, u.created_at, m.*
             FROM users u
             JOIN members m ON u.user_id = m.user_id
             WHERE u.role_id = ?
             ORDER BY u.created_at DESC"
        );
        $stmt->execute([self::ROLE_ID]);
        $rows = $stmt->fetchAll();

        return $this->decryptRows($rows);
    }

    public function search(string $keyword): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT u.user_id, u.email, u.status, u.created_at, m.*
             FROM users u
             JOIN members m ON u.user_id = m.user_id
             WHERE u.role_id = ?"
        );
        $stmt->execute([self::ROLE_ID]);
        $rows = $stmt->fetchAll();

        $decrypted = $this->decryptRows($rows);
        $keyword = strtolower($keyword);

        return array_filter($decrypted, function ($row) use ($keyword) {
            return str_contains(strtolower($row['first_name'] ?? ''), $keyword)
                || str_contains(strtolower($row['last_name'] ?? ''), $keyword)
                || str_contains(strtolower($row['email'] ?? ''), $keyword)
                || str_contains(strtolower($row['phone'] ?? ''), $keyword);
        });
    }

    private function decryptRows(array $rows): array
    {
        foreach ($rows as &$row) {
            $row['first_name'] = $this->safeDecrypt($row['encrypted_first_name'] ?? '');
            $row['last_name'] = $this->safeDecrypt($row['encrypted_last_name'] ?? '');
            $row['phone'] = $this->safeDecrypt($row['encrypted_phone'] ?? '');
            $row['address'] = $this->safeDecrypt($row['encrypted_address'] ?? '');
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

    public function getMemberIdByUserId(int $userId): ?int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT member_id FROM members WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['member_id'] : null;
    }
}
