<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Encryption.php';
require_once __DIR__ . '/CrudInterface.php';
require_once __DIR__ . '/AuditLog.php';

/**
 * Book class
 * Demonstrates encapsulation and implements CRUD interface (abstraction)
 */
class Book implements CrudInterface
{
    private ?int $bookId = null;
    private int $categoryId;
    private string $title;
    private string $author;
    private ?string $publisher;
    private ?string $isbn;
    private ?int $publicationYear;
    private int $totalCopies;
    private int $availableCopies;
    private string $status;

    public function __construct(
        int $categoryId,
        string $title,
        string $author,
        ?string $publisher = null,
        ?string $isbn = null,
        ?int $publicationYear = null,
        int $totalCopies = 1,
        string $status = 'available'
    ) {
        $this->categoryId = $categoryId;
        $this->title = $title;
        $this->author = $author;
        $this->publisher = $publisher;
        $this->isbn = $isbn;
        $this->publicationYear = $publicationYear;
        $this->totalCopies = $totalCopies;
        $this->availableCopies = $totalCopies;
        $this->status = $status;
    }

    public function create(): bool
    {
        $pdo = Database::getConnection();

        // Check duplicate ISBN
        if ($this->isbn) {
            $check = $pdo->prepare("SELECT book_id FROM books WHERE isbn = ? LIMIT 1");
            $check->execute([$this->isbn]);
            if ($check->fetch()) {
                throw new RuntimeException('A book with this ISBN already exists.');
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO books (category_id, encrypted_title, encrypted_author, encrypted_publisher, isbn,
                                publication_year, total_copies, available_copies, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $result = $stmt->execute([
            $this->categoryId,
            Encryption::encrypt($this->title),
            Encryption::encrypt($this->author),
            Encryption::encrypt($this->publisher ?? ''),
            $this->isbn,
            $this->publicationYear,
            $this->totalCopies,
            $this->availableCopies,
            $this->status,
        ]);

        if ($result) {
            $this->bookId = (int) $pdo->lastInsertId();
            AuditLog::log(Session::getUserId(), 'Created book', ['title' => $this->title]);
        }

        return $result;
    }

    public function read(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT b.*, c.category_name
             FROM books b
             JOIN categories c ON b.category_id = c.category_id
             WHERE b.book_id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $book = $stmt->fetch();

        if (!$book) {
            return null;
        }

        return $this- decryptBook($book);
    }

    public function update(int $id, array $data): bool
    {
        $pdo = Database::getConnection();

        $fields = [];
        $params = [];

        if (isset($data['category_id'])) {
            $fields[] = 'category_id = ?';
            $params[] = $data['category_id'];
        }
        if (isset($data['title'])) {
            $fields[] = 'encrypted_title = ?';
            $params[] = Encryption::encrypt($data['title']);
        }
        if (isset($data['author'])) {
            $fields[] = 'encrypted_author = ?';
            $params[] = Encryption::encrypt($data['author']);
        }
        if (isset($data['publisher'])) {
            $fields[] = 'encrypted_publisher = ?';
            $params[] = Encryption::encrypt($data['publisher']);
        }
        if (isset($data['isbn'])) {
            $fields[] = 'isbn = ?';
            $params[] = $data['isbn'];
        }
        if (isset($data['publication_year'])) {
            $fields[] = 'publication_year = ?';
            $params[] = $data['publication_year'];
        }
        if (isset($data['total_copies'])) {
            $fields[] = 'total_copies = ?';
            $params[] = $data['total_copies'];
        }
        if (isset($data['available_copies'])) {
            $fields[] = 'available_copies = ?';
            $params[] = $data['available_copies'];
        }
        if (isset($data['status'])) {
            $fields[] = 'status = ?';
            $params[] = $data['status'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE books SET " . implode(', ', $fields) . " WHERE book_id = ?";
        $params[] = $id;

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Updated book', ['book_id' => $id]);
        }

        return $result;
    }

    public function delete(int $id): bool
    {
        $pdo = Database::getConnection();

        // Check if book has active loans or reservations
        $check = $pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM loans WHERE book_id = ? AND status = 'borrowed') +
                (SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'pending') AS total"
        );
        $check->execute([$id, $id]);
        if ((int) $check->fetchColumn() > 0) {
            throw new RuntimeException('Cannot delete book with active loans or reservations.');
        }

        $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
        $result = $stmt->execute([$id]);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Deleted book', ['book_id' => $id]);
        }

        return $result;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT b.*, c.category_name
             FROM books b
             JOIN categories c ON b.category_id = c.category_id
             ORDER BY b.created_at DESC"
        );
        $books = $stmt->fetchAll();

        return array_map(fn($book) => self::decryptBookStatic($book), $books);
    }

    public static function getAvailable(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT b.*, c.category_name
             FROM books b
             JOIN categories c ON b.category_id = c.category_id
             WHERE b.status = 'available' AND b.available_copies > 0
             ORDER BY b.created_at DESC"
        );
        $stmt->execute();
        $books = $stmt->fetchAll();

        return array_map(fn($book) => self::decryptBookStatic($book), $books);
    }

    public static function search(string $keyword, ?int $categoryId = null, ?string $status = null): array
    {
        $pdo = Database::getConnection();
        $sql =
            "SELECT b.*, c.category_name
             FROM books b
             JOIN categories c ON b.category_id = c.category_id
             WHERE 1=1";
        $params = [];

        if ($categoryId) {
            $sql .= " AND b.category_id = ?";
            $params[] = $categoryId;
        }
        if ($status) {
            $sql .= " AND b.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY b.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $books = $stmt->fetchAll();

        $decrypted = array_map(fn($book) => self::decryptBookStatic($book), $books);

        if (trim($keyword) === '') {
            return $decrypted;
        }

        $keyword = strtolower($keyword);
        return array_filter($decrypted, function ($book) use ($keyword) {
            return str_contains(strtolower($book['title'] ?? ''), $keyword)
                || str_contains(strtolower($book['author'] ?? ''), $keyword)
                || str_contains(strtolower($book['isbn'] ?? ''), $keyword)
                || str_contains(strtolower($book['publisher'] ?? ''), $keyword);
        });
    }

    public static function count(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM books");
        return (int) $stmt->fetchColumn();
    }

    public static function updateAvailability(int $bookId, int $change): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE books
             SET available_copies = GREATEST(0, LEAST(total_copies, available_copies + ?))
             WHERE book_id = ?"
        );
        return $stmt->execute([$change, $bookId]);
    }

    private function decryptBook(array $book): array
    {
        $book['title'] = self::safeDecrypt($book['encrypted_title'] ?? '');
        $book['author'] = self::safeDecrypt($book['encrypted_author'] ?? '');
        $book['publisher'] = self::safeDecrypt($book['encrypted_publisher'] ?? '');
        return $book;
    }

    private static function decryptBookStatic(array $book): array
    {
        $book['title'] = self::safeDecrypt($book['encrypted_title'] ?? '');
        $book['author'] = self::safeDecrypt($book['encrypted_author'] ?? '');
        $book['publisher'] = self::safeDecrypt($book['encrypted_publisher'] ?? '');
        return $book;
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

    public function getBookId(): ?int
    {
        return $this->bookId;
    }
}
