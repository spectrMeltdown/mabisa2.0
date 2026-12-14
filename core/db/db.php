<?php

declare(strict_types=1);

require_once __DIR__ . '/../common/app.php';

function loadEnvFile(string $path): void
{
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
    putenv($key . '=' . $value);
    $_ENV[$key] = $value;
  }
}

loadEnvFile(__DIR__ . '/../../.env');

// Now that the environment is loaded, the error handling can be configured.
configureErrorHandling();

/**
 * Reads a required environment variable.
 *
 * A missing value is a configuration error, never a reason to fall back to a
 * default: a silent fallback would either connect with the wrong database or
 * authenticate with a hardcoded credential.
 */
function requireEnv(string $key): string
{
  $value = getenv($key);
  if ($value === false) {
    throw new RuntimeException(sprintf(
      'Missing required environment variable "%s". Copy .env.example to .env and fill it in.',
      $key
    ));
  }
  return $value;
}

try {
  $dbHost = requireEnv('DB_HOST');
  // Only the port has a safe default; it carries no credential material.
  $dbPort = getenv('DB_PORT') !== false ? (string)getenv('DB_PORT') : '3306';
  $db = requireEnv('DB_NAME');
  $dbUser = requireEnv('DB_USER');
  $dbPass = requireEnv('DB_PASS');

  $pdo = new PDO("mysql:host=$dbHost;port=$dbPort;dbname=$db;charset=utf8mb4", $dbUser, $dbPass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
  if (PHP_SAPI !== 'cli') {
    http_response_code(500);
  }
  echo 'Database unavailable: ' . $e->getMessage() . PHP_EOL;
  exit(1);
}
