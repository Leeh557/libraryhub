<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireAdminOrLibrarian();

$errors = [];
$editData = [];
$action = $_GET['action'] ?? 'list';
$category = new Category('', null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'create' || $formAction === 'update') {
            $validator = new Validator();
            $validator->required('category_name', $_POST['category_name'] ?? '')
                       ->maxLength('category_name', $_POST['category_name'] ?? '', 100);

            if ($validator->passes()) {
                $name = trim($_POST['category_name']);
                $description = trim($_POST['description'] ?? '');
                $description = $description !== '' ? $description : null;

                try {
                    if ($formAction === 'create') {
                        $newCategory = new Category($name, $description);
                        $newCategory->create();
                        Session::setFlash('success', 'Category created successfully.');
                    } else {
                        $id = (int) ($_POST['category_id'] ?? 0);
                        $category->update($id, [
                            'category_name' => $name,
                            'description'   => $description,
                        ]);
                        Session::setFlash('success', 'Category updated successfully.');
                    }
                    redirect(baseUrl('public/librarian/categories.php'));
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
            $category->delete($id);
            Session::setFlash('success', 'Category deleted successfully.');
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }
    } else {
        Session::setFlash('error', 'Invalid request.');
    }
    redirect(baseUrl('public/librarian/categories.php'));
}

if ($action === 'edit' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $categoryData = $category->read($id);
    if ($categoryData) {
        $editData = [
            'category_id' => $categoryData['category_id'],
            'category_name' => $categoryData['category_name'],
            'description' => $categoryData['description'] ?? '',
        ];
    }
}

$categories = Category::getAll();

$pageTitle = 'Manage Categories';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-tags"></i> Manage Categories</h1>
    <p>Organize books into categories.</p>
</div>

<?php if (!empty($errors)): ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>

<div class="section">
    <div class="section-header">
        <h2><?= $action === 'edit' ? 'Edit Category' : 'Add New Category' ?></h2>
        <a href="<?= baseUrl('public/librarian/categories.php') ?>" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
    </div>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">
        <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
        <?php if ($action === 'edit'): ?>
            <input type="hidden" name="category_id" value="<?= (int) ($editData['category_id'] ?? 0) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="category_name">Category Name *</label>
            <input type="text" id="category_name" name="category_name" required
                   value="<?= old('category_name', $editData) ?>" maxlength="100">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= old('description', $editData) ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> <?= $action === 'edit' ? 'Update Category' : 'Create Category' ?>
            </button>
        </div>
    </form>
</div>

<?php else: ?>

<div class="section">
    <div class="section-header">
        <h2>Categories List</h2>
        <a href="<?= baseUrl('public/librarian/categories.php?action=add') ?>" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Add Category
        </a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="4" class="empty-state">No categories found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= e($cat['category_name']) ?></td>
                            <td><?= e($cat['description'] ?? '-') ?></td>
                            <td><?= formatDate($cat['created_at'] ?? null) ?></td>
                            <td class="actions">
                                <a href="<?= baseUrl('public/librarian/categories.php?action=edit&id=' . $cat['category_id']) ?>"
                                   class="btn btn-icon btn-edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <a href="<?= baseUrl('public/librarian/categories.php?action=delete&id=' . $cat['category_id'] . '&csrf_token=' . Session::getCsrfToken()) ?>"
                                   class="btn btn-icon btn-delete"
                                   onclick="return confirm('Are you sure you want to delete this category?')">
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
