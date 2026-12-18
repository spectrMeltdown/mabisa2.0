<?php

declare(strict_types=1);
require_once 'logging.php';
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once __DIR__ . '/../../core/common/api.php';

try {
  writeLog('IN GET ALL NOTIF');

  if ($_SERVER['REQUEST_METHOD'] !== 'GET') throw new BadRequestException('Invalid request.');
  $userId = currentUserIdOrFail($pdo);
  if (!isset($_GET['page']) || !ctype_digit($_GET['page'])) throw new BadRequestException('Invalid page count.');

  $limit = 10;
  $page = (int)$_GET['page'];
  $offset = $page * $limit;


  $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = :id ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
  $stmt->bindParam(":id", $userId, PDO::PARAM_INT);
  $stmt->execute();

  $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode($notifications);
} catch (\Throwable $th) {
  writeLog($th);
  apiErrorResponse($th);
}
