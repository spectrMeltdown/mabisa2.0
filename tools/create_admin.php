#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Creates (or resets) a super admin account.
 *
 * The password is generated locally and printed once - it is never stored in
 * plaintext and never committed to the repository.
 *
 * Usage:
 *   php tools/create_admin.php [--username=admin] [--email=admin@example.com]
 *                              [--name="Full Name"] [--reset] [--force]
 *
 * Options:
 *   --username=NAME  Account to create (default: admin)
 *   --email=EMAIL    Email address (default: generated <username>@mabisa.local)
 *   --name=NAME      Display name (default: "Super Admin")
 *   --reset          Reset the password of an existing account
 *   --force          Allow running while APP_ENV=production
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("This script may only be run from the command line.\n");
}

$repoRoot = dirname(__DIR__);
require_once $repoRoot . '/core/db/db.php';

$options = getopt('', ['username::', 'email::', 'name::', 'reset', 'force']);

$username = trim((string)($options['username'] ?? 'admin'));
$email = trim((string)($options['email'] ?? ''));
$fullName = trim((string)($options['name'] ?? 'Super Admin'));
$isReset = array_key_exists('reset', $options);
$isForced = array_key_exists('force', $options);

if ($username === '') {
  exit("ERROR: --username may not be empty.\n");
}

if (getenv('APP_ENV') === 'production' && !$isForced) {
  exit("ERROR: refusing to create an admin account while APP_ENV=production. Pass --force if that is intended.\n");
}

/** Generates a readable random password. */
function generatePassword(int $length = 16): string
{
  $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
  $max = strlen($alphabet) - 1;
  $password = '';
  for ($i = 0; $i < $length; $i++) {
    $password .= $alphabet[random_int(0, $max)];
  }
  return $password;
}

/** Generates a unique placeholder mobile number (the column is NOT NULL + UNIQUE). */
function generateMobileNumber(PDO $pdo): string
{
  do {
    $mobile = '09' . (string)random_int(0, 99999999);
  } while (mobileExists($pdo, $mobile));
  return $mobile;
}

function mobileExists(PDO $pdo, string $mobile): bool
{
  $stmt = $pdo->prepare('SELECT id FROM users WHERE mobile_num = :mobile LIMIT 1');
  $stmt->execute([':mobile' => $mobile]);
  return $stmt->fetch() !== false;
}

try {
  // The super admin role carries the "all permissions" row.
  $stmt = $pdo->prepare('SELECT id, gen_perms FROM roles WHERE LOWER(name) = :name LIMIT 1');
  $stmt->execute([':name' => 'super admin']);
  $role = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$role) {
    exit("ERROR: no 'super admin' role found. Load database/seed.sql first.\n");
  }

  $password = generatePassword();
  $passwordHash = password_hash($password, PASSWORD_BCRYPT);

  $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
  $stmt->execute([':username' => $username]);
  $existing = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($existing && !$isReset) {
    exit(sprintf(
      "ERROR: user '%s' already exists (id %s). Re-run with --reset to set a new password.\n",
      $username,
      $existing['id']
    ));
  }

  $pdo->beginTransaction();

  if ($existing) {
    $userId = (int)$existing['id'];
    $stmt = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
    $stmt->execute([':password' => $passwordHash, ':id' => $userId]);
    $action = 'Password reset';
  } else {
    if ($email === '') {
      $email = $username . '@mabisa.local';
    }
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
      throw new RuntimeException(sprintf('ERROR: email "%s" is already in use.', $email));
    }

    $mobile = generateMobileNumber($pdo);
    $stmt = $pdo->prepare(
      'INSERT INTO users (full_name, username, password, email, mobile_num, role_id, is_disabled)
       VALUES (:full_name, :username, :password, :email, :mobile_num, :role_id, 0)'
    );
    $stmt->execute([
      ':full_name' => $fullName,
      ':username' => $username,
      ':password' => $passwordHash,
      ':email' => $email,
      ':mobile_num' => $mobile,
      ':role_id' => $role['id'],
    ]);
    $userId = (int)$pdo->lastInsertId();
    $action = 'Account created';
  }

  // Link the account to the role's general (global) permissions row.
  if ($role['gen_perms'] !== null) {
    $stmt = $pdo->prepare(
      'INSERT INTO user_roles (user_id, permissions_id, user_roles_barangay_id)
       VALUES (:user_id, :permissions_id, NULL)
       ON DUPLICATE KEY UPDATE permissions_id = VALUES(permissions_id)'
    );
    $stmt->execute([
      ':user_id' => $userId,
      ':permissions_id' => $role['gen_perms'],
    ]);
  }

  $pdo->commit();

  echo "--------------------------------------------------\n";
  echo " $action\n";
  echo "--------------------------------------------------\n";
  echo " Username : $username\n";
  echo " Password : $password\n";
  echo " User ID  : $userId\n";
  echo "--------------------------------------------------\n";
  echo " This password is shown once. Store it in a password manager now.\n";
} catch (Throwable $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }
  exit('ERROR: ' . $e->getMessage() . "\n");
}
