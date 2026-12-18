<?php

declare(strict_types=1);
// ini_set('display_errors', 0); // Disable error display
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once '../../core/common/logger.php';
require_once '../../core/common/permissions.php';
require_once __DIR__ . '/../../core/common/api.php';

try {
  global $pdo;
  // the endpoint may only be used by a logged in user
  $currentUserId = currentUserIdOrFail($pdo);
  if (!userHasPermsForUser($pdo, $currentUserId, 'roles_read', 'gen')) throw new NotAuthorizedException();
  $sql = "select name from roles";
  $query = $pdo->query($sql);
  $roleNames = $query->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode($roleNames, JSON_PRETTY_PRINT);
} catch (\Throwable $th) {
  logError($th);
  apiErrorResponse($th);
}
