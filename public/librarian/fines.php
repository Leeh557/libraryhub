<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireAdminOrLibrarian();

$errors = [];
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'record_payment') {
            $validator = new Validator();
            $validator->required('fine_id', $_POST['fine_id'] ?? '')
                       ->numeric('fine_id', $_POST['fine_id'] ?? '');
            $validator->required('amount', $_POST['amount'] ?? '')
                       ->numeric('amount', $_POST['amount'] ?? '');

            if ($validator->passes()) {
                $fineId = (int) $_POST['fine_id'];
                $amount = (float) $_POST['amount'];

                try {
                    Fine::recordPayment($fineId, $amount);
                    Session::setFlash('success', 'Payment recorded successfully.');
                    redirect(baseUrl('public/librarian/fines.php'));
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                }
            } else {
                $errors = array_values($validator->getErrors());
            }
        }
    }
}

$fines = Fine::getAll();
$statusFilter = $_GET['status'] ?? '';

if ($statusFilter) {
    $fines = array_filter($fines, fn($f) => $f['status'] === $statusFilter);
}

$pageTitle = 'Manage Fines';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-money-bill-wave"></i> Manage Fines</h1>
    <p>Record fine payments and track outstanding balances.</p>
</div>

<?php if (!empty($errors)): ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="section">
    <div class="section-header">
        <h2>Fines List</h2>

        <form method="GET" action="" class="inline-form">
            <select name="status" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                <option value="waived" <?= $statusFilter === 'waived' ? 'selected' : '' ?>>Waived</option>
            </select>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Book</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fines)): ?>
                    <tr>
                        <td colspan="7" class="empty-state">No fines found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fines as $fine): ?>
                        <?php
                        $balance = (float) $fine['amount'] - (float) $fine['paid_amount'];
                        ?>
                        <tr>
                            <td><?= e(($fine['first_name'] ?? '') . ' ' . ($fine['last_name'] ?? '')) ?></td>
                            <td><?= e($fine['title']) ?></td>
                            <td><?= formatMoney((float) $fine['amount']) ?></td>
                            <td><?= formatMoney((float) $fine['paid_amount']) ?></td>
                            <td><?= formatMoney($balance) ?></td>
                            <td><?= statusBadge($fine['status']) ?></td>
                            <td class="actions">
                                <?php if ($fine['status'] === 'pending'): ?>
                                    <form method="POST" action="" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">
                                        <input type="hidden" name="form_action" value="record_payment">
                                        <input type="hidden" name="fine_id" value="<?= (int) $fine['fine_id'] ?>">
                                        <input type="number" name="amount" step="0.01" min="0.01" max="<?= $balance ?>"
                                               value="<?= number_format($balance, 2) ?>" required
                                               class="input-small">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="fa-solid fa-money-bill"></i> Pay
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Settled</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
