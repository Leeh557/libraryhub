<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Book.php';
require_once __DIR__ . '/Fine.php';
require_once __DIR__ . '/AuditLog.php';

/**
 * Loan class
 * Manages book borrowing and returns
 * Demonstrates encapsulation
 */
class Loan
{
    private ?int $loanId = null;
    private int $bookId;
    private int $memberId;
    private int $userId;
    private string $loanDate;
    private string $dueDate;
    private ?string $returnDate = null;
    private string $status;

    public function __construct(
        int $bookId,
        int $memberId,
        int $userId,
        string $dueDate,
        string $loanDate = null
    ) {
        $this->bookId = $bookId;
        $this->memberId = $memberId;
        $this->userId = $userId;
        $this->loanDate = $loanDate ?? date('Y-m-d');
        $this->dueDate = $dueDate;
        $this->status = 'borrowed';
    }

    public function create(): bool
    {
        $pdo = Database::getConnection();

        Database::beginTransaction();

        try {
            // Check book availability
            $check = $pdo->prepare("SELECT available_copies FROM books WHERE book_id = ? AND status = 'available' LIMIT 1");
            $check->execute([$this->bookId]);
            $book = $check->fetch();

            if (!$book || (int) $book['available_copies'] <= 0) {
                throw new RuntimeException('Book is not available for borrowing.');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO loans (book_id, member_id, user_id, loan_date, due_date, return_date, status, created_at)
                 VALUES (?, ?, ?, ?, ?, NULL, ?, NOW())"
            );
            $result = $stmt->execute([
                $this->bookId,
                $this->memberId,
                $this->userId,
                $this->loanDate,
                $this->dueDate,
                $this->status,
            ]);

            if ($result) {
                $this->loanId = (int) $pdo->lastInsertId();
                Book::updateAvailability($this->bookId, -1);

                AuditLog::log(Session::getUserId(), 'Created loan', [
                    'book_id' => $this->bookId,
                    'member_id' => $this->memberId,
                ]);
            }

            Database::commit();
            return $result;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    public function returnBook(int $loanId): bool
    {
        $pdo = Database::getConnection();

        Database::beginTransaction();

        try {
            $loan = $this->read($loanId);
            if (!$loan) {
                throw new RuntimeException('Loan record not found.');
            }

            if ($loan['status'] === 'returned') {
                throw new RuntimeException('This book has already been returned.');
            }

            $today = date('Y-m-d');
            $status = 'returned';
            $fineAmount = 0.00;

            if ($today > $loan['due_date']) {
                $status = 'overdue';
                $daysLate = (new DateTime($today))->diff(new DateTime($loan['due_date']))->days;
                $fineAmount = $daysLate * 1000.00; // TZS 1,000 per day late
            }

            $stmt = $pdo->prepare(
                "UPDATE loans SET return_date = ?, status = ?, fine_amount = ?, updated_at = NOW() WHERE loan_id = ?"
            );
            $result = $stmt->execute([$today, $status, $fineAmount, $loanId]);

            if ($result) {
                Book::updateAvailability($loan['book_id'], 1);

                if ($fineAmount > 0) {
                    Fine::createFromLoan((int) $loanId, $fineAmount);
                }

                AuditLog::log(Session::getUserId(), 'Book returned', [
                    'loan_id' => $loanId,
                    'status' => $status,
                    'fine' => $fineAmount,
                ]);
            }

            Database::commit();
            return $result;
        } catch (Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    public function read(int $loanId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT l.*,
                    m.user_id AS member_user_id,
                    u.email AS member_email
             FROM loans l
             JOIN members m ON l.member_id = m.member_id
             JOIN users u ON m.user_id = u.user_id
             WHERE l.loan_id = ? LIMIT 1"
        );
        $stmt->execute([$loanId]);
        $loan = $stmt->fetch();

        return $loan ?: null;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT l.*,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name,
                    u.email AS member_email,
                    lib.email AS librarian_email
             FROM loans l
             JOIN books b ON l.book_id = b.book_id
             JOIN members m ON l.member_id = m.member_id
             JOIN users u ON m.user_id = u.user_id
             LEFT JOIN users lib ON l.user_id = lib.user_id
             ORDER BY l.created_at DESC"
        );
        $loans = $stmt->fetchAll();

        return self::decryptLoanRows($loans);
    }

    public static function getByMember(int $memberId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT l.*,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name,
                    u.email AS member_email
             FROM loans l
             JOIN books b ON l.book_id = b.book_id
             JOIN members m ON l.member_id = m.member_id
             JOIN users u ON m.user_id = u.user_id
             WHERE l.member_id = ?
             ORDER BY l.created_at DESC"
        );
        $stmt->execute([$memberId]);
        $loans = $stmt->fetchAll();

        return self::decryptLoanRows($loans);
    }

    public static function getOverdue(): array
    {
        $pdo = Database::getConnection();
        $today = date('Y-m-d');
        $stmt = $pdo->prepare(
            "SELECT l.*,
                    b.encrypted_title,
                    m.encrypted_first_name,
                    m.encrypted_last_name,
                    u.email AS member_email
             FROM loans l
             JOIN books b ON l.book_id = b.book_id
             JOIN members m ON l.member_id = m.member_id
             JOIN users u ON m.user_id = u.user_id
             WHERE l.status = 'borrowed' AND l.due_date < ?
             ORDER BY l.due_date ASC"
        );
        $stmt->execute([$today]);
        $loans = $stmt->fetchAll();

        return self::decryptLoanRows($loans);
    }

    public static function count(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM loans");
        return (int) $stmt->fetchColumn();
    }

    public static function countActive(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE status = 'borrowed'");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public static function countOverdue(): int
    {
        $pdo = Database::getConnection();
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE status = 'borrowed' AND due_date < ?");
        $stmt->execute([$today]);
        return (int) $stmt->fetchColumn();
    }

    private static function decryptLoanRows(array $loans): array
    {
        foreach ($loans as &$loan) {
            $loan['title'] = self::safeDecrypt($loan['encrypted_title'] ?? '');
            $loan['first_name'] = self::safeDecrypt($loan['encrypted_first_name'] ?? '');
            $loan['last_name'] = self::safeDecrypt($loan['encrypted_last_name'] ?? '');
        }
        return $loans;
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

    public function getLoanId(): ?int
    {
        return $this->loanId;
    }
}
