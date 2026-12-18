#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Smoke test for the MABISA app.
 *
 * It drives the running app over HTTP and checks the database afterwards, so
 * it catches the mistakes that only show up at runtime: a broken insert, a
 * missing permission check, a page that fatals.
 *
 * Requirements:
 *   - the app is running (e.g. `php -S 127.0.0.1:8000 tools/router.php`)
 *   - the database is up and seeded (`docker compose up -d`)
 *   - a super admin account exists
 *
 * Usage:
 *   SMOKE_ADMIN_PASSWORD=... php tools/smoke_test.php
 *
 * Environment:
 *   SMOKE_URL            base url of the app (default http://127.0.0.1:8000/mabisa2.0)
 *   SMOKE_ADMIN_USER     admin username (default admin)
 *   SMOKE_ADMIN_PASSWORD admin password (required)
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("This script may only be run from the command line.\n");
}

$repoRoot = dirname(__DIR__);

// ---------------------------------------------------------------------------
// configuration
// ---------------------------------------------------------------------------

$baseUrl = rtrim((string)(getenv('SMOKE_URL') ?: 'http://127.0.0.1:8000/mabisa2.0'), '/');
$adminUser = (string)(getenv('SMOKE_ADMIN_USER') ?: 'admin');
$adminPassword = (string)(getenv('SMOKE_ADMIN_PASSWORD') ?: '');

if ($adminPassword === '') {
  exit("SMOKE_ADMIN_PASSWORD is required. Create the admin with:\n"
    . "  php tools/create_admin.php --reset\n");
}

// ---------------------------------------------------------------------------
// tiny test harness
// ---------------------------------------------------------------------------

$passed = 0;
$failed = 0;
$failures = [];

function check(string $name, bool $ok, string $detail = ''): bool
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
  return $ok;
}

function section(string $title): void
{
  echo "\n$title\n";
}

// ---------------------------------------------------------------------------
// http helpers
// ---------------------------------------------------------------------------

/**
 * Sends a request and returns [status, body, location, setCookie].
 *
 * @param string|null $cookieJar path of the cookie file to use and update
 */
function http(string $method, string $path, array $options = []): array
{
  global $baseUrl;

  $url = str_starts_with($path, 'http') ? $path : $baseUrl . $path;
  $ch = curl_init($url);

  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CUSTOMREQUEST => $method,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_RETURNTRANSFER => true,
  ]);

  if (isset($options['cookie_jar'])) {
    curl_setopt($ch, CURLOPT_COOKIEFILE, $options['cookie_jar']);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $options['cookie_jar']);
  }
  if (isset($options['post'])) {
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $options['post']);
  }
  if (isset($options['headers'])) {
    curl_setopt($ch, CURLOPT_HTTPHEADER, $options['headers']);
  }

  $setCookie = '';
  // the response headers hold the cookie that the browser would store
  curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, string $header) use (&$setCookie): int {
    if (preg_match('/^Set-Cookie:\s*([^;\r\n]+)/i', $header, $m)) {
      $setCookie = $m[1];
    }
    return strlen($header);
  });

  $body = curl_exec($ch);
  if ($body === false) {
    $error = curl_error($ch);
    curl_close($ch);
    return [0, '', '', $error];
  }

  $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $location = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
  curl_close($ch);

  return [$status, (string)$body, $location, $setCookie];
}

/** Creates an empty cookie jar for a session. */
function newCookieJar(string $name): string
{
  $path = sys_get_temp_dir() . '/mabisa-smoke-' . $name . '-' . getmypid() . '.txt';
  @unlink($path);
  return $path;
}

/**
 * The page markers that mean the page is broken.
 *
 * A warning or a notice is a failure too: they are printed into the markup
 * by the development error display, which breaks the head of the page (the
 * browser closes <head> early and the stylesheets end up in the body).
 */
function phpErrors(string $body): array
{
  $markers = [];
  foreach ([
    'Fatal error',
    'Uncaught ',
    'Parse error',
    'Allowed memory size',
    '<b>Warning</b>',
    '<b>Notice</b>',
    '<b>Deprecated</b>',
  ] as $marker) {
    if (str_contains($body, $marker)) {
      $markers[] = $marker;
    }
  }
  return $markers;
}

// ---------------------------------------------------------------------------
// database helpers
// ---------------------------------------------------------------------------

