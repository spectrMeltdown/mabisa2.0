<?php

declare(strict_types=1);
require_once 'logging.php';
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once '../../core/common/permissions.php';
require_once __DIR__ . '/../../core/common/api.php';
require_once '../api/audit_log.php';

$log = new Audit_log($pdo);

try {
  if ($_SERVER['REQUEST_METHOD'] != 'POST') throw new BadRequestException('Invalid request');

  // the endpoint may only be used by a logged in user
  $currentUserId = currentUserIdOrFail($pdo);
  if (!userHasPermsForUser($pdo, $currentUserId, 'users_delete', 'gen')) throw new NotAuthorizedException();

  if (empty($_POST['id'])) throw new BadRequestException('Missing user ID.');

  /** @var int */
  $userId = (int)trim($_POST['id']);

  global $pdo;

  // The user must exist.
  $stmt = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
  $stmt->execute([':id' => $userId]);
  if (!$stmt->fetch()) {
    http_response_code(404); // Not Found
    echo 'User not found or already deleted.';
    exit;
  }

  // Proceed only if there is more than one super admin available.
  $sql = "SELECT COUNT(*) FROM users u
          INNER JOIN roles r ON u.role_id = r.id
          WHERE LOWER(r.name) = 'super admin' AND u.id != :id";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':id' => $userId]);
  if ((int)$stmt->fetchColumn() === 0) {
    throw new BadRequestException('You are the last admin. Your account cannot be deleted.');
  }

  $pdo->beginTransaction();

  // Deleting the user removes their permission assignments as well
  // (ON DELETE CASCADE on user_global_permissions and user_barangay_permissions).
  $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
  $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
  $stmt->execute();

  if ($stmt->rowCount() === 0) {
    $pdo->rollBack();
    http_response_code(404); // Not Found
    echo 'User not found or already deleted.';
    exit;
  }

  // Clean up the permission rows that are not used by anybody anymore. The
  // rows that a role still points to are kept (the FK is ON DELETE SET NULL,
  // so they stay valid for the role).
  $sql = 'DELETE p FROM permissions p
          LEFT JOIN user_global_permissions ur ON ur.permissions_id = p.id
          LEFT JOIN user_barangay_permissions urb ON urb.permission_id = p.id
          LEFT JOIN roles r ON r.gen_perms = p.id OR r.bar_perms = p.id
          WHERE ur.user_id IS NULL
            AND urb.user_id IS NULL
            AND r.id IS NULL';
  $pdo->prepare($sql)->execute();

  $pdo->commit();

  //logging
  $log->userLog('Deleted a User with ID: ' . $userId);
} catch (\Throwable $th) {
  if (isset($pdo) && $pdo->inTransaction()) {
    $pdo->rollBack();
  }
  logError($th);
  apiErrorResponse($th);
}
