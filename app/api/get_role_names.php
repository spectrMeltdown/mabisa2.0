<?php

declare(strict_types=1);
// ini_set('display_errors', 0); // Disable error display
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once '../../core/common/permissions.php';

try {
  global $pdo;
  // the endpoint may only be used by a logged in user
  $currentUserId = currentUserIdOrFail($pdo);
  if (!userHasPermsForUser($pdo, $currentUserId, 'roles_read', 'gen')) throw new Exception('Not authorized.');
  $sql = "select name from roles";
  $query = $pdo->query($sql);
  $roleNames = $query->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode($roleNames, JSON_PRETTY_PRINT);
} catch (\Throwable $th) {
  http_response_code(500);
  $message = $th->getMessage();
  writeLog($message);
  echo json_encode($message, JSON_PRETTY_PRINT);
}
