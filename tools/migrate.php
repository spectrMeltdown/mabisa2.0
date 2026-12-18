#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Applies the migrations of database/migrations to the database.
 *
 * Every file is applied once; what ran is tracked in the table
 * `schema_migrations`.
 *
 * Usage:
 *   php tools/migrate.php            apply the migrations that are missing
 *   php tools/migrate.php --status   show what ran and what is missing
 *   php tools/migrate.php --baseline record the existing migrations as applied
 *                                    without running them
 *
 * The baseline is what a fresh database needs: database/schema.sql already
 * contains the result of every migration, so the files must not run again.
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("This script may only be run from the command line.\n");
}

$repoRoot = dirname(__DIR__);
require_once $repoRoot . '/core/db/db.php';

$options = array_slice($argv, 1);
$statusOnly = in_array('--status', $options, true);
$baseline = in_array('--baseline', $options, true);

$migrationsDir = $repoRoot . '/database/migrations';

if (!is_dir($migrationsDir)) {
  exit("ERROR: the directory " . $migrationsDir . " does not exist.\n");
}

$files = glob($migrationsDir . '/*.sql') ?: [];
sort($files);

/**
 * The table that tracks the migrations.
 */
$pdo->exec(
  'CREATE TABLE IF NOT EXISTS `schema_migrations` (
     `id` int(11) NOT NULL AUTO_INCREMENT,
     `filename` varchar(255) NOT NULL,
     `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
     PRIMARY KEY (`id`),
     UNIQUE KEY `filename` (`filename`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
);

$stmt = $pdo->query('SELECT filename FROM schema_migrations');
$applied = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'filename');

/**
 * Records a migration as applied.
 */
function recordMigration(PDO $pdo, string $filename): void
{
  $stmt = $pdo->prepare(
    'INSERT INTO schema_migrations (filename) VALUES (:filename)
     ON DUPLICATE KEY UPDATE applied_at = current_timestamp()'
  );
  $stmt->execute([':filename' => $filename]);
}

if ($statusOnly) {
  echo "applied:\n";
  foreach ($applied as $filename) {
    echo "  $filename\n";
  }
  echo "pending:\n";
  $pending = 0;
  foreach ($files as $file) {
    $name = basename($file);
    if (!in_array($name, $applied, true)) {
      echo "  $name\n";
      $pending++;
    }
  }
  echo $pending === 0 ? "nothing to do\n" : "$pending to apply\n";
  exit($pending === 0 ? 0 : 1);
}

if ($baseline) {
  foreach ($files as $file) {
    $name = basename($file);
    if (!in_array($name, $applied, true)) {
      recordMigration($pdo, $name);
      echo "recorded $name\n";
    }
  }
  echo "the migrations are recorded as applied\n";
  exit(0);
}

$count = 0;
foreach ($files as $file) {
  $name = basename($file);
  if (in_array($name, $applied, true)) {
    continue;
  }

  $sql = (string)file_get_contents($file);
  if (trim($sql) === '') {
    recordMigration($pdo, $name);
    echo "skipped $name (empty)\n";
    continue;
  }

  echo "applying $name\n";

  // A migration is a script with more than one statement, so it is run
  // statement by statement.
  $statements = splitSql($sql);
  foreach ($statements as $statement) {
    try {
      $pdo->exec($statement);
    } catch (PDOException $e) {
      exit("ERROR: $name failed: " . $e->getMessage() . "\n");
    }
  }

  recordMigration($pdo, $name);
  $count++;
  echo "  done\n";
}

echo $count === 0 ? "the database is up to date\n" : "$count migrations applied\n";

/**
 * Splits a script into its statements.
 *
 * The semicolons inside a string or a comment do not end a statement.
 */
function splitSql(string $sql): array
{
  $statements = [];
  $current = '';
  $length = strlen($sql);
  $inSingle = false;
  $inDouble = false;
  $inBacktick = false;
  $inLineComment = false;
  $inBlockComment = false;

  for ($i = 0; $i < $length; $i++) {
    $char = $sql[$i];
    $next = $i + 1 < $length ? $sql[$i + 1] : '';

    if ($inLineComment) {
      if ($char === "\n") {
        $inLineComment = false;
      }
      continue;
    }
    if ($inBlockComment) {
      if ($char === '*' && $next === '/') {
        $inBlockComment = false;
        $i++;
      }
      continue;
    }
    if (!$inSingle && !$inDouble && !$inBacktick) {
      if ($char === '-' && $next === '-') {
        $inLineComment = true;
        $i++;
        continue;
      }
      if ($char === '#') {
        $inLineComment = true;
        continue;
      }
      if ($char === '/' && $next === '*') {
        $inBlockComment = true;
        $i++;
        continue;
      }
    }

    if ($char === "'" && !$inDouble && !$inBacktick) {
      $inSingle = !$inSingle;
    } elseif ($char === '"' && !$inSingle && !$inBacktick) {
      $inDouble = !$inDouble;
    } elseif ($char === '`' && !$inSingle && !$inDouble) {
      $inBacktick = !$inBacktick;
    }

    if ($char === ';' && !$inSingle && !$inDouble && !$inBacktick) {
      $statement = trim($current);
      if ($statement !== '') {
        $statements[] = $statement;
      }
      $current = '';
      continue;
    }

    $current .= $char;
  }

  $statement = trim($current);
  if ($statement !== '') {
    $statements[] = $statement;
  }

  return $statements;
}
