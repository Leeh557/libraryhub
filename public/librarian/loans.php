<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireAdminOrLibrarian();

$errors = [];
$editData = [];
$action = $_GET['action'] ?? 'list';

$memberModel = new Member('', '');
$bookModel = new Book(0, '', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'create_loan') {
            $validator = new Validator();
            $validator->required('member_id', $_POST['member_id'] ?? '')
                       ->numeric('member_id', $_POST['member_id'] ?? '');
            $validator->required('book_id', $_POST['book_id'] ?? '')
                       ->numeric('book_id', $_POST['book_id'] ?? '');
            $validator->required('due_date', $_POST['due_date'] ?? '')
                       ->date('due_date', $_POST['due_date'] ?? '');

            if ($validator->passes()) {
                $memberId = (int) $_POST['member_id'];
                $bookId = (int) $_POST['book_id'];
                $dueDate = $_POST['due_date'];
                $userId = Session::getUserId();

                try {
                    $loan = new Loan($bookId, $memberId, $userId, $dueDate);
                    $loan->create();
                    Session::setFlash('success', 'Book loaned successfully.');
                    redirect(baseUrl('public/librarian/loans.php'));
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                    $editData = $_POST;
                }
            } else {
                $errors = array_values($validator->getErrors());
                $editData = $_POST;
            }
        }
    }
}

if ($action === 'return' && isset($_GET['id'])) {
    $loanId = (int) $_GET['id'];
    $csrf = $_GET['csrf_token'] ?? '';

    if (Session::validateCsrfToken($csrf)) {
        try {
            $loan = new Loan(0, 0, 0, '');
            $loan->returnBook($loanId);
            Session::setFlash('success', 'Book returned successfully.');
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }
    } else {
        Session::setFlash('error', 'Invalid request.');
    }
    redirect(baseUrl('public/librarian/loans.php'));
}

$members = $memberModel->getAll();
$books = Book::getAvailable();
$loans = Loan::getAll();
$statusFilter = $_GET['status'] ?? '';

if ($statusFilter) {
    $loans = array_filter($loans, fn($loan) => $loan['status'] === $statusFilter);
}

$pageTitle = 'Manage Loans';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-hand-holding-book"></i> Manage Loans</h1>
    <p>Issue books to members and process returns.</p>
</div>

<?php if (!empty($errors)): ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($action === 'add'): ?>

<div class="section">
    <div class="section-header">
        <h2>Issue New Loan</h2>
        <a href="<?= baseUrl('public/librarian/loans.php') ?>" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">
        <input type="hidden" name="form_action" value="create_loan">

        <div class="form-group">
            <label for="member_id">Member *</label>
            <select id="member_id" name="member_id" required
                <?php if (empty($members)): ?>
                    <option value="">No members available</option>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= (int) $m['member_id'] ?>"
                            <?= (int) ($editData['member_id'] ?? 0) === (int) $m['member_id'] ? 'selected' : '' ?>>
                            <?= e(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? '') . ' (' . $m['email'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="book_id">Book *</label>
            <select id="book_id" name="book_id" required
                <?php if (empty($books)): ?>
                    <option value="">No available books</option>
                <?php else: ?>
                    <?php foreach ($books as $b): ?>
                        <option value="<?= (int) $b['book_id'] ?>"
                            <?= (int) ($editData['book_id'] ?? 0) === (int) $b['book_id'] ? 'selected' : '' ?>>
                            <?= e($b['title'] . ' by ' . $b['author'] . ' (' . $b['available_copies'] . ' available)') ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="due_date">Due Date *</label>
            <input type="date" id="due_date" name="due_date" required
                   value="<?= old('due_date', $editData) ?>"
                   min="<?= date('Y-m-d') ?>">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-hand-holding-book"></i> Issue Loan
            </button>
        </div>
    </form>
</div>

<?php else: ?>

<div class="section">
    <div class="section-header">
        <h2>Loans List</h2>
        <div class="section-actions">
            <form method="GET" action="" class="inline-form">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="borrowed" <?= $statusFilter === 'borrowed' ? 'selected' : '' ?>>Borrowed</option>
                    <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>>Returned</option>
                    <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                </select>
            </form>

            <a href="<?= baseUrl('public/librarian/loans.php?action=add') ?>" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Issue Loan
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Member</th>
                    <th>Loan Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th>Fine</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($loans)): ?>
                    <tr>
                        <td colspan="8" class="empty-state">No loans found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($loans as $loan): ?>
                        <tr class="<?= $loan['status'] === 'overdue' ? 'row-danger' : '' ?>">
                            <td><?= e($loan['title']) ?></td>
                            <td><?= e(($loan['first_name'] ?? '') . ' ' . ($loan['last_name'] ?? '')) ?></td>
                            <td><?= formatDate($loan['loan_date']) ?></td>
                            <td><?= formatDate($loan['due_date']) ?></td>
                            <td><?= formatDate($loan['return_date'] ?? null) ?></td>
                            <td><?= statusBadge($loan['status']) ?></td>
                            <td><?= formatMoney((float) ($loan['fine_amount'] ?? 0)) ?></td>
                            <td class="actions">
                                <?php if ($loan['status'] === 'borrowed'): ?>
                                    <a href="<?= baseUrl('public/librarian/loans.php?action=return&id=' . $loan['loan_id'] . '&csrf_token=' . Session::getCsrfToken()) ?>"
                                       class="btn btn-sm btn-success"
                                       onclick="return confirm('Confirm return of this book?')">
                                        <i class="fa-solid fa-rotate-left"></i> Return
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Returned</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
