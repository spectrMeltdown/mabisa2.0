<?php

declare(strict_types=1);

/**
 * Creates or updates an announcement.
 *
 * Only the super admin may manage announcements.
 */

require_once __DIR__ . '/../../core/db/db.php';
require_once __DIR__ . '/../../core/common/session.php';
require_once __DIR__ . '/../../core/common/permissions.php';
require_once __DIR__ . '/../../core/common/paths.php';

header('Content-Type: application/json; charset=utf-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method.');

  // the endpoint may only be used by a logged in user
  $currentUserId = currentUserIdOrFail($pdo);
  if (!isSuperAdmin($pdo, $currentUserId)) throw new Exception('Not authorized.');

  $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
  $title = trim((string)($_POST['title'] ?? ''));
  $body = trim((string)($_POST['body'] ?? ''));
  $type = (string)($_POST['type'] ?? 'general');
  $isActive = isset($_POST['is_active']) ? (int)(bool)$_POST['is_active'] : 1;
  $startsAt = trim((string)($_POST['starts_at'] ?? ''));
  $endsAt = trim((string)($_POST['ends_at'] ?? ''));

  if ($title === '') throw new Exception('The title is required.');
  if ($body === '') throw new Exception('The body is required.');
  if ($type !== 'general' && $type !== 'critical') throw new Exception('Invalid announcement type.');

  $startsAtValue = $startsAt === '' ? null : date('Y-m-d H:i:s', strtotime($startsAt));
  $endsAtValue = $endsAt === '' ? null : date('Y-m-d H:i:s', strtotime($endsAt));

  if ($id === null) {
    $stmt = $pdo->prepare(
      'INSERT INTO announcements (title, body, type, is_active, starts_at, ends_at, created_by)
       VALUES (:title, :body, :type, :is_active, :starts_at, :ends_at, :created_by)'
    );
    $stmt->execute([
      ':title' => $title,
      ':body' => $body,
      ':type' => $type,
      ':is_active' => $isActive,
      ':starts_at' => $startsAtValue,
      ':ends_at' => $endsAtValue,
      ':created_by' => $currentUserId,
    ]);
    $id = (int)$pdo->lastInsertId();
    $action = 'Created an announcement';
  } else {
    $stmt = $pdo->prepare(
      'UPDATE announcements
       SET title = :title, body = :body, type = :type, is_active = :is_active,
           starts_at = :starts_at, ends_at = :ends_at
       WHERE id = :id'
    );
    $stmt->execute([
      ':title' => $title,
      ':body' => $body,
      ':type' => $type,
      ':is_active' => $isActive,
      ':starts_at' => $startsAtValue,
      ':ends_at' => $endsAtValue,
      ':id' => $id,
    ]);
    $action = 'Updated an announcement';
  }

  echo json_encode(['id' => $id, 'message' => $action . '.'], JSON_PRETTY_PRINT);
} catch (Exception $e) {
  http_response_code(403);
  echo json_encode(['error' => $e->getMessage()], JSON_PRETTY_PRINT);
}
