<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

// Redirect logged-in users to dashboard
if (Session::isLoggedIn()) {
    redirect(baseUrl('public/dashboard.php'));
}

$pageTitle = 'Welcome to LibraryHub';
include __DIR__ . '/../includes/header.php';
?>

<section class="landing-hero">
    <div class="landing-hero-bg">
        <div class="landing-shape landing-shape-1"></div>
        <div class="landing-shape landing-shape-2"></div>
        <div class="landing-shape landing-shape-3"></div>
    </div>

    <div class="landing-container">
        <nav class="landing-nav">
            <a href="<?= baseUrl('index.php') ?>" class="landing-logo">
                <i class="fa-solid fa-book-open"></i>
                <span>LibraryHub</span>
            </a>
            <a href="<?= baseUrl('public/login.php') ?>" class="btn btn-secondary">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In
            </a>
        </nav>

        <div class="landing-hero-content">
            <div class="landing-hero-text">
                <div class="landing-badge">
                    <i class="fa-solid fa-shield-halved"></i>
                    Secure & Modern Library System
                </div>
                <h1>Manage Your Library with Confidence</h1>
                <p>
                    A complete digital solution for book borrowing, member management,
                    reservations, fines, and insightful reports — all in one secure place.
                </p>
                <div class="landing-hero-actions">
                    <a href="<?= baseUrl('public/login.php') ?>" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-right-to-bracket"></i> Get Started
                    </a>
                    <a href="#features" class="btn btn-outline btn-lg">
                        <i class="fa-solid fa-circle-arrow-down"></i> Explore Features
                    </a>
                </div>
                <div class="landing-stats">
                    <div class="landing-stat">
                        <span class="landing-stat-number">10K+</span>
                        <span class="landing-stat-label">Books Managed</span>
                    </div>
                    <div class="landing-stat">
                        <span class="landing-stat-number">5K+</span>
                        <span class="landing-stat-label">Active Members</span>
                    </div>
                    <div class="landing-stat">
                        <span class="landing-stat-number">99%</span>
                        <span class="landing-stat-label">Uptime</span>
                    </div>
                </div>
            </div>
            <div class="landing-hero-visual">
                <div class="landing-book-stack">
                    <div class="landing-book landing-book-1">
                        <i class="fa-solid fa-book"></i>
                    </div>
                    <div class="landing-book landing-book-2">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div class="landing-book landing-book-3">
                        <i class="fa-solid fa-book-journal-whills"></i>
                    </div>
                </div>
                <div class="landing-floating-card landing-card-1">
                    <i class="fa-solid fa-hand-holding-book"></i>
                    <span>Easy Loans</span>
                </div>
                <div class="landing-floating-card landing-card-2">
                    <i class="fa-solid fa-bookmark"></i>
                    <span>Reservations</span>
                </div>
                <div class="landing-floating-card landing-card-3">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Reports</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="features" class="landing-features-section">
    <div class="landing-container">
        <div class="landing-section-header">
            <span class="landing-section-tag">Features</span>
            <h2>Everything You Need in a Library System</h2>
            <p>Built with simplicity, security, and efficiency in mind for librarians, admins, and members.</p>
        </div>

        <div class="landing-features-grid">
            <div class="landing-feature-card">
                <div class="landing-feature-icon">
                    <i class="fa-solid fa-book"></i>
                </div>
                <h3>Book Management</h3>
                <p>Add, edit, categorize, and search books with real-time availability tracking.</p>
            </div>
            <div class="landing-feature-card">
                <div class="landing-feature-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
                <h3>Member Portal</h3>
                <p>Members can browse, reserve, and keep track of their loans and fines.</p>
            </div>
            <div class="landing-feature-card">
                <div class="landing-feature-icon">
                    <i class="fa-solid fa-hand-holding-book"></i>
                </div>
                <h3>Loans & Returns</h3>
                <p>Issue and return books in seconds with automatic due-date and fine calculations.</p>
            </div>
            <div class="landing-feature-card">
                <div class="landing-feature-icon">
                    <i class="fa-solid fa-bookmark"></i>
                </div>
                <h3>Reservations</h3>
                <p>Reserve popular books and get notified when copies become available.</p>
            </div>
            <div class="landing-feature-card">
                <div class="landing-feature-icon">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>
                <h3>Fine Management</h3>
                <p>Automatically calculate overdue fines and record payments easily.</p>
            </div>
            <div class="landing-feature-card">
                <div class="landing-feature-icon">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
                <h3>Reports & Analytics</h3>
                <p>Generate reports on loans, members, overdue books, and monthly trends.</p>
            </div>
        </div>
    </div>
</section>

<section class="landing-security-section">
    <div class="landing-container">
        <div class="landing-security-grid">
            <div class="landing-security-visual">
                <div class="landing-shield">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
            </div>
            <div class="landing-security-text">
                <span class="landing-section-tag">Security First</span>
                <h2>Your Data is Protected</h2>
                <p>
                    LibraryHub encrypts sensitive member and book data using AES-256-GCM,
                    secures authentication with hashed passwords, and protects every form with CSRF tokens.
                </p>
                <ul class="landing-security-list">
                    <li><i class="fa-solid fa-check"></i> AES-256-GCM encryption for sensitive records</li>
                    <li><i class="fa-solid fa-check"></i> Role-based access control</li>
                    <li><i class="fa-solid fa-check"></i> CSRF protection on all forms</li>
                    <li><i class="fa-solid fa-check"></i> PDO prepared statements prevent SQL injection</li>
                    <li><i class="fa-solid fa-check"></i> Secure session handling</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="landing-cta-section">
    <div class="landing-container">
        <div class="landing-cta-card">
            <h2>Ready to Transform Your Library?</h2>
            <p>Login now and experience a smarter way to manage books, members, and operations.</p>
            <a href="<?= baseUrl('public/login.php') ?>" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In Now
            </a>
        </div>
    </div>
</section>

<footer class="landing-footer">
    <div class="landing-container">
        <div class="landing-footer-content">
            <a href="<?= baseUrl('index.php') ?>" class="landing-logo">
                <i class="fa-solid fa-book-open"></i>
                <span>LibraryHub</span>
            </a>
            <p>Built with PHP OOP, MySQL, and modern secure practices.</p>
        </div>
    </div>
</footer>

<?php include __DIR__ . '/../includes/footer.php'; ?>
