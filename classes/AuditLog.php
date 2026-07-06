<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Session.php';

/**
 * AuditLog class
 * Logs sensitive actions for security review
 * Demonstrates encapsulation
 */
class AuditLog
{
    /**
     * Log an action
     */
    public static function log(?int $userId, string $action, ?array $details = null): void
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "INSERT INTO audit_logs (user_id, action, details, ip_address, created_at)
                 VALUES (?, ?, ?, ?, NOW())"
            );

            $detailsJson = $details ? json_encode($details) : null;
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;

            $stmt->execute([$userId, $action, $detailsJson, $ip]);
        } catch (Exception $e) {
            // Fail silently to avoid breaking the application flow
            error_log('Audit log failed: ' . $e->getMessage());
        }
    }

    /**
     * Get recent audit logs with pagination
     */
    public static function getRecent(int $limit = 50, int $offset = 0): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, u.email
             FROM audit_logs a
             LEFT JOIN users u ON a.user_id = u.user_id
             ORDER BY a.created_at DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Count total audit logs
     */
    public static function count(): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) FROM audit_logs");
        return (int) $stmt->fetchColumn();
    }
}
