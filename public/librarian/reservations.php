<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireAdminOrLibrarian();

$errors = [];
$action = $_GET['action'] ?? 'list';
$reservation = new Reservation(0, 0, '');

if ($action === 'fulfill' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $csrf = $_GET['csrf_token'] ?? '';

    if (Session::validateCsrfToken($csrf)) {
        try {
            $reservation->fulfill($id);
            Session::setFlash('success', 'Reservation fulfilled successfully.');
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }
    } else {
        Session::setFlash('error', 'Invalid request.');
    }
    redirect(baseUrl('public/librarian/reservations.php'));
}

if ($action === 'cancel' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $csrf = $_GET['csrf_token'] ?? '';

    if (Session::validateCsrfToken($csrf)) {
        try {
            $reservation->cancel($id);
            Session::setFlash('success', 'Reservation cancelled successfully.');
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }
    } else {
        Session::setFlash('error', 'Invalid request.');
    }
    redirect(baseUrl('public/librarian/reservations.php'));
}

$reservations = Reservation::getAll();
$statusFilter = $_GET['status'] ?? '';

if ($statusFilter) {
    $reservations = array_filter($reservations, fn($r) => $r['status'] === $statusFilter);
}

$pageTitle = 'Manage Reservations';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-bookmark"></i> Manage Reservations</h1>
    <p>View and manage member book reservations.</p>
</div>

<div class="section">
    <div class="section-header">
        <h2>Reservations List</h2>

        <form method="GET" action="" class="inline-form">
            <select name="status" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="fulfilled" <?= $statusFilter === 'fulfilled' ? 'selected' : '' ?>>Fulfilled</option>
                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                <option value="expired" <?= $statusFilter === 'expired' ? 'selected' : '' ?>>Expired</option>
            </select>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Member</th>
                    <th>Reservation Date</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">No reservations found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reservations as $res): ?>
                        <tr>
                            <td><?= e($res['title']) ?></td>
                            <td><?= e(($res['first_name'] ?? '') . ' ' . ($res['last_name'] ?? '')) ?></td>
                            <td><?= formatDate($res['reservation_date']) ?></td>
                            <td><?= formatDate($res['expiry_date']) ?></td>
                            <td><?= statusBadge($res['status']) ?></td>
                            <td class="actions">
                                <?php if ($res['status'] === 'pending'): ?>
                                    <a href="<?= baseUrl('public/librarian/reservations.php?action=fulfill&id=' . $res['reservation_id'] . '&csrf_token=' . Session::getCsrfToken()) ?>"
                                       class="btn btn-sm btn-success"
                                       onclick="return confirm('Fulfill this reservation?')">
                                        <i class="fa-solid fa-check"></i> Fulfill
                                    </a>

                                    <a href="<?= baseUrl('public/librarian/reservations.php?action=cancel&id=' . $res['reservation_id'] . '&csrf_token=' . Session::getCsrfToken()) ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Cancel this reservation?')">
                                        <i class="fa-solid fa-xmark"></i> Cancel
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">No actions</span>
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
