<?php

declare(strict_types=1);

/**
 * Account recovery.
 *
 * Two steps:
 *   action=request  the user enters their email address and gets a code
 *   action=reset    the user enters the code and a new password
 *
 * The responses never reveal whether an address is registered, and the code
 * is only stored as a hash.
 */

require_once __DIR__ . '/../../core/db/db.php';
require_once __DIR__ . '/../../core/common/session.php';
require_once __DIR__ . '/../../core/common/mailer.php';
require_once __DIR__ . '/../../core/common/paths.php';

header('Content-Type: application/json; charset=utf-8');

/** How long a recovery code is valid (15 minutes). */
const RESET_CODE_TTL = 900;
/** How often a code may be tried before it is invalidated. */
const RESET_CODE_MAX_ATTEMPTS = 5;

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new BadRequestException('Invalid request method.');

  $action = (string)($_POST['action'] ?? '');
  $email = trim((string)($_POST['email'] ?? ''));

  if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    throw new BadRequestException('Please enter a valid email address.');
  }

  // The user of the address, if there is one.
  $stmt = $pdo->prepare('SELECT id, username, full_name, email FROM users WHERE email = :email LIMIT 1');
  $stmt->execute([':email' => $email]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($action === 'request') {
    // The same answer is given for unknown addresses, so that the form cannot
    // be used to find out which addresses are registered.
    if ($user) {
      $code = (string)random_int(100000, 999999);

      // A new code replaces the old ones of that user.
      $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
      $stmt->execute([':user_id' => $user['id']]);

      $stmt = $pdo->prepare(
        'INSERT INTO password_resets (user_id, code_hash, expires_at)
         VALUES (:user_id, :code_hash, DATE_ADD(NOW(), INTERVAL :ttl SECOND))'
      );
      $stmt->execute([
        ':user_id' => $user['id'],
        ':code_hash' => hash('sha256', $code),
        ':ttl' => RESET_CODE_TTL,
      ]);

      $sent = sendMail(
        (string)$user['email'],
        'MABISA account recovery code',
        recoveryMailBody((string)$user['full_name'], $code)
      );

      if (!$sent) {
        // The mail could not be sent, so the code is useless - do not leave it
        // behind. The answer stays the same as for unknown addresses, so that
        // the form cannot be used to find out which addresses are registered.
        $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $user['id']]);
        if (function_exists('writeLog')) {
          writeLog('The recovery email could not be sent to ' . $user['email']);
        }
      }
    }

    echo json_encode([
      'message' => 'If that address belongs to an account, a recovery code is on its way.',
    ]);
    exit;
  }

  if ($action === 'verify') {
    $code = trim((string)($_POST['code'] ?? ''));

    $reset = null;
    if ($user) {
      $stmt = $pdo->prepare(
        'SELECT id, code_hash, expires_at, attempts FROM password_resets
         WHERE user_id = :user_id AND used_at IS NULL
         ORDER BY id DESC LIMIT 1'
      );
      $stmt->execute([':user_id' => $user['id']]);
      $reset = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$reset) throw new BadRequestException('That code is not valid.');
    if (strtotime((string)$reset['expires_at']) <= time()) {
      throw new BadRequestException('That code has expired. Please request a new one.');
    }
    if ((int)$reset['attempts'] >= RESET_CODE_MAX_ATTEMPTS) {
      throw new BadRequestException('Too many attempts. Please request a new code.');
    }
    if (!hash_equals((string)$reset['code_hash'], hash('sha256', $code))) {
      $stmt = $pdo->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = :id');
      $stmt->execute([':id' => $reset['id']]);
      throw new BadRequestException('That code is not valid.');
    }

    echo json_encode(['message' => 'Code accepted.']);
    exit;
  }

  if ($action === 'reset') {
    $code = trim((string)($_POST['code'] ?? ''));
    $newPass = (string)($_POST['newPass'] ?? '');

    if ($code === '' || !ctype_digit($code)) throw new BadRequestException('Please enter the code from the email.');
    if (strlen($newPass) < 8) throw new BadRequestException('The new password must be at least 8 characters long.');

    $reset = null;
    if ($user) {
      $stmt = $pdo->prepare(
        'SELECT id, user_id, code_hash, expires_at, attempts FROM password_resets
         WHERE user_id = :user_id AND used_at IS NULL
         ORDER BY id DESC LIMIT 1'
      );
      $stmt->execute([':user_id' => $user['id']]);
      $reset = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$reset) throw new BadRequestException('That code is not valid.');

    if (strtotime((string)$reset['expires_at']) <= time()) {
      throw new BadRequestException('That code has expired. Please request a new one.');
    }

    if ((int)$reset['attempts'] >= RESET_CODE_MAX_ATTEMPTS) {
      throw new BadRequestException('Too many attempts. Please request a new code.');
    }

    if (!hash_equals((string)$reset['code_hash'], hash('sha256', $code))) {
      $stmt = $pdo->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = :id');
      $stmt->execute([':id' => $reset['id']]);
      throw new BadRequestException('That code is not valid.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
    $stmt->execute([
      ':password' => password_hash($newPass, PASSWORD_BCRYPT),
      ':id' => $user['id'],
    ]);

    $stmt = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id');
    $stmt->execute([':id' => $reset['id']]);

    // A password change ends every session of that account.
    $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $user['id']]);

    $pdo->commit();

    echo json_encode(['message' => 'Your password has been changed. You can sign in now.']);
    exit;
  }

  throw new BadRequestException('Unknown action.');
} catch (Exception $e) {
  http_response_code(400);
  echo json_encode(['error' => $e->getMessage()], JSON_PRETTY_PRINT);
}

/** The mail body of the recovery email. */
function recoveryMailBody(string $fullName, string $code): string
{
  $appUrl = absoluteUrl('/app/Admin/forgot_password.php');
  $safeName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
  $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
  $safeUrl = htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8');

  return <<<HTML
    <p>Hello {$safeName},</p>
    <p>Use the following code to recover your MABISA account:</p>
    <p style="font-size: 24px; font-weight: bold; letter-spacing: 4px;">{$safeCode}</p>
    <p>The code is valid for 15 minutes. If you did not request it, you can ignore this email.</p>
    <p><a href="{$safeUrl}">Open the account recovery page</a></p>
  HTML;
}
