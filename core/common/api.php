<?php

declare(strict_types=1);

require_once __DIR__ . '/logger.php';

/**
 * Shared error handling for the JSON endpoints.
 *
 * The endpoints throw the exceptions below and the catch block hands them to
 * `apiErrorResponse()`, so the status code always matches the reason:
 * 401 when there is no session, 403 when the permission is missing.
 */

/** An error with an HTTP status code. */
class ApiException extends RuntimeException
{
  public function __construct(string $message, private int $status = 400)
  {
    parent::__construct($message);
  }

  public function getStatus(): int
  {
    return $this->status;
  }
}

/** The request has no session (HTTP 401). */
class NotLoggedInException extends ApiException
{
  public function __construct(string $message = 'Not logged in.')
  {
    parent::__construct($message, 401);
  }
}

/** The session is valid but lacks the permission (HTTP 403). */
class NotAuthorizedException extends ApiException
{
  public function __construct(string $message = 'Not authorized.')
  {
    parent::__construct($message, 403);
  }
}

/** The request itself is wrong (HTTP 400). */
class BadRequestException extends ApiException
{
  public function __construct(string $message = 'Invalid request.')
  {
    parent::__construct($message, 400);
  }
}

/**
 * Answers a failed request with the matching status code and a JSON body.
 *
 * The messages of our own exceptions are meant for the user. The message of
 * any other exception can hold details of the database or the file system,
 * so the user gets a generic one and the details go to the log.
 */
function apiErrorResponse(Throwable $e): void
{
  if ($e instanceof ApiException) {
    // The level says how unusual the request was.
    if ($e instanceof NotAuthorizedException) {
      logWarning('A request was refused', [
        'reason' => $e->getMessage(),
        'script' => basename($_SERVER['SCRIPT_NAME'] ?? ''),
      ]);
    } elseif ($e instanceof NotLoggedInException) {
      logInfo('A request came without a session', [
        'script' => basename($_SERVER['SCRIPT_NAME'] ?? ''),
      ]);
    }
    // A wrong request from the client is not worth a log entry.
    http_response_code($e->getStatus());
    echo json_encode(['error' => $e->getMessage()]);
    return;
  }

  logError($e);
  http_response_code(500);
  echo json_encode(['error' => 'Something went wrong. Please try again.']);
}
