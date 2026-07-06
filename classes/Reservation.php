<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Book.php';
require_once __DIR__ . '/AuditLog.php';

/**
 * Reservation class
 * Manages book reservations
 * Demonstrates encapsulation
 */
class Reservation
{
    private ?int $reservationId = null;
    private int $bookId;
    private int $memberId;
    private string $reservationDate;
    private string $expiryDate;
    private string $status;

    public function __construct(int $bookId, int $memberId, string $expiryDate, ?string $reservationDate = null)
    {
        $this->bookId = $bookId;
        $this->memberId = $memberId;
        $this->reservationDate = $reservationDate ?? date('Y-m-d');
        $this->expiryDate = $expiryDate;
        $this->status = 'pending';
    }

    public function create(): bool
    {
        $pdo = Database::getConnection();

        // Check if member already has a pending reservation for this book
        $check = $pdo->prepare(
            "SELECT reservation_id FROM reservations
             WHERE book_id = ? AND member_id = ? AND status = 'pending'
             LIMIT 1"
        );
        $check->execute([$this->bookId, $this->memberId]);
        if ($check->fetch()) {
            throw new RuntimeException('You already have a pending reservation for this book.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO reservations (book_id, member_id, reservation_date, expiry_date, status, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $result = $stmt->execute([
            $this->bookId,
            $this->memberId,
            $this->reservationDate,
            $this->expiryDate,
            $this->status,
        ]);

        if ($result) {
            $this->reservationId = (int) $pdo->lastInsertId();
            AuditLog::log(Session::getUserId(), 'Created reservation', [
                'book_id' => $this->bookId,
                'member_id' => $this->memberId,
            ]);
        }

        return $result;
    }

    public function cancel(int $reservationId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE reservations SET status = 'cancelled', updated_at = NOW() WHERE reservation_id = ?"
        );
        $result = $stmt->execute([$reservationId]);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Cancelled reservation', ['reservation_id' => $reservationId]);
        }

        return $result;
    }

    public function fulfill(int $reservationId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE reservations SET status = 'fulfilled', updated_at = NOW() WHERE reservation_id = ?"
        );
        $result = $stmt->execute([$reservationId]);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Fulfilled reservation', ['reservation_id' => $reservationId]);
        }

        return $result;
    }

    public function read(int $reservationId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT r.*,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name,
                    u.email AS member_email
             FROM reservations r
             JOIN books b ON r.book_id = b.book_id
             JOIN members m ON r.member_id = m.member_id
             JOIN users u ON m.user_id = u.user_id
             WHERE r.reservation_id = ? LIMIT 1"
        );
        $stmt->execute([$reservationId]);
        $res = $stmt->fetch();

        if (!$res) {
            return null;
        }

        return self::decryptReservation($res);
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT r.*,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name,
                    u.email AS member_email
             FROM reservations r
             JOIN books b ON r.book_id = b.book_id
             JOIN members m ON r.member_id = m.member_id
             JOIN users u ON m.user_id = u.user_id
             ORDER BY r.created_at DESC"
        );
        $reservations = $stmt->fetchAll();

        return array_map(fn($r) => self::decryptReservation($r), $reservations);
    }

    public static function getByMember(int $memberId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT r.*,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name
             FROM reservations r
             JOIN books b ON r.book_id = b.book_id
             JOIN members m ON r.member_id = m.member_id
             WHERE r.member_id = ?
             ORDER BY r.created_at DESC"
        );
        $stmt->execute([$memberId]);
        $reservations = $stmt->fetchAll();

        return array_map(fn($r) => self::decryptReservation($r), $reservations);
    }

    public static function count(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM reservations");
        return (int) $stmt->fetchColumn();
    }

    public static function countPending(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE status = 'pending'");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    private static function decryptReservation(array $res): array
    {
        $res['title'] = self::safeDecrypt($res['encrypted_title'] ?? '');
        $res['first_name'] = self::safeDecrypt($res['encrypted_first_name'] ?? '');
        $res['last_name'] = self::safeDecrypt($res['encrypted_last_name'] ?? '');
        return $res;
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

    public function getReservationId(): ?int
    {
        return $this->reservationId;
    }
}
