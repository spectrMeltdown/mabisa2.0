<?php

declare(strict_types=1);

/**
 * Lists the announcements that are currently shown.
 *
 * "general" announcements belong on the dashboard, "critical" ones in the
 * banner at the top of every page.
 */

require_once __DIR__ . '/../../core/db/db.php';
require_once __DIR__ . '/../../core/common/session.php';
require_once __DIR__ . '/../../core/common/api.php';

header('Content-Type: application/json; charset=utf-8');

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'GET') throw new BadRequestException('Invalid request method.');

  // the endpoint may only be used by a logged in user
  currentUserIdOrFail($pdo);

  $type = (string)($_GET['type'] ?? '');
  if ($type !== '' && $type !== 'general' && $type !== 'critical') {
    throw new BadRequestException('Invalid announcement type.');
  }

  $sql = 'SELECT id, title, body, type, is_active, starts_at, ends_at, created_at, updated_at
          FROM announcements
          WHERE is_active = 1
            AND (starts_at IS NULL OR starts_at <= NOW())
            AND (ends_at IS NULL OR ends_at >= NOW())';
  $params = [];

  if ($type !== '') {
    $sql .= ' AND type = :type';
    $params[':type'] = $type;
  }

  $sql .= ' ORDER BY created_at DESC';

  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);

  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
} catch (Exception $e) {
  apiErrorResponse($e);
}
