<?php

declare(strict_types=1);
// ini_set('display_errors', 0); // Disable error display
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once '../../core/common/permissions.php';
require_once 'get_role_name.php';

function getAllUsers(): array
{
  global $pdo;

  $sql = "select * from users";
  $stmt = $pdo->query($sql);
  $users = [];
  while ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $roleName = empty($user['role_id']) ? '--' : getRoleName($pdo, $user['role_id']);
    $user['role'] = $roleName;
    unset($user['role_id']);
    // The password hash never leaves the server.
    unset($user['password']);
    $users[] = $user;
  }
  return $users;
}

try {
  // the endpoint may only be used by a logged in user
  $currentUserId = currentUserIdOrFail($pdo);
  if (!userHasPermsForUser($pdo, $currentUserId, 'users_read', 'gen')) throw new Exception('Not authorized.');

  echo json_encode(getAllUsers(), JSON_PRETTY_PRINT);
} catch (\Throwable $th) {
  http_response_code(403); // Forbidden
  echo json_encode(['error' => $th->getMessage()], JSON_PRETTY_PRINT);
}
