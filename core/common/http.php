<?php

declare(strict_types=1);

/**
 * Request helpers shared by the app and the API endpoints.
 */

/**
 * Whether the current request arrived over HTTPS.
 *
 * Used to decide whether cookies may carry the `secure` flag: local
 * development runs over plain HTTP, production does not. When the app sits
 * behind a reverse proxy, the forwarded protocol header is what carries the
 * original scheme.
 */
function isHttpsRequest(): bool
{
  $https = $_SERVER['HTTPS'] ?? '';
  if ($https !== '' && strtolower((string)$https) !== 'off') {
    return true;
  }
  $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
  if (strtolower((string)$forwardedProto) === 'https') {
    return true;
  }
  return (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
}
