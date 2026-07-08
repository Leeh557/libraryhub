<?php

declare(strict_types=1);

require_once __DIR__ . '/../classes/Migrator.php';

/**
 * Visual migration page for LibraryHub.
 *
 * Keep this file OUT of production, or protect it with authentication/IP rules.
 */

// Simple access protection: localhost only by default, or provide a token.
$allowedIps = ['127.0.0.1', '::1'];
$accessToken = getenv('MIGRATE_TOKEN') ?: '';
$providedToken = $_GET['token'] ?? $_POST['token'] ?? '';

$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$isLocal = in_array($clientIp, $allowedIps, true);
$hasToken = $accessToken !== '' && hash_equals($accessToken, $providedToken);

if (! $isLocal && ! $hasToken) {
    http_response_code(403);
    die('Access denied. Run from localhost or provide MIGRATE_TOKEN.');
}

$migrator = new Migrator();
$connected = $migrator->canConnect();
$message = '';
$error = '';

$action = $_POST['action'] ?? '';

if ($connected && in_array($action, ['migrate', 'rollback', 'seed'], true)) {
    try {
        if ($action === 'migrate') {
            $result = $migrator->migrate();
            if ($result['applied'] > 0) {
                $message = "Applied {$result['applied']} migration(s).";
            } else {
                $message = 'No new migrations to apply.';
            }
            if (! empty($result['errors'])) {
                $error = implode(' | ', $result['errors']);
            }
        } elseif ($action === 'rollback') {
            $result = $migrator->rollback();
            if ($result['rolledBack']) {
                $message = "Rolled back migration {$result['version']}.";
            } else {
                $error = $result['error'];
            }
        } elseif ($action === 'seed') {
            $version = $_POST['version'] ?? '';
            $result = $migrator->seed($version);
            if ($result['seeded']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$migrations = $connected ? $migrator->getMigrations() : [];
$appliedCount = count(array_filter($migrations, static fn ($m) => $m['applied']));
$pendingCount = count($migrations) - $appliedCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibraryHub Migrations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; padding: 2rem 0; }
        .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: .4rem; }
        .applied { background: #198754; }
        .pending { background: #dc3545; }
        pre.sql { background: #f8f9fa; padding: .75rem; border-radius: .25rem; max-height: 200px; overflow: auto; }
        .card { border: 0; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">LibraryHub Migration Manager</h1>
                <p class="text-muted mb-0">Run and track database migrations visually.</p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to Home</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Connection Status</h5>
                        <?php if ($connected): ?>
                            <p class="card-text text-success">
                                <span class="status-dot applied"></span> Connected to the database.
                            </p>
                        <?php else: ?>
                            <p class="card-text text-danger">
                                <span class="status-dot pending"></span> Could not connect.
                            </p>
                            <p class="small text-muted"><?= htmlspecialchars($migrator->connectionError(), ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Actions</h5>
                        <div class="d-grid gap-2">
                            <form method="post" class="d-grid" onsubmit="return confirm('Run all pending migrations?');">
                                <input type="hidden" name="action" value="migrate">
                                <button type="submit" class="btn btn-primary" <?= $connected ? '' : 'disabled' ?>>
                                    Run Pending Migrations <span class="badge bg-light text-dark"><?= $pendingCount ?></span>
                                </button>
                            </form>

                            <form method="post" class="d-grid" onsubmit="return confirm('Roll back the last migration?');">
                                <input type="hidden" name="action" value="rollback">
                                <button type="submit" class="btn btn-warning" <?= $connected && $appliedCount ? '' : 'disabled' ?>>Roll Back Latest Migration</button>
                            </form>

                            <form method="post" class="d-grid" onsubmit="return confirm('Re-apply seed data?');">
                                <input type="hidden" name="action" value="seed">
                                <input type="hidden" name="version" value="2026_07_08_000011">
                                <button type="submit" class="btn btn-success" <?= $connected ? '' : 'disabled' ?>>Seed Sample Data</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Migration Files</h5>

                        <?php if (! $connected): ?>
                            <p class="text-muted">Connect to the database to view migrations.</p>
                        <?php elseif (empty($migrations)): ?>
                            <p class="text-muted">No migration files found in <code>/migrations</code>.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Status</th>
                                            <th>Version</th>
                                            <th>Name</th>
                                            <th class="text-end">SQL</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($migrations as $migration): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($migration['applied']): ?>
                                                        <span class="badge bg-success">Applied</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><code><?= htmlspecialchars($migration['version'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                                <td><?= htmlspecialchars($migration['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#sql-<?= htmlspecialchars($migration['version'], ENT_QUOTES, 'UTF-8') ?>">View</button>
                                                </td>
                                            </tr>
                                            <tr class="collapse" id="sql-<?= htmlspecialchars($migration['version'], ENT_QUOTES, 'UTF-8') ?>">
                                                <td colspan="4">
                                                    <pre class="sql"><?= htmlspecialchars(file_get_contents($migration['path']) ?: '', ENT_QUOTES, 'UTF-8') ?></pre>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
