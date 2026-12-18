<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Leveled logging.
 *
 * The verbosity comes from LOG_LEVEL. When it is not set, APP_ENV decides:
 * a development installation logs everything, a production one only logs the
 * warnings and the errors.
 *
 * An explicit LOG_LEVEL always wins, also in production - that is how a
 * problem gets investigated without changing the environment.
 *
 * The entries go to PHP's error log, or to the file in LOG_FILE when one is
 * configured. Nothing is written to a file inside the web root by default.
 */

/** The levels, from the most talkative to the quietest. */
const LOG_LEVELS = [
  'debug' => 0,
  'info' => 1,
  'warning' => 2,
  'error' => 3,
];

/** The level that turns the logging off. */
const LOG_LEVEL_OFF = 'off';

/**
 * The level the logger works with.
 *
 * @return string one of the keys of LOG_LEVELS, or LOG_LEVEL_OFF
 */
function logLevel(): string
{
  $configured = envValue('LOG_LEVEL');

  if ($configured !== null) {
    $level = strtolower($configured);
    if ($level === LOG_LEVEL_OFF) {
      return LOG_LEVEL_OFF;
    }
    if (isset(LOG_LEVELS[$level])) {
      return $level;
    }
    // An unknown level is a configuration mistake. It must not stop the app,
    // but it should be visible.
    error_log('[mabisa] Unknown LOG_LEVEL "' . $configured . '", using the default of APP_ENV.');
    return defaultLogLevel();
  }

  return defaultLogLevel();
}

/** The level that belongs to the current environment. */
function defaultLogLevel(): string
{
  return envValue('APP_ENV') === 'production' ? 'warning' : 'debug';
}

/**
 * Whether a message of that level is written.
 */
function logLevelEnabled(string $level): bool
{
  $current = logLevel();
  if ($current === LOG_LEVEL_OFF) {
    return false;
  }
  if (!isset(LOG_LEVELS[$level])) {
    return false;
  }
  return LOG_LEVELS[$level] >= LOG_LEVELS[$current];
}

/**
 * Writes a log entry.
 *
 * @param level   one of debug, info, warning, error
 * @param message the message
 * @param context additional data, written as json behind the message
 */
function logMessage(string $level, string $message, array $context = []): void
{
  if (!logLevelEnabled($level)) {
    return;
  }

  // One entry per line: a message with a line break in it would look like
  // two entries.
  $message = trim((string)preg_replace('/\s*\R\s*/', ' ', $message));

  $entry = '[' . date('Y-m-d H:i:s') . '] [' . strtoupper($level) . '] ' . $message;

  if ($context !== []) {
    $encoded = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $entry .= ' ' . ($encoded === false ? '{}' : $encoded);
  }

  $file = envValue('LOG_FILE');
  if ($file === null) {
    // The server log: stderr under the built-in server, the error log of the
    // web server in production.
    error_log($entry);
    return;
  }

  $directory = dirname($file);
  if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
    error_log('[mabisa] Could not create the log directory ' . $directory);
    error_log($entry);
    return;
  }

  @file_put_contents($file, $entry . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/**
 * Writes a log entry for an exception: the class, the message and where it
 * happened.
 */
function logThrowable(string $level, \Throwable $e, array $context = []): void
{
  logMessage($level, get_class($e) . ': ' . $e->getMessage(), $context + [
    'file' => $e->getFile() . ':' . $e->getLine(),
  ]);
}

/**
 * A message that only matters while developing.
 *
 * An exception can be passed as well: it is then logged with its class, its
 * message and the place it happened.
 */
function logDebug(string|\Throwable $message, array $context = []): void
{
  logAny('debug', $message, $context);
}

/** Something happened that is worth knowing about. */
function logInfo(string|\Throwable $message, array $context = []): void
{
  logAny('info', $message, $context);
}

/** Something unexpected happened, the app carries on. */
function logWarning(string|\Throwable $message, array $context = []): void
{
  logAny('warning', $message, $context);
}

/** Something failed. */
function logError(string|\Throwable $message, array $context = []): void
{
  logAny('error', $message, $context);
}

/** An exception that was caught and handled. */
function logException(\Throwable $e, array $context = []): void
{
  logThrowable('error', $e, $context);
}

/** Logs a message or an exception, whatever was passed in. */
function logAny(string $level, string|\Throwable $message, array $context = []): void
{
  if ($message instanceof \Throwable) {
    logThrowable($level, $message, $context);
    return;
  }
  logMessage($level, $message, $context);
}

/**
 * The old logging helper.
 *
 * It is kept for the many places that call it; it writes at the debug level.
 */
function writeLog($message, $file = null): void
{
  if ($message instanceof \Throwable) {
    logException($message);
    return;
  }
  if (is_array($message) || is_object($message)) {
    $encoded = json_encode($message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    logDebug($encoded === false ? '[unencodable value]' : $encoded);
    return;
  }
  logDebug((string)$message);
}
