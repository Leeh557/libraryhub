<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

/**
 * Report class
 * Provides aggregated reporting data
 * Demonstrates abstraction and encapsulation
 */
class Report
{
    /**
     * Get dashboard summary statistics
     */
    public static function getSummary(): array
    {
        $pdo = Database::getConnection();

        $totalBooks = (int) $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
        $totalMembers = (int) $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
        $totalLoans = (int) $pdo->query("SELECT COUNT(*) FROM loans")->fetchColumn();
        $activeLoans = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'borrowed'")->fetchColumn();
        $overdueLoans = (int) $pdo->query(
            "SELECT COUNT(*) FROM loans WHERE status = 'borrowed' AND due_date < CURDATE()"
        )->fetchColumn();
        $pendingReservations = (int) $pdo->query(
            "SELECT COUNT(*) FROM reservations WHERE status = 'pending'"
        )->fetchColumn();
        $totalFines = (float) $pdo->query(
            "SELECT COALESCE(SUM(amount), 0) FROM fines"
        )->fetchColumn();
        $pendingFines = (float) $pdo->query(
            "SELECT COALESCE(SUM(amount - paid_amount), 0) FROM fines WHERE status = 'pending'"
        )->fetchColumn();

        return [
            'total_books' => $totalBooks,
            'total_members' => $totalMembers,
            'total_loans' => $totalLoans,
            'active_loans' => $activeLoans,
            'overdue_loans' => $overdueLoans,
            'pending_reservations' => $pendingReservations,
            'total_fines' => $totalFines,
            'pending_fines' => $pendingFines,
        ];
    }

    /**
     * Get loans grouped by month
     */
    public static function loansByMonth(int $limit = 12): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(loan_date, '%Y-%m') AS month, COUNT(*) AS total
             FROM loans
             GROUP BY month
             ORDER BY month DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get most borrowed books
     */
    public static function mostBorrowedBooks(int $limit = 5): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT l.book_id, b.encrypted_title, COUNT(*) AS borrow_count
             FROM loans l
             JOIN books b ON l.book_id = b.book_id
             GROUP BY l.book_id
             ORDER BY borrow_count DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        $books = $stmt->fetchAll();

        foreach ($books as &$book) {
            $book['title'] = !empty($book['encrypted_title']) ? Encryption::decrypt($book['encrypted_title']) : '';
        }

        return $books;
    }

    /**
     * Get loans by category
     */
    public static function loansByCategory(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT c.category_name, COUNT(l.loan_id) AS total_loans
             FROM categories c
             LEFT JOIN books b ON c.category_id = b.category_id
             LEFT JOIN loans l ON b.book_id = l.book_id
             GROUP BY c.category_id
             ORDER BY total_loans DESC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Get new members per month
     */
    public static function membersByMonth(int $limit = 12): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
             FROM users
             WHERE role_id = 3
             GROUP BY month
             ORDER BY month DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get overdue loans report
     */
    public static function overdueReport(): array
    {
        return Loan::getOverdue();
    }
}
