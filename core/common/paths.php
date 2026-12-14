<?php

declare(strict_types=1);

/**
 * Base path helpers.
 *
 * The app may live in a sub directory (for example /mabisa2.0) or directly in
 * the document root, so every absolute URL is built from the detected base
 * path instead of being hardcoded.
 */

/**
 * The path the app is served under, e.g. "/mabisa2.0" or "" when it is in
 * the document root.
 */
function basePath(): string{
  static $basePath = null;
  if ($basePath !== null) {
    return $basePath;
  }

  // An explicit setting always wins (useful behind a reverse proxy).
  $configured = getenv('APP_BASE_PATH');
  if ($configured !== false && trim($configured) !== '') {
    $basePath = '/' . trim($configured, '/');
    return $basePath;
  }

  // Otherwise derive it from the request: everything in front of "/app/" is
  // the base path.
  $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
  $position = strpos($scriptName, '/app/');
  $basePath = $position === false ? '' : rtrim(substr($scriptName, 0, $position), '/');
  return $basePath;
}

/** Builds an absolute path (starting with a slash) for an app relative path. */
function baseUrl(string $path = ''): string
{
  return basePath() . '/' . ltrim($path, '/');
}

/** The directory the application is installed in. */
function repoRoot(): string
{
  return dirname(__DIR__, 2);
}

/**
 * Whether a file exists inside the repository.
 *
 * @param relativePath a path relative to the repository root, e.g.
 *                      "app/uploads/profile_1.png"
 */
function isRepoFile(string $relativePath): bool
{
  if ($relativePath === '') {
    return false;
  }
  $absolute = repoRoot() . '/' . ltrim($relativePath, '/');
  return is_file($absolute);
}

/** Builds an absolute URL for an app relative path. */
function absoluteUrl(string $path = ''): string
{
  $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
  $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
  return $scheme . '://' . $host . baseUrl($path);
}

/** Redirects to an app relative path and stops the request. */
function redirectTo(string $path): void
{
  header('location:' . baseUrl($path));
  exit;
}
