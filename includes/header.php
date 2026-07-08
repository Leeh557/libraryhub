<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'LibraryHub') ?></title>
    <link rel="stylesheet" href="<?= baseUrl('public/css/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <?php if (Session::isLoggedIn()): ?>
    <div class="layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <i class="fa-solid fa-book-open"></i>
                <span>LibraryHub</span>
                <button class="sidebar-close" id="sidebarClose" aria-label="Close menu">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <nav class="sidebar-nav">
                <?php $roleId = Session::getRoleId(); ?>

                <a href="<?= baseUrl('public/dashboard.php') ?>" class="<?= isActivePage('dashboard.php') ?>">
                    <i class="fa-solid fa-gauge"></i> Dashboard
                </a>

                <!-- Admin links -->
                <?php if ($roleId === 1): ?>
                <a href="<?= baseUrl('public/admin/librarians.php') ?>" class="<?= isActivePage('librarians.php') ?>">
                    <i class="fa-solid fa-user-tie"></i> Librarians
                </a>
                <a href="<?= baseUrl('public/admin/members.php') ?>" class="<?= isActivePage('members.php') ?>">
                    <i class="fa-solid fa-users"></i> Members
                </a>
                <a href="<?= baseUrl('public/admin/reports.php') ?>" class="<?= isActivePage('reports.php') ?>">
                    <i class="fa-solid fa-chart-pie"></i> Reports
                </a>
                <a href="<?= baseUrl('public/admin/audit_logs.php') ?>" class="<?= isActivePage('audit_logs.php') ?>">
                    <i class="fa-solid fa-clock-rotate-left"></i> Audit Logs
                </a>
                <?php endif; ?>

                <!-- Librarian links -->
                <?php if ($roleId === 1 || $roleId === 2): ?>
                <a href="<?= baseUrl('public/librarian/books.php') ?>" class="<?= isActivePage('books.php') ?>">
                    <i class="fa-solid fa-book"></i> Books
                </a>
                <a href="<?= baseUrl('public/librarian/categories.php') ?>" class="<?= isActivePage('categories.php') ?>">
                    <i class="fa-solid fa-tags"></i> Categories
                </a>
                <a href="<?= baseUrl('public/librarian/loans.php') ?>" class="<?= isActivePage('loans.php') ?>">
                    <i class="fa-solid fa-hand-holding-book"></i> Loans
                </a>
                <a href="<?= baseUrl('public/librarian/reservations.php') ?>" class="<?= isActivePage('reservations.php') ?>">
                    <i class="fa-solid fa-bookmark"></i> Reservations
                </a>
                <a href="<?= baseUrl('public/librarian/fines.php') ?>" class="<?= isActivePage('fines.php') ?>">
                    <i class="fa-solid fa-money-bill-wave"></i> Fines
                </a>
                <?php endif; ?>

                <!-- Member links -->
                <?php if ($roleId === 3): ?>
                <a href="<?= baseUrl('public/member/books.php') ?>" class="<?= isActivePage('books.php') ?>">
                    <i class="fa-solid fa-book"></i> Browse Books
                </a>
                <a href="<?= baseUrl('public/member/my_loans.php') ?>" class="<?= isActivePage('my_loans.php') ?>">
                    <i class="fa-solid fa-hand-holding-book"></i> My Loans
                </a>
                <a href="<?= baseUrl('public/member/my_reservations.php') ?>" class="<?= isActivePage('my_reservations.php') ?>">
                    <i class="fa-solid fa-bookmark"></i> My Reservations
                </a>
                <a href="<?= baseUrl('public/member/my_fines.php') ?>" class="<?= isActivePage('my_fines.php') ?>">
                    <i class="fa-solid fa-money-bill-wave"></i> My Fines
                </a>
                <?php endif; ?>

                <a href="<?= baseUrl('public/logout.php') ?>" class="logout">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </nav>
        </aside>

        <div class="main">
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="user-info">
                    <i class="fa-solid fa-circle-user"></i>
                    <span><?= e(getUserDisplayName()) ?></span>
                    <span class="role-badge"><?= e(roleName((int) Session::getRoleId())) ?></span>
                </div>
            </header>

            <main class="content">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>">
                        <?= e($flash['message']) ?>
                    </div>
                <?php endforeach; ?>
    <?php else: ?>
    <main class="public-main">
        <?php foreach ($flashMessages as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
