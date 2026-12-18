#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Tests for the leveled logger.
 *
 * It checks the level resolution (LOG_LEVEL, APP_ENV, invalid values) and
 * that a message only reaches the log when its level is high enough.
 *
 * Usage:
 *   php tools/logging_test.php
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("This script may only be run from the command line.\n");
}

$repoRoot = dirname(__DIR__);
require_once $repoRoot . '/core/common/logger.php';

$passed = 0;
$failed = 0;
$failures = [];

function check(string $name, bool $ok, string $detail = ''): void
{
  global $passed, $failed, $failures;

  if ($ok) {
    $passed++;
    echo "  ok   $name\n";
  } else {
    $failed++;
    $failures[] = $name . ($detail !== '' ? " ($detail)" : '');
    echo "  FAIL $name" . ($detail !== '' ? " - $detail" : '') . "\n";
  }
}

/**
 * Runs the logger with the given environment and returns what it wrote.
 *
 * @param array  $env     the environment for the run
 * @param string $level   the level of the message
 * @param string $message the message
 * @param array  $context the context of the message
 */
function capture(array $env, string $level, string $message, array $context = []): string
{
  $file = sys_get_temp_dir() . '/mabisa-logging-test-' . getmypid() . '.log';
  @unlink($file);

  // The logger reads the environment through these functions, so they are
  // replaced for the test.
  putenv('LOG_FILE=' . $file);
  foreach ($env as $key => $value) {
    putenv($key . '=' . $value);
  }
  putenv('LOG_FILE=' . $file);

  $GLOBALS['mabisaEnvLoaded'] = true; // the .env file must not interfere
  $GLOBALS['mabisaTestEnv'] = $env;

  logMessage($level, $message, $context);

  $written = is_file($file) ? (string)file_get_contents($file) : '';
  @unlink($file);

  return $written;
}

echo "Logger tests\n";

echo "\nLevel resolution\n";

// LOG_LEVEL wins over APP_ENV.
check(
  'an explicit LOG_LEVEL wins over APP_ENV',
  capture(['LOG_LEVEL' => 'error', 'APP_ENV' => 'development'], 'warning', 'x') === '',
  'a warning was written although the level is error'
);
check(
  'LOG_LEVEL=debug writes the debug messages',
  str_contains(capture(['LOG_LEVEL' => 'debug', 'APP_ENV' => 'production'], 'debug', 'x'), '[DEBUG]')
);
check(
  'LOG_LEVEL works in production as well',
  str_contains(capture(['LOG_LEVEL' => 'info', 'APP_ENV' => 'production'], 'info', 'x'), '[INFO]')
);
check(
  'LOG_LEVEL=off turns the logging off',
  capture(['LOG_LEVEL' => 'off', 'APP_ENV' => 'development'], 'error', 'x') === ''
);

// Without LOG_LEVEL the environment decides.
check(
  'development logs everything by default',
  str_contains(capture(['LOG_LEVEL' => '', 'APP_ENV' => 'development'], 'debug', 'x'), '[DEBUG]')
);
check(
  'production logs the warnings by default',
  str_contains(capture(['LOG_LEVEL' => '', 'APP_ENV' => 'production'], 'warning', 'x'), '[WARNING]')
);
check(
  'production does not log the debug messages by default',
  capture(['LOG_LEVEL' => '', 'APP_ENV' => 'production'], 'debug', 'x') === ''
);

// An unknown level falls back to the default of the environment.
check(
  'an unknown LOG_LEVEL falls back to the environment',
  str_contains(capture(['LOG_LEVEL' => 'nonsense', 'APP_ENV' => 'development'], 'debug', 'x'), '[DEBUG]')
);

echo "\nThe format\n";

$entry = capture(['LOG_LEVEL' => 'debug', 'APP_ENV' => 'development'], 'info', 'a message');
check('the entry starts with the time and the level', (bool)preg_match('/^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] \[INFO\] a message$/', trim($entry)), trim($entry));

$entry = capture(['LOG_LEVEL' => 'debug', 'APP_ENV' => 'development'], 'info', 'a message', ['user' => 7]);
check('the context is written as json', str_contains($entry, '{"user":7}'), trim($entry));

$entry = capture(['LOG_LEVEL' => 'debug', 'APP_ENV' => 'development'], 'info', "a message\nwith a newline");
check('a message stays on one line', substr_count(trim($entry), "\n") === 0, trim($entry));

echo "\nExceptions\n";

$GLOBALS['mabisaEnvLoaded'] = true;
putenv('LOG_LEVEL=debug');
$file = sys_get_temp_dir() . '/mabisa-logging-test-' . getmypid() . '.log';
@unlink($file);
putenv('LOG_FILE=' . $file);
try {
  throw new RuntimeException('something went wrong');
} catch (Throwable $e) {
  logException($e);
}
$written = is_file($file) ? (string)file_get_contents($file) : '';
@unlink($file);
check('an exception logs its class and message', str_contains($written, 'RuntimeException: something went wrong'), trim($written));
check('an exception logs where it happened', str_contains($written, 'file'), trim($written));

echo "\n";
echo "passed: $passed, failed: $failed\n";
if ($failed > 0) {
  echo "failing checks:\n";
  foreach ($failures as $failure) {
    echo "  - $failure\n";
  }
  exit(1);
}
echo "the logger behaves as expected\n";
