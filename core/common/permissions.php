<?php

declare(strict_types=1);

/**
 * Permission helpers.
 *
 * The logic lives here (and not in the page bootstrap) so that both the Admin
 * pages and the JSON endpoints enforce exactly the same rules.
 */

/**
 * The permissions granted to a user.
 *
 * @param isBarPerms false for the global/general permissions, true for the
 *                   barangay scoped ones
 * @return array|string the granted permission names, or 'all' for the super admin
 */
function getPermissionsForUser(\PDO $pdo, int $userId, bool $isBarPerms = false): array|string
{
  // The super admin role is allowed everything.
  $stmt = $pdo->prepare(
    'SELECT r.name FROM users u INNER JOIN roles r ON u.role_id = r.id WHERE u.id = :id LIMIT 1'
  );
  $stmt->execute([':id' => $userId]);
  $role = $stmt->fetch(PDO::FETCH_ASSOC);
  if ($role && strtolower((string)$role['name']) === 'super admin') {
    return 'all';
  }

  if ($isBarPerms) {
    // All barangays with indicators & permissions that match the user.
    $sql = 'SELECT urb.barangay_id, urb.indicator_id, p.* from permissions p
   INNER JOIN user_barangay_permissions urb on urb.permission_id = p.id
   WHERE urb.user_id = :id;
   ';
  } else {
    $sql = 'SELECT * from permissions p
   inner join user_global_permissions ur on ur.permissions_id = p.id
   WHERE ur.user_id = :id;
   ';
  }

  $query = $pdo->prepare($sql);
  $query->execute([':id' => $userId]);
  $permissions = $query->fetchAll(PDO::FETCH_ASSOC);

  if (!$permissions) {
    return [];
  }

  if ($isBarPerms) {
    // Note: this modifies the original permissions array.
    foreach ($permissions as &$entry) {
      // Backup ids
      $barID = $entry['barangay_id'] ?? '';
      $indID = $entry['indicator_id'] ?? '';

      // Get the permissions that have their value set to 1 (true)
      $entry = array_keys(array_filter($entry, function ($value) {
        return $value == 1;
      }));

      // Add back to array
      $entry['bid'] = $barID;
      $entry['iid'] = $indID;
    }
    return $permissions;
  }

  // Get the permissions that have their value set to 1 (true)
  return array_keys(array_filter($permissions[0], function ($value) {
    return $value == 1;
  }));
}

/**
 * Whether the user has the super admin role.
 */
function isSuperAdmin(\PDO $pdo, int $userId): bool
{
  $stmt = $pdo->prepare(
    'SELECT r.name FROM users u INNER JOIN roles r ON u.role_id = r.id WHERE u.id = :id LIMIT 1'
  );
  $stmt->execute([':id' => $userId]);
  $role = $stmt->fetch(PDO::FETCH_ASSOC);
  return (bool)$role && strtolower((string)$role['name']) === 'super admin';
}

/**
 * Checks whether a user has the given permission(s).
 *
 * @param perms    can be a single perm or an array of perms. If an array is
 *                 used, the user must have all of them.
 * @param permType 'gen' for global/general permissions, 'bar' for barangay
 *                 permissions, 'any' for either of them.
 */
function userHasPermsForUser(
  \PDO $pdo,
  int $userId,
  string $perms,
  string $permType,
  ?string $barID = null,
  ?string $indicatorID = null
): bool {
  // Some parameter checks
  if (!empty($indicatorID) && empty($barID)) throw new Exception('indicatorID provided, but no barID!!');
  if ($permType == 'gen' && (!empty($indicatorID) || !empty($barID))) throw new Exception('barID & indicatorID are for "bar" perms or "any" perms only!');

  $userGenPerms = getPermissionsForUser($pdo, $userId, false);
  $userBarPerms = getPermissionsForUser($pdo, $userId, true);

  // Check if super admin
  if ($userGenPerms == 'all' && ($permType == 'gen' || $permType == 'any')) return true;
  if ($userBarPerms == 'all' && ($permType == 'bar' || $permType == 'any')) return true;

  // Check if global/general perms
  if ($permType == 'gen') return checkPerms($userGenPerms, $perms);

  // Check if barangay perms
  if ($permType == 'bar') return checkPerms($userBarPerms, $perms, $barID, (string)$indicatorID);
  if ($permType == 'any') return checkPerms(array_merge($userGenPerms, $userBarPerms), $perms, $barID, (string)$indicatorID);

  throw new Exception('Invalid perm passed.');
}

function checkPerms(array $grantedPerms, string $permsQuery, ?string $barID = null, ?string $indicatorID = null): bool
{
  // If bar perms
  if (count(array_filter($grantedPerms, 'is_array')) > 0) {
    if (!empty($barID) && !empty($indicatorID)) {
      $result = array_filter($grantedPerms, function ($entry) use ($permsQuery, $barID, $indicatorID) {
        if (is_array($entry)) {
          $entryBarID = $entry['bid'];
          $entryIndID = $entry['iid'];
          return !empty(array_filter($entry, function ($item) use ($permsQuery, $barID, $indicatorID, $entryBarID, $entryIndID) {
            return str_contains((string)$item, $permsQuery) && $barID == $entryBarID && $indicatorID == $entryIndID;
          }));
        }
        return str_contains((string)$entry, $permsQuery);
      });
      return count($result) > 0;
    }
    if (!empty($barID)) {
      $result = array_filter($grantedPerms, function ($entry) use ($permsQuery, $barID) {
        if (is_array($entry)) {
          // filter the array in the array
          $entryBarID = $entry['bid'];
          return !empty(array_filter($entry, function ($item) use ($permsQuery, $barID, $entryBarID) {
            return str_contains((string)$item, $permsQuery) && $barID == $entryBarID;
          }));
        }
        return str_contains((string)$entry, $permsQuery);
      });
      return count($result) > 0;
    }
    $result = array_filter($grantedPerms, function ($entry) use ($permsQuery) {
      if (is_array($entry)) {
        return !empty(array_filter($entry, function ($item) use ($permsQuery) {
          return str_contains((string)$item, $permsQuery);
        }));
      }
      return str_contains((string)$entry, $permsQuery);
    });
    return !empty($result);
  }

  // If global/gen perms
  $result = array_filter($grantedPerms, function ($grantedP) use ($permsQuery) {
    return str_contains((string)$grantedP, $permsQuery);
  });
  return !empty($result);
}