/** Reads the .env file into an array. */
function readEnv(string $path): array
{
  $env = [];
  if (!is_file($path)) {
    return $env;
  }
  foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
      continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $env[trim($key)] = trim(trim($value), '"\'');
  }
  return $env;
}

/** Connects to the database, the same way the app does. */
function db(): PDO
{
  global $repoRoot;

  $env = readEnv($repoRoot . '/.env');
  $host = $env['DB_HOST'] ?? '127.0.0.1';
  $port = $env['DB_PORT'] ?? '3306';
  $name = $env['DB_NAME'] ?? 'mabisa2.0';
  $user = $env['DB_USER'] ?? 'mabisa';
  $pass = $env['DB_PASS'] ?? '';

  $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  return $pdo;
}

// ---------------------------------------------------------------------------
// the checks
// ---------------------------------------------------------------------------

echo "MABISA smoke test against $baseUrl\n";

try {
  $pdo = db();
} catch (Throwable $e) {
  exit("Could not connect to the database: " . $e->getMessage() . "\n");
}

// -- the unauthenticated surface -------------------------------------------

section('Unauthenticated requests');

[$status, $body] = http('GET', '/app/Admin/login.php');
check('the login page renders', $status === 200 && phpErrors($body) === [], "status $status");

[$status, $body] = http('GET', '/app/api/get_users.php');
check('api refuses a request without a session', $status === 401, "status $status");
check(
  'api answers with a json error',
  str_contains($body, 'Not logged in'),
  substr(trim($body), 0, 80)
);

[$status] = http('GET', '/app/Admin/chart_data.php');
check('chart data is refused without a session', $status === 401, "status $status");

[$status] = http('GET', '/app/Admin/area/delete_area.php?keyctr=1');
check('a delete over GET is refused', $status === 405, "status $status");

[$status] = http('GET', '/app/api/announcement_save.php');
check('an api endpoint with the wrong method answers 400', $status === 400, "status $status");

// A forged cookie of the old format must not authenticate anybody.
[$status, , $location] = http('GET', '/app/Admin/dashboard.php', [
  'headers' => ['Cookie: id=1'],
]);
check(
  'a forged id cookie does not authenticate',
  $status === 302 && str_contains($location, 'logged_out'),
  "status $status"
);

// -- logging in -------------------------------------------------------------

section('Login');

$adminJar = newCookieJar('admin');
[$status, $body, , $setCookie] = http('POST', '/app/api/login.php', [
  'cookie_jar' => $adminJar,
  'post' => ['username' => $adminUser, 'password' => $adminPassword],
]);
check('the admin can log in', $status === 200, "status $status");
check('the login returns the user id', (bool)json_decode($body, true)['id'] ?? false);
check('the login sets a session cookie', str_contains($setCookie, 'mabisa_session'));

$adminUserId = (int)(json_decode($body, true)['id'] ?? 0);

// -- the pages --------------------------------------------------------------

section('Pages');

$pages = [
  '/app/Admin/dashboard.php',
  '/app/Admin/criteria/index.php',
  '/app/Admin/users.php',
  '/app/Admin/roles.php',
  '/app/Admin/settings.php',
  '/app/Admin/user_log.php',
  '/app/Admin/announcements.php',
  '/app/Admin/area/index.php',
  '/app/Admin/area_description/index.php',
  '/app/Admin/area_indicator/index.php',
  '/app/Admin/category/index.php',
  '/app/Admin/governance/index.php',
  '/app/Admin/min_req/index.php',
  '/app/Admin/sub_req/index.php',
  '/app/Admin/docu_source/index.php',
  '/app/Admin/version/index.php',
  '/app/Admin/bar_assessment.php',
  '/app/Admin/reports.php',
  '/app/Admin/location.php',
];

foreach ($pages as $page) {
  [$status, $body] = http('GET', $page, ['cookie_jar' => $adminJar]);
  $errors = phpErrors($body);
  check(
    $page . ' renders',
    $status === 200 && $errors === [],
    $status !== 200 ? "status $status" : implode(', ', $errors)
  );
}

// -- the write paths --------------------------------------------------------

section('Write paths');

$marker = 'smoke-' . bin2hex(random_bytes(4));

