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

$fines = Fine::getByMember($memberId);
$totalPending = 0.00;

foreach ($fines as $fine) {
    if ($fine['status'] === 'pending') {
        $totalPending += (float) $fine['amount'] - (float) $fine['paid_amount'];
    }
}

$pageTitle = 'My Fines';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-money-bill-wave"></i> My Fines</h1>
    <p>View your fine history and outstanding balance.</p>
</div>

<div class="section">
    <div class="summary-box summary-box-danger">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div>
            <span class="summary-label">Total Pending Balance</span>
            <span class="summary-value"><?= formatMoney($totalPending) ?></span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fines)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">You have no fines.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fines as $fine): ?>
                        <?php $balance = (float) $fine['amount'] - (float) $fine['paid_amount']; ?>
                        <tr>
                            <td><?= e($fine['title']) ?></td>
                            <td><?= formatMoney((float) $fine['amount']) ?></td>
                            <td><?= formatMoney((float) $fine['paid_amount']) ?></td>
                            <td><?= formatMoney($balance) ?></td>
                            <td><?= statusBadge($fine['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
