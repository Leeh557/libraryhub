<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireAdminOrLibrarian();

$errors = [];
$editData = [];
$action = $_GET['action'] ?? 'list';
$book = new Book(0, '', '');
$categories = Category::getAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'create' || $formAction === 'update') {
            $validator = new Validator();
            $validator->required('title', $_POST['title'] ?? '')
                       ->maxLength('title', $_POST['title'] ?? '', 255);
            $validator->required('author', $_POST['author'] ?? '')
                       ->maxLength('author', $_POST['author'] ?? '', 255);
            $validator->required('category_id', $_POST['category_id'] ?? '')
                       ->numeric('category_id', $_POST['category_id'] ?? '');
            $validator->required('total_copies', $_POST['total_copies'] ?? '')
                       ->numeric('total_copies', $_POST['total_copies'] ?? '');

            if (!empty($_POST['publication_year'])) {
                $year = (int) $_POST['publication_year'];
                if ($year < 1000 || $year > 9999) {
                    $validator->maxLength('publication_year', 'invalid', 0, 'Invalid publication year.');
                }
            }

            if ($validator->passes()) {
                $data = [
                    'category_id'      => (int) $_POST['category_id'],
                    'title'            => trim($_POST['title']),
                    'author'           => trim($_POST['author']),
                    'publisher'        => trim($_POST['publisher'] ?? ''),
                    'isbn'             => trim($_POST['isbn'] ?? '') ?: null,
                    'publication_year' => !empty($_POST['publication_year']) ? (int) $_POST['publication_year'] : null,
                    'total_copies'     => (int) $_POST['total_copies'],
                    'available_copies' => (int) ($_POST['available_copies'] ?? $_POST['total_copies']),
                    'status'           => $_POST['status'] ?? 'available',
                ];

                try {
                    if ($formAction === 'create') {
                        $newBook = new Book(
                            $data['category_id'],
                            $data['title'],
                            $data['author'],
                            $data['publisher'],
                            $data['isbn'],
                            $data['publication_year'],
                            $data['total_copies'],
                            $data['status']
                        );
                        $newBook->create();
                        Session::setFlash('success', 'Book created successfully.');
                    } else {
                        $id = (int) ($_POST['book_id'] ?? 0);
                        $book->update($id, $data);
                        Session::setFlash('success', 'Book updated successfully.');
                    }
                    redirect(baseUrl('public/librarian/books.php'));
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

if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $csrf = $_GET['csrf_token'] ?? '';

    if (Session::validateCsrfToken($csrf)) {
        try {
            $book->delete($id);
            Session::setFlash('success', 'Book deleted successfully.');
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }
    } else {
        Session::setFlash('error', 'Invalid request.');
    }
    redirect(baseUrl('public/librarian/books.php'));
}

if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $bookData = $book->read($id);
    if ($bookData) {
        $editData = [
            'book_id'          => $bookData['book_id'],
            'category_id'      => $bookData['category_id'],
            'title'            => $bookData['title'],
            'author'           => $bookData['author'],
            'publisher'        => $bookData['publisher'] ?? '',
            'isbn'             => $bookData['isbn'] ?? '',
            'publication_year' => $bookData['publication_year'] ?? '',
            'total_copies'     => $bookData['total_copies'],
            'available_copies' => $bookData['available_copies'],
            'status'           => $bookData['status'],
        ];
    }
}

$search = trim($_GET['search'] ?? '');
$categoryFilter = !empty($_GET['category_id']) ? (int) $_GET['category_id'] : null;
$statusFilter = $_GET['status'] ?? '';
$books = Book::search($search, $categoryFilter, $statusFilter ?: null);

$pageTitle = 'Manage Books';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-book"></i> Manage Books</h1>
    <p>Add, edit, search, and manage library books.</p>
</div>

<?php if (!empty($errors)): ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>

<div class="section">
    <div class="section-header">
        <h2><?= $action === 'edit' ? 'Edit Book' : 'Add New Book' ?></h2>
        <a href="<?= baseUrl('public/librarian/books.php') ?>" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>

    <form method="POST" action="" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">
        <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
        <?php if ($action === 'edit'): ?>
            <input type="hidden" name="book_id" value="<?= (int) ($editData['book_id'] ?? 0) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="title">Title *</label>
            <input type="text" id="title" name="title" required
                   value="<?= old('title', $editData) ?>" maxlength="255">
        </div>

        <div class="form-group">
            <label for="author">Author *</label>
            <input type="text" id="author" name="author" required
                   value="<?= old('author', $editData) ?>" maxlength="255">
        </div>

        <div class="form-group">
            <label for="publisher">Publisher</label>
            <input type="text" id="publisher" name="publisher"
                   value="<?= old('publisher', $editData) ?>" maxlength="255">
        </div>

        <div class="form-group">
            <label for="isbn">ISBN</label>
            <input type="text" id="isbn" name="isbn"
                   value="<?= old('isbn', $editData) ?>" maxlength="20">
        </div>

        <div class="form-group">
            <label for="publication_year">Publication Year</label>
            <input type="number" id="publication_year" name="publication_year" min="1000" max="9999"
                   value="<?= old('publication_year', $editData) ?>">
        </div>

        <div class="form-group">
            <label for="category_id">Category *</label>
            <select id="category_id" name="category_id" required
                <?php if (empty($categories)): ?>
                    <option value="">No categories available</option>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['category_id'] ?>"
                            <?= (int) ($editData['category_id'] ?? 0) === (int) $cat['category_id'] ? 'selected' : '' ?>>
                            <?= e($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="total_copies">Total Copies *</label>
            <input type="number" id="total_copies" name="total_copies" required min="1"
                   value="<?= (int) old('total_copies', $editData) ?: 1 ?>">
        </div>

        <?php if ($action === 'edit'): ?>
        <div class="form-group">
            <label for="available_copies">Available Copies *</label>
            <input type="number" id="available_copies" name="available_copies" required min="0"
                   value="<?= (int) old('available_copies', $editData) ?>">
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="available" <?= ($editData['status'] ?? '') === 'available' ? 'selected' : '' ?>>Available</option>
                <option value="unavailable" <?= ($editData['status'] ?? '') === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                <option value="archived" <?= ($editData['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
            </select>
        </div>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> <?= $action === 'edit' ? 'Update Book' : 'Create Book' ?>
            </button>
        </div>
    </form>
</div>

<?php else: ?>

<div class="section">
    <div class="section-header">
        <h2>Books List</h2>
        <a href="<?= baseUrl('public/librarian/books.php?action=add') ?>" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Add Book
        </a>
    </div>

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

            <select name="status">
                <option value="">All Statuses</option>
                <option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>>Available</option>
                <option value="unavailable" <?= $statusFilter === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Archived</option>
            </select>

            <button type="submit" class="btn btn-secondary">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>
            <a href="<?= baseUrl('public/librarian/books.php') ?>" class="btn btn-outline">Clear</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>ISBN</th>
                    <th>Copies</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($books)): ?>
                    <tr>
                        <td colspan="7" class="empty-state">No books found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($books as $b): ?>
                        <tr>
                            <td><?= e($b['title']) ?></td>
                            <td><?= e($b['author']) ?></td>
                            <td><?= e($b['category_name']) ?></td>
                            <td><?= e($b['isbn'] ?? '-') ?></td>
                            <td><?= (int) $b['available_copies'] ?> / <?= (int) $b['total_copies'] ?></td>
                            <td><?= statusBadge($b['status']) ?></td>
                            <td class="actions">
                                <a href="<?= baseUrl('public/librarian/books.php?action=edit&id=' . $b['book_id']) ?>"
                                   class="btn btn-icon btn-edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <a href="<?= baseUrl('public/librarian/books.php?action=delete&id=' . $b['book_id'] . '&csrf_token=' . Session::getCsrfToken()) ?>"
                                   class="btn btn-icon btn-delete"
                                   onclick="return confirm('Are you sure you want to delete this book?')">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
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
