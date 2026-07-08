<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

if (Session::isLoggedIn()) {
    redirect(baseUrl('public/dashboard.php'));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!Session::validateCsrfToken($csrf)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $validator = new Validator();
        $validator->required('email', $email)->email('email', $email);
        $validator->required('password', $password)->minLength('password', $password, 6);

        if ($validator->passes()) {
            $auth = new Auth();
            $user = $auth->login($email, $password);

            if ($user) {
                Session::setFlash('success', 'Welcome back, ' . e($user['email']) . '!');
                redirect(baseUrl('public/dashboard.php'));
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = $validator->getFirstError() ?? 'Please correct the errors below.';
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fa-solid fa-book-open"></i>
            <h2>LibraryHub</h2>
            <p>Please sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= e(Session::getCsrfToken()) ?>">

            <div class="form-group">
                <label for="email">
                    <i class="fa-solid fa-envelope"></i> Email Address
                </label>
                <input type="email" id="email" name="email" value="<?= old('email') ?>" required
                       placeholder="Enter your email">
            </div>

            <div class="form-group">
                <label for="password">
                    <i class="fa-solid fa-lock"></i> Password
                </label>
                <input type="password" id="password" name="password" required
                       placeholder="Enter your password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In
            </button>
        </form>

        <div class="auth-footer">
            <p><strong>Demo Accounts:</strong></p>
            <ul class="demo-list">
                <li>Admin: <code>admin@libraryhub.com / admin123</code></li>
                <li>Librarian: <code>librarian@libraryhub.com / librarian123</code></li>
                <li>Member: <code>member@libraryhub.com / member123</code></li>
            </ul>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
