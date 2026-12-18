<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Application bootstrap.
 *
 * Included by core/db/db.php, which every entry point requires.
 */

// The environment first: the error handling below depends on APP_ENV.
loadEnvFile();

/**
 * Shows errors while developing and hides them in production.
 *
 * The environment is read from APP_ENV; it defaults to development so a
 * missing .env never silently hides errors on a production box.
 */
function configureErrorHandling(): void
{
  if (getenv('APP_ENV') === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
    return;
  }

  ini_set('display_errors', '1');
  ini_set('display_startup_errors', '1');
  error_reporting(E_ALL);
}

/**
 * Sends the no-cache headers.
 *
 * They prevent the browser from keeping user information (the pages show
 * personal data) in its cache, and make a reload show the latest data in the
 * tables.
 *
 * This has to happen before the first output of a page. When it happens
 * later, PHP complains that the headers were already sent - and the warning
 * ends up inside the markup, where it breaks the head of the page.
 */
function sendNoCacheHeaders(): void
{
  if (headers_sent()) {
    return;
  }
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Cache-Control: post-check=0, pre-check=0', false);
  header('Pragma: no-cache');
}

/**
 * Starts the PHP session.
 *
 * The session carries the flash messages between a request and the page that
 * shows them. Several files of a page can ask for it (the page itself and the
 * endpoint it includes), so it may only be started once.
 */
function startPhpSession(): void
{
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
}

configureErrorHandling();
sendNoCacheHeaders();
