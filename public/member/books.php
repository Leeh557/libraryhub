<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireRole(3); // Member only

$errors = [];
$success = '';

$memberModel = new Member('', '');
$memberId = $memberModel->getMemberIdByUserId(Session::getUserId());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'reserve' && $memberId) {
            $bookId = (int) ($_POST['book_id'] ?? 0);
            $expiryDate = date('Y-m-d', strtotime('+7 days'));

            try {
                $reservation = new Reservation($bookId, $memberId, $expiryDate);
                $reservation->create();
                $success = 'Book reserved successfully.';
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
}

$search = trim($_GET['search'] ?? '');
$categoryFilter = !empty($_GET['category_id']) ? (int) $_GET['category_id'] : null;
$categories = Category::getAll();
$books = Book::getAvailable();

if ($search || $categoryFilter) {
    $books = Book::search($search, $categoryFilter);
    $books = array_filter($books, fn($b) => $b['status'] === 'available' && $b['available_copies'] > 0);
}

$pageTitle = 'Browse Books';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-book"></i> Browse Books</h1>
    <p>Find and reserve available books.</p>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<div class="section">
    <form method="GET" action="" class="search-form">
        <div class="search-fields">
            <input type="text" name="search" placeholder="Search by title, author, ISBN..."
                   value="<?= e($search) ?>">

            <select name="category_id">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['category_id'] ?>"
                        <?= $categoryFilter === (int) $cat['category_id'] ? 'selected' : '' ?>>
                        <?= e($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-secondary">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>
            <a href="<?= baseUrl('public/member/books.php') ?>" class="btn btn-outline">Clear</a>
        </div>
    </form>

    <?php if (empty($books)): ?>
        <div class="empty-state-card">
            <i class="fa-solid fa-book-open"></i>
            <p>No available books found.</p>
        </div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($books as $b): ?>
                <div class="book-card">
                    <div class="book-cover">
                        <i class="fa-solid fa-book"></i>
                    </div>
                    <div class="book-info">
                        <h3><?= e($b['title']) ?></h3>
                        <p class="book-author">by <?= e($b['author']) ?></p>
                        <p class="book-meta">
                            <span><i class="fa-solid fa-tags"></i> <?= e($b['category_name']) ?></span>
                            <span><i class="fa-solid fa-hashtag"></i> <?= e($b['isbn'] ?? 'No ISBN') ?></span>
                        </p>
                        <p class="book-copies">
                            <i class="fa-solid fa-boxes-stacked"></i>
                            <?= (int) $b['available_copies'] ?> of <?= (int) $b['total_copies'] ?> available
                        </p>

                        <form method="POST" action="" class="book-action">
                            <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">
                            <input type="hidden" name="action" value="reserve">
                            <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-bookmark"></i> Reserve
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
