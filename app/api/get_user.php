<?php

declare(strict_types=1);
// ini_set('display_errors', 0); // Disable error display
// ini_set('log_errors', 1);    // Enable error logging
require_once 'logging.php';
require_once 'get_role_name.php';
require_once __DIR__ . '/../../core/db/db.php';
require_once __DIR__ . '/../../core/common/session.php';
require_once __DIR__ . '/../../core/common/permissions.php';
require_once __DIR__ . '/../../core/common/paths.php';

$isGetMethod = $_SERVER['REQUEST_METHOD'] === 'GET';

function getUser(string $id)
{
  global $pdo;
  global $isGetMethod;
  global $customUserID;

  if (!isset($_GET['id']) && !$isGetMethod) {
    throw new Exception('No id provided!');
  }

  if ($id === 'self') {
    // "self" means the user of the current session.
    $currentUserId = currentUserId($pdo);
    if ($currentUserId === null) throw new Exception('Not logged in.');
    $id = (string)$currentUserId;
  }

  $sql = "SELECT * FROM users WHERE id=:id LIMIT 1";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':id' => $id]);

  $user = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$user) {
    writeLog('User not found');
    $user = [];
    $user['error'] = 'deleted';
    return (isset($customUserID) ? $user :  json_encode($user, JSON_PRETTY_PRINT));
    // throw new Exception('User not found');
  }

  $user['role'] = getRoleName($pdo, $user['role_id']);
  // The password hash never leaves the server.
  unset($user['password']);

  // A ready to use url for the profile picture (the stored path is relative
  // to the repository root, which no browser knows about).
  $user['profile_pic_url'] = !empty($user['profile_pic']) && isRepoFile((string)$user['profile_pic'])
    ? baseUrl((string)$user['profile_pic'])
    : baseUrl('assets/img/default_profile.svg');
  // temporarily commenting this out because i need it in user-update.php
  // unset($user['role_id']);
  return (isset($customUserID) ? $user :  json_encode($user, JSON_PRETTY_PRINT));
}

try {
  if (!$isGetMethod && !isset($customUserID)) {
    throw new Exception('Invalid request method');
  }
  if (isset($customUserID)) {
    global $userData;
    $userData = getUser($customUserID);
  } else {
    // Reading a user requires a session; reading somebody else's account
    // also requires the users_read permission.
    $currentUserId = currentUserIdOrFail($pdo);
    $requestedId = (int)($_GET['id'] ?? 0);
    if ($requestedId !== $currentUserId && !userHasPermsForUser($pdo, $currentUserId, 'users_read', 'gen')) {
      throw new Exception('Not authorized.');
    }
    echo getUser($_GET['id']);
  }
} catch (Exception $e) {
  writeLog($e);
  http_response_code(500); // Set HTTP 500 response code
  echo json_encode($e->getMessage(), JSON_PRETTY_PRINT);
}
