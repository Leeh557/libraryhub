<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireAdminOrLibrarian();

$member = new Member('', '');
$members = $member->getAll();

$pageTitle = 'View Members';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-users"></i> Library Members</h1>
    <p>View all registered library members.</p>
</div>

<div class="section">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Membership Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">No members found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= e(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? '')) ?></td>
                            <td><?= e($m['email']) ?></td>
                            <td><?= e($m['phone'] ?? '-') ?></td>
                            <td><?= formatDate($m['membership_date'] ?? null) ?></td>
                            <td><?= statusBadge($m['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