// create an area, check the row, delete it again
[$status] = http('POST', '/app/Admin/area/create_area.php', [
  'cookie_jar' => $adminJar,
  'post' => ['add_area' => '1', 'area' => $marker, 'description' => $marker],
]);
check('an area can be created', $status === 302, "status $status");

$stmt = $pdo->prepare('SELECT keyctr FROM maintenance_area WHERE description = :description');
$stmt->execute([':description' => $marker]);
$areaKey = $stmt->fetchColumn();
check('the area is in the database', $areaKey !== false);

$stmt = $pdo->prepare('SELECT keyctr FROM maintenance_area_description WHERE description = :description');
$stmt->execute([':description' => $marker]);
check('the area description is in the database', $stmt->fetchColumn() !== false);

if ($areaKey !== false) {
  [$status] = http('POST', '/app/Admin/area/delete_area.php', [
    'cookie_jar' => $adminJar,
    'post' => ['keyctr' => $areaKey],
  ]);
  check('the area can be deleted', $status === 302, "status $status");

  $stmt = $pdo->prepare('SELECT COUNT(*) FROM maintenance_area WHERE keyctr = :keyctr');
  $stmt->execute([':keyctr' => $areaKey]);
  check('the area is gone from the database', (int)$stmt->fetchColumn() === 0);
}

// create a criteria version, check the row, delete it again
[$status] = http('POST', '/app/Admin/version/create_criteria_version.php', [
  'cookie_jar' => $adminJar,
  'post' => ['short_def' => $marker, 'description' => $marker, 'active_yr' => '2026'],
]);
check('a criteria version can be created', $status === 302, "status $status");

$stmt = $pdo->prepare('SELECT keyctr FROM maintenance_criteria_version WHERE short_def = :short_def');
$stmt->execute([':short_def' => $marker]);
$versionKey = $stmt->fetchColumn();
check('the criteria version is in the database', $versionKey !== false);

if ($versionKey !== false) {
  [$status] = http('POST', '/app/Admin/version/delete_criteria_version.php', [
    'cookie_jar' => $adminJar,
    'post' => ['keyctr' => $versionKey],
  ]);
  check('the criteria version can be deleted', $status === 302, "status $status");

  $stmt = $pdo->prepare('SELECT COUNT(*) FROM maintenance_criteria_version WHERE keyctr = :keyctr');
  $stmt->execute([':keyctr' => $versionKey]);
  check('the criteria version is gone from the database', (int)$stmt->fetchColumn() === 0);
}

// the announcements
[$status, $body] = http('POST', '/app/api/announcement_save.php', [
  'cookie_jar' => $adminJar,
  'post' => ['title' => $marker, 'body' => $marker, 'type' => 'general'],
]);
$announcement = json_decode($body, true);
check('an announcement can be created', $status === 200 && !empty($announcement['id']), "status $status");

if (!empty($announcement['id'])) {
  [$status, $body] = http('GET', '/app/api/announcements.php?type=general', ['cookie_jar' => $adminJar]);
  check('the announcement is listed', $status === 200 && str_contains($body, $marker));

  [$status] = http('POST', '/app/api/announcement_delete.php', [
    'cookie_jar' => $adminJar,
    'post' => ['id' => $announcement['id']],
  ]);
  check('the announcement can be deleted', $status === 200, "status $status");

  $stmt = $pdo->prepare('SELECT COUNT(*) FROM announcements WHERE title = :title');
  $stmt->execute([':title' => $marker]);
  check('the announcement is gone from the database', (int)$stmt->fetchColumn() === 0);
}

// -- the authorization matrix ----------------------------------------------

section('Permissions');

// A user with the "criteria_read" permission only.
$limitedUser = 'smoke_limited_' . bin2hex(random_bytes(4));

$stmt = $pdo->prepare(
  'INSERT INTO permissions (criteria_read) VALUES (1)'
);
$stmt->execute();
$limitedPermissionId = (int)$pdo->lastInsertId();

$stmt = $pdo->prepare(
  'INSERT INTO users (full_name, username, password, email, mobile_num, role_id, is_disabled)
   VALUES (:full_name, :username, :password, :email, :mobile_num, NULL, 0)'
);
$stmt->execute([
  ':full_name' => 'Smoke Limited',
  ':username' => $limitedUser,
  ':password' => password_hash('SmokePass123', PASSWORD_BCRYPT),
  ':email' => $limitedUser . '@mabisa.local',
  ':mobile_num' => '09' . (string)random_int(10000000, 99999999),
]);
$limitedUserId = (int)$pdo->lastInsertId();

