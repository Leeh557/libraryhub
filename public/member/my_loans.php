<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireRole(3); // Member only

$memberModel = new Member('', '');
$memberId = $memberModel->getMemberIdByUserId(Session::getUserId());

if (!$memberId) {
    Session::setFlash('error', 'Member profile not found.');
    redirect(baseUrl('public/dashboard.php'));
}

$loans = Loan::getByMember($memberId);

$pageTitle = 'My Loans';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-hand-holding-book"></i> My Loans</h1>
    <p>View your current and past book loans.</p>
</div>

<div class="section">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Loan Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th>Fine</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loans)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">You have no loan records.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loans as $loan): ?>
                        <tr class="<?= $loan['status'] === 'overdue' ? 'row-danger' : '' ?>">
                            <td><?= e($loan['title']) ?></td>
                            <td><?= formatDate($loan['loan_date']) ?></td>
                            <td><?= formatDate($loan['due_date']) ?></td>
                            <td><?= formatDate($loan['return_date'] ?? null) ?></td>
                            <td><?= statusBadge($loan['status']) ?></td>
                            <td><?= formatMoney((float) ($loan['fine_amount'] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
