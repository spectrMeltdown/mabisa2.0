<?php

declare(strict_types=1);

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/api.php';

/**
 * Server side sessions.
 *
 * The browser only ever holds a random token. The database stores its SHA-256
 * hash, so a leaked database does not hand out working sessions, and a
 * guessed or forged cookie cannot impersonate a user the way the old "id"
 * cookie (which carried the raw user id) allowed.
 */

const SESSION_COOKIE_NAME = 'mabisa_session';
/** 12 hours - the default lifetime of a session that is not remembered. */
const SESSION_TTL = 43200;
/** 14 days - the lifetime of a session created with "remember me". */
const SESSION_TTL_REMEMBER = 1209600;

/** Hashes a session token the same way the stored sessions are hashed. */
function hashSessionToken(string $token): string
{
  return hash('sha256', $token);
}

/** Removes sessions that are past their expiry date. */
function purgeExpiredSessions(PDO $pdo): void
{
  try {
    $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE expires_at < NOW()');
    $stmt->execute();
  } catch (PDOException $e) {
    // Housekeeping only - never let it break a request.
    if (function_exists('writeLog')) {
      writeLog('Failed to purge expired sessions: ' . $e->getMessage());
    }
  }
}

/**
 * Creates a session for a user and sends the session cookie.
 *
 * @return string the raw session token (only the hash is stored)
 */
function issueSession(PDO $pdo, int $userId, bool $rememberMe = false): string
{
  $token = bin2hex(random_bytes(32));
  $ttl = $rememberMe ? SESSION_TTL_REMEMBER : SESSION_TTL;

  $stmt = $pdo->prepare(
    'INSERT INTO user_sessions (user_id, token_hash, expires_at, user_agent)
     VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL :ttl SECOND), :user_agent)'
  );
  $stmt->execute([
    ':user_id' => $userId,
    ':token_hash' => hashSessionToken($token),
    ':ttl' => $ttl,
    ':user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
  ]);

  setcookie(SESSION_COOKIE_NAME, $token, [
    // A remembered session survives the browser restart, a normal one does not.
    'expires' => $rememberMe ? time() + $ttl : 0,
    'path' => '/',
    'secure' => isHttpsRequest(),
    'httponly' => true,
    'samesite' => 'Strict',
  ]);

  return $token;
}

/**
 * The id of the user the current request is authenticated as.
 *
 * Returns null when there is no valid session. Sessions of disabled accounts
 * are rejected, and expired sessions are removed on the way.
 */
function currentUserId(PDO $pdo): ?int
{
  $token = (string)($_COOKIE[SESSION_COOKIE_NAME] ?? '');
  if ($token === '') {
    return null;
  }

  $stmt = $pdo->prepare(
    'SELECT s.user_id, s.expires_at, u.is_disabled
     FROM user_sessions s
     INNER JOIN users u ON u.id = s.user_id
     WHERE s.token_hash = :token
     LIMIT 1'
  );
  $stmt->execute([':token' => hashSessionToken($token)]);
  $session = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$session) {
    return null;
  }
  if (strtotime((string)$session['expires_at']) <= time()) {
    $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE token_hash = :token');
    $stmt->execute([':token' => hashSessionToken($token)]);
    return null;
  }
  if ((int)$session['is_disabled'] === 1) {
    return null;
  }

  $stmt = $pdo->prepare('UPDATE user_sessions SET last_used_at = NOW() WHERE token_hash = :token');
  $stmt->execute([':token' => hashSessionToken($token)]);

  return (int)$session['user_id'];
}

/**
 * The authenticated user id, or a thrown exception when the request is not
 * authenticated. Use this in every endpoint that acts on behalf of a user.
 */
function currentUserIdOrFail(PDO $pdo): int
{
  $userId = currentUserId($pdo);
  if ($userId === null) {
    throw new NotLoggedInException();
  }
  return $userId;
}

/** Ends the current session (server side and in the browser). */
function destroyCurrentSession(PDO $pdo): void
{
  $token = (string)($_COOKIE[SESSION_COOKIE_NAME] ?? '');
  if ($token !== '') {
    $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE token_hash = :token');
    $stmt->execute([':token' => hashSessionToken($token)]);
  }
  setcookie(SESSION_COOKIE_NAME, '', [
    'expires' => time() - 3600,
    'path' => '/',
    'secure' => isHttpsRequest(),
    'httponly' => true,
    'samesite' => 'Strict',
  ]);
}
