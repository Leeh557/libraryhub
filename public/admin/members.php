<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';

requireRole(1); // Admin only

$member = new Member('', '');
$errors = [];
$editData = [];
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $formAction = $_POST['form_action'] ?? '';

        if ($formAction === 'create' || $formAction === 'update') {
            $validator = new Validator();
            $validator->required('first_name', $_POST['first_name'] ?? '')
                       ->maxLength('first_name', $_POST['first_name'] ?? '', 100);
            $validator->required('last_name', $_POST['last_name'] ?? '')
                       ->maxLength('last_name', $_POST['last_name'] ?? '', 100);
            $validator->required('email', $_POST['email'] ?? '')
                       ->email('email', $_POST['email'] ?? '');
            $validator->required('membership_date', $_POST['membership_date'] ?? '')
                       ->date('membership_date', $_POST['membership_date'] ?? '');

            if ($formAction === 'create') {
                $validator->required('password', $_POST['password'] ?? '')
                           ->minLength('password', $_POST['password'] ?? '', 6);
            }

            if ($validator->passes()) {
                $email = trim($_POST['email']);
                $firstName = trim($_POST['first_name']);
                $lastName = trim($_POST['last_name']);
                $phone = trim($_POST['phone'] ?? '');
                $address = trim($_POST['address'] ?? '');
                $membershipDate = $_POST['membership_date'];

                try {
                    if ($formAction === 'create') {
                        $password = $_POST['password'];
                        $newMember = new Member($email, $password);
                        $newMember->create($firstName, $lastName, $phone, $address);

                        // Update membership date manually if different from today
                        $userId = $newMember->getUserId();
                        if ($userId) {
                            $pdo = Database::getConnection();
                            $stmt = $pdo->prepare("UPDATE members SET membership_date = ? WHERE user_id = ?");
                            $stmt->execute([$membershipDate, $userId]);
                        }

                        Session::setFlash('success', 'Member created successfully.');
                        redirect(baseUrl('public/admin/members.php'));
                    } else {
                        $userId = (int) ($_POST['user_id'] ?? 0);
                        $updateData = [
                            'first_name'       => $firstName,
                            'last_name'        => $lastName,
                            'phone'            => $phone,
                            'address'          => $address,
                            'membership_date'  => $membershipDate,
                        ];
                        if (!empty($_POST['status'])) {
                            $updateData['status'] = $_POST['status'];
                        }
                        if (!empty($_POST['password'])) {
                            $pdo = Database::getConnection();
                            $hash = Auth::hashPassword($_POST['password']);
                            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                            $stmt->execute([$hash, $userId]);
                        }
                        $member->update($userId, $updateData);
                        Session::setFlash('success', 'Member updated successfully.');
                        redirect(baseUrl('public/admin/members.php'));
                    }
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
    $userId = (int) $_GET['id'];
    $csrf = $_GET['csrf_token'] ?? '';

    if (Session::validateCsrfToken($csrf)) {
        try {
            $member->delete($userId);
            Session::setFlash('success', 'Member deleted successfully.');
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
        }
    } else {
        Session::setFlash('error', 'Invalid request.');
    }
    redirect(baseUrl('public/admin/members.php'));
}

if ($action === 'edit' && isset($_GET['id'])) {
    $userId = (int) $_GET['id'];
    $memberData = $member->read($userId);
    if ($memberData) {
        $editData = [
            'user_id'         => $memberData['user_id'],
            'email'           => $memberData['email'],
            'first_name'      => $memberData['first_name'],
            'last_name'       => $memberData['last_name'],
            'phone'           => $memberData['phone'] ?? '',
            'address'         => $memberData['address'] ?? '',
            'membership_date' => $memberData['membership_date'],
            'status'          => $memberData['status'],
        ];
    }
}

$members = $member->getAll();

$pageTitle = 'Manage Members';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-users"></i> Manage Members</h1>
    <p>Add, edit, or remove library members.</p>
</div>

<?php if (!empty($errors)): ?>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>

<div class="section">
    <div class="section-header">
        <h2><?= $action === 'edit' ? 'Edit Member' : 'Add New Member' ?></h2>
        <a href="<?= baseUrl('public/admin/members.php') ?>" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left"></i> Back to List
        </a>
    </div>

    <form method="POST" action="" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">
        <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'update' : 'create' ?>">
        <?php if ($action === 'edit'): ?>
            <input type="hidden" name="user_id" value="<?= (int) ($editData['user_id'] ?? 0) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="first_name">First Name *</label>
            <input type="text" id="first_name" name="first_name" required
                   value="<?= old('first_name', $editData) ?>" maxlength="100">
        </div>

        <div class="form-group">
            <label for="last_name">Last Name *</label>
            <input type="text" id="last_name" name="last_name" required
                   value="<?= old('last_name', $editData) ?>" maxlength="100">
        </div>

        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" required
                   value="<?= old('email', $editData) ?>">
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone"
                   value="<?= old('phone', $editData) ?>">
        </div>

        <div class="form-group form-group-full">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2"><?= old('address', $editData) ?></textarea>
        </div>

        <div class="form-group">
            <label for="membership_date">Membership Date *</label>
            <input type="date" id="membership_date" name="membership_date" required
                   value="<?= old('membership_date', $editData) ?>">
        </div>

        <?php if ($action === 'edit'): ?>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active" <?= ($editData['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($editData['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="suspended" <?= ($editData['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>

        <div class="form-group">
            <label for="password">New Password (leave blank to keep current)</label>
            <input type="password" id="password" name="password" minlength="6">
        </div>
        <?php else: ?>
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required minlength="6">
        </div>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save"></i> <?= $action === 'edit' ? 'Update Member' : 'Create Member' ?>
            </button>
        </div>
    </form>
</div>

<?php else: ?>

<div class="section">
    <div class="section-header">
        <h2>Members List</h2>
        <a href="<?= baseUrl('public/admin/members.php?action=add') ?>" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Add Member
        </a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Membership Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">No members found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= e(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? '')) ?></td>
                            <td><?= e($m['email']) ?></td>
                            <td><?= e($m['phone'] ?? '-') ?></td>
                            <td><?= formatDate($m['membership_date'] ?? null) ?></td>
                            <td><?= statusBadge($m['status']) ?></td>
                            <td class="actions">
                                <a href="<?= baseUrl('public/admin/members.php?action=edit&id=' . $m['user_id']) ?>"
                                   class="btn btn-icon btn-edit">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <a href="<?= baseUrl('public/admin/members.php?action=delete&id=' . $m['user_id'] . '&csrf_token=' . Session::getCsrfToken()) ?>"
                                   class="btn btn-icon btn-delete"
                                   onclick="return confirm('Are you sure you want to delete this member?')">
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
