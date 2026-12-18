<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../core/db/db.php';
require_once __DIR__ . '/../../../core/common/session.php';
require_once __DIR__ . '/../../../core/common/permissions.php';

/**
 * Guard for the Admin endpoints.
 *
 * The pages themselves are already behind `common/auth.php`, but most of the
 * endpoints that write to the database can also be called directly. Without
 * this guard every one of them was open to anybody who knew the URL.
 */

/**
 * The id of the authenticated user.
 *
 * @throws RuntimeException via a 401 response when there is no session
 */
function endpointUserId(\PDO $pdo): int
{
  $userId = currentUserId($pdo);
  if ($userId === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in.']);
    exit;
  }
  return $userId;
}

/**
 * Requires a session and the given permission.
 *
 * @param perm     the permission that is needed
 * @param permType 'gen' for global permissions, 'bar' for barangay scoped
 *                 permissions, 'any' for either of them
 */
function endpointRequire(\PDO $pdo, string $perm, string $permType = 'gen'): int
{
  $userId = endpointUserId($pdo);
  if (!userHasPermsForUser($pdo, $userId, $perm, $permType)) {
    // a refused request is worth knowing about
    logWarning('A request was refused', [
      'user' => $userId,
      'permission' => $perm,
      'scope' => $permType,
      'script' => basename($_SERVER['SCRIPT_NAME'] ?? ''),
    ]);
    http_response_code(403);
    echo json_encode(['error' => 'Not authorized.']);
    exit;
  }
  return $userId;
}

/** Only POST requests are accepted. */
function endpointRequirePost(): void
{
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Invalid request method.']);
    exit;
  }
}
