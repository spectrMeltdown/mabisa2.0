<?php

declare(strict_types=1);

/**
 * Deletes an announcement.
 *
 * Only the super admin may manage announcements.
 */

require_once __DIR__ . '/../../core/db/db.php';
require_once __DIR__ . '/../../core/common/session.php';
require_once __DIR__ . '/../../core/common/permissions.php';

header('Content-Type: application/json; charset=utf-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method.');

  // the endpoint may only be used by a logged in user
  $currentUserId = currentUserIdOrFail($pdo);
  if (!isSuperAdmin($pdo, $currentUserId)) throw new Exception('Not authorized.');

  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) throw new Exception('No announcement given.');

  $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = :id');
  $stmt->execute([':id' => $id]);

  if ($stmt->rowCount() === 0) throw new Exception('That announcement does not exist.');

  echo json_encode(['message' => 'The announcement was deleted.'], JSON_PRETTY_PRINT);
} catch (Exception $e) {
  http_response_code(403);
  echo json_encode(['error' => $e->getMessage()], JSON_PRETTY_PRINT);
}
