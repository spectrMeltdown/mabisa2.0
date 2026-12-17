<?php

declare(strict_types=1);

require_once __DIR__ . '/core/db/db.php';
require_once __DIR__ . '/core/common/session.php';

// Send the visitor to the login page, or straight to the dashboard when there
// is a session.
if (currentUserId($pdo) === null) {
    header('Location: app/Admin/login.php');
    exit;
}

header('Location: app/Admin/dashboard.php');
