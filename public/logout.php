<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$auth = new Auth();
$auth->logout();

Session::setFlash('success', 'You have been logged out successfully.');
redirect(baseUrl('public/login.php'));
