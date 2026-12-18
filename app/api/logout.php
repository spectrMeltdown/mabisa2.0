<?php

declare(strict_types=1);
// error_reporting(E_ALL);
require_once 'logging.php';
require_once '../../core/db/db.php';
require_once '../../core/common/session.php';
require_once '../api/audit_log.php';
$log = new Audit_log($pdo);
try {
  // End the session server side and expire the cookie in the browser.
  destroyCurrentSession($pdo);
  $log->userLog('User Logged Out'); //logging
  writeLog('logout complete');
} catch (Exception $e) {
  apiErrorResponse($e);
}
