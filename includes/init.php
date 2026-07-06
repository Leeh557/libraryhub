<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../classes/Session.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Encryption.php';
require_once __DIR__ . '/../classes/Validator.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/AuditLog.php';
require_once __DIR__ . '/../classes/CrudInterface.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Member.php';
require_once __DIR__ . '/../classes/Librarian.php';
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/../classes/Category.php';
require_once __DIR__ . '/../classes/Book.php';
require_once __DIR__ . '/../classes/Loan.php';
require_once __DIR__ . '/../classes/Reservation.php';
require_once __DIR__ . '/../classes/Fine.php';
require_once __DIR__ . '/../classes/Report.php';
require_once __DIR__ . '/functions.php';

Session::start();

$flashMessages = Session::getFlash();
