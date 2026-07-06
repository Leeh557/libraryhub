<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Encryption.php';

/**
 * CrudInterface
 * Demonstrates abstraction by enforcing CRUD methods on model classes
 */
interface CrudInterface
{
    public function create(): bool;
    public function read(int $id): ?array;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
}
