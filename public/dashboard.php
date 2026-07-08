<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

requireAuth();

$roleId = Session::getRoleId();
$summary = Report::getSummary();

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-gauge"></i> Dashboard</h1>
    <p>Welcome to LibraryHub, <?= e(getUserDisplayName()) ?></p>
</div>

<div class="dashboard-grid">
    <div class="stat-card">
        <div class="stat-icon stat-icon-primary">
            <i class="fa-solid fa-book"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= (int) $summary['total_books'] ?></span>
            <span class="stat-label">Total Books</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-secondary">
            <i class="fa-solid fa-users"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= (int) $summary['total_members'] ?></span>
            <span class="stat-label">Members</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-warning">
            <i class="fa-solid fa-hand-holding-book"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= (int) $summary['active_loans'] ?></span>
            <span class="stat-label">Active Loans</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-danger">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= (int) $summary['overdue_loans'] ?></span>
            <span class="stat-label">Overdue Loans</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-accent">
            <i class="fa-solid fa-bookmark"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= (int) $summary['pending_reservations'] ?></span>
            <span class="stat-label">Pending Reservations</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-info">
            <i class="fa-solid fa-money-bill-wave"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= formatMoney((float) $summary['pending_fines']) ?></span>
            <span class="stat-label">Pending Fines</span>
        </div>
    </div>
</div>

<?php if ($roleId === 1 || $roleId === 2): ?>

<div class="section">
    <div class="section-header">
        <h2><i class="fa-solid fa-bolt"></i> Quick Actions</h2>
    </div>
    <div class="quick-actions">
        <a href="<?= baseUrl('public/librarian/books.php?action=add') ?>" class="quick-action-card">
            <i class="fa-solid fa-plus"></i>
            <span>Add Book</span>
        </a>
        <a href="<?= baseUrl('public/librarian/loans.php?action=add') ?>" class="quick-action-card">
            <i class="fa-solid fa-hand-holding-book"></i>
            <span>Issue Loan</span>
        </a>
        <a href="<?= baseUrl('public/admin/members.php?action=add') ?>" class="quick-action-card">
            <i class="fa-solid fa-user-plus"></i>
            <span>Add Member</span>
        </a>
        <a href="<?= baseUrl('public/librarian/reservations.php') ?>" class="quick-action-card">
            <i class="fa-solid fa-bookmark"></i>
            <span>View Reservations</span>
        </a>
    </div>
</div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
