<?php

declare(strict_types=1);

/**
 * Application bootstrap.
 *
 * Included by core/db/db.php, which every entry point requires.
 */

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

configureErrorHandling();
