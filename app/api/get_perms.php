<?php

declare(strict_types=1);
// ini_set('display_errors', 0); // Disable error display
require_once 'logging.php';
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once '../../core/common/permissions.php';
require_once __DIR__ . '/../../core/common/api.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'GET') throw new BadRequestException('Invalid request.');
  if (empty($_GET['type'])) throw new BadRequestException('No selection.');
  // the endpoint may only be used by a logged in user
  $currentUserId = currentUserIdOrFail($pdo);
  if (!userHasPermsForUser($pdo, $currentUserId, 'roles_read', 'gen')) throw new NotAuthorizedException();
  global $pdo;

  /** @var string */
  $type = $_GET['type'];

  if ($type !== 'gen' && $type !== 'bar') {
    throw new BadRequestException('Invalid selection');
  }

  // get perms
  $sql = "describe permissions;";
  $query = $pdo->query($sql);
  if ($query->rowCount() <= 0) throw new RuntimeException('describe permissions did not return anything');
  $perms = $query->fetchAll();

  $allPermissions = [];
  foreach ($perms as $col) {
    if (str_contains($col['Field'], 'assessment')) {
      $allPermissions[] = $col['Field'];
    }
  }

  echo json_encode($allPermissions, JSON_PRETTY_PRINT);
} catch (\Throwable $th) {
  logError($th);
  apiErrorResponse($th);
}