$stmt = $pdo->prepare(
  'INSERT INTO user_global_permissions (user_id, permissions_id) VALUES (:user_id, :permissions_id)'
);
$stmt->execute([':user_id' => $limitedUserId, ':permissions_id' => $limitedPermissionId]);

$limitedJar = newCookieJar('limited');
[$status] = http('POST', '/app/api/login.php', [
  'cookie_jar' => $limitedJar,
  'post' => ['username' => $limitedUser, 'password' => 'SmokePass123'],
]);
check('the limited user can log in', $status === 200, "status $status");

[$status] = http('GET', '/app/Admin/criteria/index.php', ['cookie_jar' => $limitedJar]);
check('the limited user may read the criteria', $status === 200, "status $status");

[$status] = http('POST', '/app/Admin/area/delete_area.php', [
  'cookie_jar' => $limitedJar,
  'post' => ['keyctr' => 1],
]);
check('the limited user may not delete an area', $status === 403, "status $status");

[$status] = http('POST', '/app/Admin/script.php', [
  'cookie_jar' => $limitedJar,
  'post' => ['delete_id' => 1],
]);
check('the limited user may not delete a criteria', $status === 403, "status $status");

[$status] = http('GET', '/app/Admin/chart_data.php', ['cookie_jar' => $limitedJar]);
check('the limited user may not read the chart data', $status === 403, "status $status");

[$status, , $location] = http('GET', '/app/Admin/users.php', ['cookie_jar' => $limitedJar]);
check(
  'the limited user is sent away from the users page',
  $status === 302 && str_contains($location, 'no_permissions'),
  "status $status"
);

[$status] = http('POST', '/app/api/announcement_save.php', [
  'cookie_jar' => $limitedJar,
  'post' => ['title' => $marker, 'body' => $marker, 'type' => 'general'],
]);
check('the limited user may not create an announcement', $status === 403, "status $status");

[$status] = http('GET', '/app/api/get_perms.php?type=gen', ['cookie_jar' => $limitedJar]);
check('the limited user may not read the permissions', $status === 403, "status $status");

[$status] = http('POST', '/app/api/delete_user.php', [
  'cookie_jar' => $limitedJar,
  'post' => ['id' => $adminUserId],
]);
check('the limited user may not delete a user', $status === 403, "status $status");

// An endpoint that fails with a fatal error still answers with a status of
// 200, so the body has to be checked as well.
[$status, $body] = http('GET', '/app/api/get_perms.php?type=gen', ['cookie_jar' => $adminJar]);
check(
  'the api answers without a php error',
  $status === 200 && phpErrors($body) === [],
  $status !== 200 ? "status $status" : implode(', ', phpErrors($body))
);

// clean up the test user
$pdo->prepare('DELETE FROM user_global_permissions WHERE user_id = :user_id')->execute([':user_id' => $limitedUserId]);
$pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $limitedUserId]);
$pdo->prepare('DELETE FROM permissions WHERE id = :id')->execute([':id' => $limitedPermissionId]);

// -- logging out ------------------------------------------------------------

section('Logout');

[$status] = http('POST', '/app/api/logout.php', ['cookie_jar' => $adminJar]);
check('the admin can log out', $status === 200, "status $status");

[$status, , $location] = http('GET', '/app/Admin/dashboard.php', ['cookie_jar' => $adminJar]);
check(
  'the session is gone after the logout',
  $status === 302 && str_contains($location, 'logged_out'),
  "status $status"
);

// -- cleanup ----------------------------------------------------------------

@unlink($adminJar);
@unlink($limitedJar);

// any leftovers of this run?
$stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
$stmt->execute([':username' => $limitedUser]);
check('the test user was removed', (int)$stmt->fetchColumn() === 0);

// ---------------------------------------------------------------------------

echo "\n";
echo "passed: $passed, failed: $failed\n";
if ($failed > 0) {
  echo "failing checks:\n";
  foreach ($failures as $failure) {
    echo "  - $failure\n";
  }
  exit(1);
}
echo "the app is healthy\n";
