<?php

declare(strict_types=1);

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
 */
function apiErrorResponse(Throwable $e): void
{
  $status = $e instanceof ApiException ? $e->getStatus() : 500;
  http_response_code($status);
  echo json_encode(['error' => $e->getMessage()], JSON_PRETTY_PRINT);
}
