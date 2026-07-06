<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/AuditLog.php';

/**
 * Fine class
 * Manages fines for overdue loans
 * Demonstrates encapsulation
 */
class Fine
{
    public static function createFromLoan(int $loanId, float $amount): bool
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            "INSERT INTO fines (loan_id, amount, paid_amount, status, created_at)
             VALUES (?, ?, 0.00, 'pending', NOW())"
        );
        $result = $stmt->execute([$loanId, $amount]);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Created fine', [
                'loan_id' => $loanId,
                'amount' => $amount,
            ]);
        }

        return $result;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT f.*,
                    l.book_id,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name,
                    u.email AS member_email
             FROM fines f
             JOIN loans l ON f.loan_id = l.loan_id
             JOIN books b ON l.book_id = b.book_id
             JOIN members m ON l.member_id = m.member_id
             JOIN users u ON m.user_id = u.user_id
             ORDER BY f.created_at DESC"
        );
        $fines = $stmt->fetchAll();

        return self::decryptFineRows($fines);
    }

    public static function getByMember(int $memberId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT f.*,
                    l.book_id,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name
             FROM fines f
             JOIN loans l ON f.loan_id = l.loan_id
             JOIN books b ON l.book_id = b.book_id
             JOIN members m ON l.member_id = m.member_id
             WHERE l.member_id = ?
             ORDER BY f.created_at DESC"
        );
        $stmt->execute([$memberId]);
        $fines = $stmt->fetchAll();

        return self::decryptFineRows($fines);
    }

    public static function recordPayment(int $fineId, float $amount): bool
    {
        $pdo = Database::getConnection();

        $fine = self::read($fineId);
        if (!$fine) {
            throw new RuntimeException('Fine record not found.');
        }

        $newPaid = (float) $fine['paid_amount'] + $amount;
        if ($newPaid > (float) $fine['amount']) {
            throw new RuntimeException('Payment exceeds fine amount.');
        }

        $status = $newPaid === (float) $fine['amount'] ? 'paid' : 'pending';

        $stmt = $pdo->prepare(
            "UPDATE fines SET paid_amount = ?, status = ?, updated_at = NOW() WHERE fine_id = ?"
        );
        $result = $stmt->execute([$newPaid, $status, $fineId]);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Recorded fine payment', [
                'fine_id' => $fineId,
                'amount' => $amount,
            ]);
        }

        return $result;
    }

    public static function read(int $fineId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM fines WHERE fine_id = ? LIMIT 1");
        $stmt->execute([$fineId]);
        $fine = $stmt->fetch();

        return $fine ?: null;
    }

    public static function count(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM fines");
        return (int) $stmt->fetchColumn();
    }

    public static function totalPending(): float
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount - paid_amount), 0) FROM fines WHERE status = 'pending'");
        return (float) $stmt->fetchColumn();
    }

    public static function totalPaid(): float
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COALESCE(SUM(paid_amount), 0) FROM fines");
        return (float) $stmt->fetchColumn();
    }

    private static function decryptFineRows(array $fines): array
    {
        foreach ($fines as &$fine) {
            $fine['title'] = self::safeDecrypt($fine['encrypted_title'] ?? '');
            $fine['first_name'] = self::safeDecrypt($fine['encrypted_first_name'] ?? '');
            $fine['last_name'] = self::safeDecrypt($fine['encrypted_last_name'] ?? '');
        }
        return $fines;
    }

    private static function safeDecrypt(string $value): string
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
