<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CrudInterface.php';
require_once __DIR__ . '/AuditLog.php';

/**
 * Category class
 * Demonstrates encapsulation and implements CRUD interface (abstraction)
 */
class Category implements CrudInterface
{
    private ?int $categoryId = null;
    private string $categoryName;
    private ?string $description;

    public function __construct(string $categoryName, ?string $description = null)
    {
        $this->categoryName = $categoryName;
        $this->description = $description;
    }

    public function create(): bool
    {
        $pdo = Database::getConnection();

        // Check duplicate category name
        $check = $pdo->prepare("SELECT category_id FROM categories WHERE category_name = ? LIMIT 1");
        $check->execute([$this->categoryName]);
        if ($check->fetch()) {
            throw new RuntimeException('Category name already exists.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO categories (category_name, description, created_at)
             VALUES (?, ?, NOW())"
        );
        $result = $stmt->execute([$this->categoryName, $this->description]);

        if ($result) {
            $this->categoryId = (int) $pdo->lastInsertId();
            AuditLog::log(Session::getUserId(), 'Created category', ['category_name' => $this->categoryName]);
        }

        return $result;
    }

    public function read(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function update(int $id, array $data): bool
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            "UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?"
        );
        $result = $stmt->execute([
            $data['category_name'] ?? $this->categoryName,
            $data['description'] ?? $this->description,
            $id,
        ]);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Updated category', ['category_id' => $id]);
        }

        return $result;
    }

    public function delete(int $id): bool
    {
        $pdo = Database::getConnection();

        // Check if category has books
        $check = $pdo->prepare("SELECT COUNT(*) FROM books WHERE category_id = ?");
        $check->execute([$id]);
        if ((int) $check->fetchColumn() > 0) {
            throw new RuntimeException('Cannot delete category with existing books.');
        }

        $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
        $result = $stmt->execute([$id]);

        if ($result) {
            AuditLog::log(Session::getUserId(), 'Deleted category', ['category_id' => $id]);
        }

        return $result;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC");
        return $stmt->fetchAll();
    }

    public static function count(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
        return (int) $stmt->fetchColumn();
    }

    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }
}
