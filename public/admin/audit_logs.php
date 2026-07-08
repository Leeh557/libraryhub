<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireRole(1); // Admin only

$limit = 50;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$logs = AuditLog::getRecent($limit, $offset);
$total = AuditLog::count();
$totalPages = (int) ceil($total / $limit);

$pageTitle = 'Audit Logs';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-clock-rotate-left"></i> Audit Logs</h1>
    <p>Track important system actions and security events.</p>
</div>

<div class="section">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date/Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">No audit logs found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= e($log['created_at']) ?></td>
                            <td><?= e($log['email'] ?? 'System') ?></td>
                            <td><?= e($log['action']) ?></td>
                            <td><?= e($log['details'] ?? '-') ?></td>
                            <td><?= e($log['ip_address'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="<?= baseUrl('public/admin/audit_logs.php?page={$i}') ?>"
                   class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
