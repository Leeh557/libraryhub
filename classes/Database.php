<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Config.php';

/**
 * Singleton Database class
 * Demonstrates encapsulation and singleton pattern
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            Config::load();

            $host = Config::get('DB_HOST', 'localhost');
            $dbName = Config::get('DB_NAME', 'libraryhub');
            $user = Config::get('DB_USER', 'root');
            $pass = Config::get('DB_PASS', '');
            $charset = Config::get('DB_CHARSET', 'utf8mb4');

            $dsn = "mysql:host={$host};dbname={$dbName};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                throw new RuntimeException('Database connection failed: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }

    /**
     * Helper to begin a transaction
     */
    public static function beginTransaction(): void
    {
        self::getConnection()->beginTransaction();
    }

    /**
     * Helper to commit a transaction
     */
    public static function commit(): void
    {
        self::getConnection()->commit();
    }

    /**
     * Helper to rollback a transaction
     */
    public static function rollback(): void
    {
        self::getConnection()->rollBack();
    }
}
