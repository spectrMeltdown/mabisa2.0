<?php
require_once __DIR__ . '/../../../core/db/db.php';
require_once __DIR__ . '/../../../core/common/session.php';
require_once __DIR__ . '/../../../core/common/paths.php';
require_once __DIR__ . '/../../../core/common/permissions.php';

// redirect if logged out, except on login page
$currentUserId = currentUserId($pdo);
if ($currentUserId === null && !isset($isLoginPage)) {
  redirectTo('/app/Admin/logged_out.php');
  exit;
}

$pathPrepend = isset($isInFolder) ? '../../../' : '../../';

// get user data
$customUserID = 'self';
$userData;
require_once __DIR__ . '/../../api/get_user.php'; // this will provide userData array
// unset after using
unset($customUserID);
global $userData;
if (isset($userData['error'])) {
  destroyCurrentSession($pdo);
  redirectTo('/app/Admin/account_error.php');
  exit;
}

// the global or general scope permissions
$userGenPerms = getPermissionsForUser($pdo, $currentUserId, false);
// the barangay scope permissions
$userBarPerms = getPermissionsForUser($pdo, $currentUserId, true);

// a function to check user perms. Used on almost all pages that import this file.
/** @param perms can be a single perm or a array of perms. If array is used, the user must contain all those permissions to be true.
 *  @param permType must be 'gen' for global/general permissions,'bar' for barangay permissions 'any' for either of them.
 *  @return bool return true if has all perms specified. False if otherwise.
 */
function userHasPerms(string $perms, string $permType, string|null $barID = null, string|null $indicatorID = null): bool
{
  // some parameter checks
  if (!empty($indicatorID) && empty($barID)) throw new Exception('indicatorID provided, but no barID!!');
  if ($permType == 'gen' && (!empty($indicatorID) || !empty($barID))) throw new Exception('barID & indicatorID are for "bar" perms or "any" perms only!');

  /** @var array|string */
  global $userGenPerms;
  /** @var array|string */
  global $userBarPerms;

  // check if super admin 
  if ($userGenPerms == 'all' && ($permType == 'gen' || $permType == 'any')) return true;
  if ($userBarPerms == 'all' && ($permType == 'bar' || $permType == 'any')) return true;

  // check if global/general perms
  if ($permType == 'gen') return checkPerms($userGenPerms, $perms);

  // check if barangay perms
  else if ($permType == 'bar') return checkPerms($userBarPerms, $perms, $barID, (string)$indicatorID);
  else if ($permType == 'any') return checkPerms(array_merge($userGenPerms, $userBarPerms), $perms, $barID, (string)$indicatorID);

  // throw if none of the above
  else throw new Exception('Invalid perm passed.');
}
