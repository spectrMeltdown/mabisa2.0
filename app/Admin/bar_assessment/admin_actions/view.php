<?php
require_once 'admin_actions.php';
require_once '../../../../core/db/db.php';
require_once __DIR__ . '/../../common/endpoint.php';

try {
    endpointRequire($pdo, 'assessment_submissions_read');
    $admin = new Admin_Actions($pdo);

    if (!isset($_GET['file_id'])) {
        die("Error: File ID not provided.");
    }

    $file_id = $_GET['file_id'];
    $file_path = $admin->viewFile($file_id);

    // Redirect to file location
    header("Location: " . $file_path);
    exit;
} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
