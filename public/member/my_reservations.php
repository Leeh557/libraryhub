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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $reservationId = (int) ($_POST['reservation_id'] ?? 0);
        try {
            $reservation = new Reservation(0, 0, '');
            $reservation->cancel($reservationId);
            Session::setFlash('success', 'Reservation cancelled successfully.');
            redirect(baseUrl('public/member/my_reservations.php'));
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$reservations = Reservation::getByMember($memberId);

$pageTitle = 'My Reservations';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-bookmark"></i> My Reservations</h1>
    <p>View and manage your book reservations.</p>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="section">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Reservation Date</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                    <tr>
                        <td colspan="5" class="empty-state">You have no reservations.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reservations as $res): ?>
                        <tr>
                            <td><?= e($res['title']) ?></td>
                            <td><?= formatDate($res['reservation_date']) ?></td>
                            <td><?= formatDate($res['expiry_date']) ?></td>
                            <td><?= statusBadge($res['status']) ?></td>
                            <td class="actions">
                                <?php if ($res['status'] === 'pending'): ?>
                                    <form method="POST" action="" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">
                                        <input type="hidden" name="reservation_id" value="<?= (int) $res['reservation_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Cancel this reservation?')">
                                            <i class="fa-solid fa-xmark"></i> Cancel
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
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
