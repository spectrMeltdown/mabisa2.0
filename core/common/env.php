<?php

declare(strict_types=1);

/**
 * Environment file handling.
 *
 * The .env file holds the configuration of an installation. It is read once
 * per request; the values end up in the environment, so getenv() works
 * everywhere.
 */

$GLOBALS['mabisaEnvLoaded'] = false;

/** The .env file of the installation. */
function envFilePath(): string
{
  return dirname(__DIR__, 2) . '/.env';
}

/**
 * Reads a .env file into the environment.
 *
 * Reading it twice is harmless, but it only happens once: the values of the
 * file win over the environment they are read into, so a second pass could
 * overwrite a value that was set in the meantime.
 *
 * A variable that is already in the environment keeps its value: that is how
 * the container (docker compose) and the shell win over the file.
 */
function loadEnvFile(?string $path = null): void
{
  if (!empty($GLOBALS['mabisaEnvLoaded'])) {
    return;
  }
  $GLOBALS['mabisaEnvLoaded'] = true;

  $path = $path ?? envFilePath();

  if (!is_file($path)) {
    return;
  }
  $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if ($lines === false) {
    return;
  }
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
      continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $key = trim($key);
    $value = trim($value);
    if (strlen($value) >= 2 && (($value[0] === '"' && $value[-1] === '"') || ($value[0] === "'" && $value[-1] === "'"))) {
      $value = substr($value, 1, -1);
    }
    if (getenv($key) !== false) {
      // the environment already knows better
      continue;
    }
    putenv($key . '=' . $value);
    $_ENV[$key] = $value;
  }
}

/**
 * The value of an environment variable, or null when it is not set.
 *
 * An empty value counts as "not set", so that a blank line in the .env file
 * falls back to the default instead of to an empty string.
 */
function envValue(string $key): ?string
{
  loadEnvFile();
  $value = getenv($key);
  if ($value === false || trim($value) === '') {
    return null;
  }
  return trim($value);
}
