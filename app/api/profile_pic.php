<?php

declare(strict_types=1);
// header('Content-Type: application/json; charset=utf-8');
// ini_set('display_errors', 0); // Disable error display
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
// ini_set('log_errors', 1);    // Enable error logging
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once '../../core/common/paths.php';
require_once 'logging.php';
require_once '../api/audit_log.php';
$log = new Audit_log($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405); // Method Not Allowed
  echo 'Invalid request method.';
  exit;
}

try {
  $userId = currentUserIdOrFail($pdo);
} catch (\Throwable $th) {
  http_response_code(403); // Forbidden
  echo json_encode(['error' => $th->getMessage()], JSON_PRETTY_PRINT);
  exit;
}

if (!isset($_FILES['profileImage'])) {
  http_response_code(400);
  echo 'No file uploaded.';
  exit;
}

$file = $_FILES['profileImage'];

// Check for upload errors
if ($file['error'] !== UPLOAD_ERR_OK) {
  http_response_code(400);
  echo 'Error during file upload.';
  exit;
}

// Validate file size (<= 2MB)
if ($file['size'] > 2 * 1024 * 1024) {
  http_response_code(400);
  echo 'File size must not exceed 2MB.';
  exit;
}

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'];
if (!in_array($file['type'], $allowedTypes)) {
  http_response_code(400);
  echo 'Invalid file type.';
  exit;
}

// Process the file (e.g., move to a permanent location)
// The path is stored relative to the repository root, so that it stays valid
// no matter which page (or sub folder) renders it.
$uploadDir = repoRoot() . '/app/uploads';
if (!is_dir($uploadDir)) {
  mkdir($uploadDir, 0755, true);
}

$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$fileName = 'profile_' . $userId . '.' . $extension;
$filePath = $uploadDir . '/' . $fileName;
$storedPath = 'app/uploads/' . $fileName;

if (!move_uploaded_file($file['tmp_name'], $filePath)) {
  http_response_code(500);
  echo 'Failed to save the file.';
  exit;
}

// Update the database
try {
  global $pdo;
  $stmt = $pdo->prepare('UPDATE users SET profile_pic = :image WHERE id = :id');
  $stmt->execute([':image' => $storedPath, ':id' => $userId]);
} catch (Exception $e) {
  http_response_code(500);
  echo 'Database error: ' . $e->getMessage();
  exit;
}
$log->userLog('Updated their Profile Picture'); //logging
http_response_code(200); // Success
