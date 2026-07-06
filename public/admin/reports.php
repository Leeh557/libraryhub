<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireRole(1); // Admin only

$summary = Report::getSummary();
$loansByMonth = Report::loansByMonth();
$membersByMonth = Report::membersByMonth();
$mostBorrowed = Report::mostBorrowedBooks(10);
$loansByCategory = Report::loansByCategory();

$pageTitle = 'System Reports';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-chart-pie"></i> System Reports</h1>
    <p>Overview of library activity and statistics.</p>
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
            <span class="stat-label">Total Members</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-warning">
            <i class="fa-solid fa-hand-holding-book"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= (int) $summary['total_loans'] ?></span>
            <span class="stat-label">Total Loans</span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-danger">
            <i class="fa-solid fa-money-bill-wave"></i>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= formatMoney((float) $summary['total_fines']) ?></span>
            <span class="stat-label">Total Fines</span>
        </div>
    </div>
</div>

<div class="reports-grid">
    <div class="section">
        <div class="section-header">
            <h2><i class="fa-solid fa-calendar"></i> Loans Per Month</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Total Loans</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($loansByMonth)): ?>
                        <tr><td colspan="2" class="empty-state">No data available.</td></tr>
                    <?php else: ?>
                        <?php foreach ($loansByMonth as $row): ?>
                            <tr>
                                <td><?= e($row['month']) ?></td>
                                <td><?= (int) $row['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section">
        <div class="section-header">
            <h2><i class="fa-solid fa-user-plus"></i> New Members Per Month</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>New Members</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($membersByMonth)): ?>
                        <tr><td colspan="2" class="empty-state">No data available.</td></tr>
                    <?php else: ?>
                        <?php foreach ($membersByMonth as $row): ?>
                            <tr>
                                <td><?= e($row['month']) ?></td>
                                <td><?= (int) $row['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section">
        <div class="section-header">
            <h2><i class="fa-solid fa-fire"></i> Most Borrowed Books</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Book Title</th>
                        <th>Borrow Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mostBorrowed)): ?>
                        <tr><td colspan="2" class="empty-state">No data available.</td></tr>
                    <?php else: ?>
                        <?php foreach ($mostBorrowed as $row): ?>
                            <tr>
                                <td><?= e($row['title']) ?></td>
                                <td><?= (int) $row['borrow_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section">
        <div class="section-header">
            <h2><i class="fa-solid fa-tags"></i> Loans by Category</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total Loans</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($loansByCategory)): ?>
                        <tr><td colspan="2" class="empty-state">No data available.</td></tr>
                    <?php else: ?>
                        <?php foreach ($loansByCategory as $row): ?>
                            <tr>
                                <td><?= e($row['category_name']) ?></td>
                                <td><?= (int) $row['total_loans'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
