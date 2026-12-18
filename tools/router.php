<?php

// Development router for PHP's built-in server.
// Serves the app under the /mabisa2.0/ prefix so the hardcoded absolute
// paths (auth redirects, favicon links) resolve the same way they do in
// the original Apache/XAMPP setup.
//
// Usage (from the repo root):
//   php -S 0.0.0.0:8000 tools/router.php

$ROOT = dirname(__DIR__);

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$prefix = '/mabisa2.0';

if (str_starts_with($uri, $prefix)) {
    $uri = substr($uri, strlen($prefix));
}

if ($uri === '' || $uri === '/') {
    $uri = '/index.php';
}

// The browser asks for the favicon at the root of the host, the app keeps it
// with the other images.
if ($uri === '/favicon.ico') {
    $uri = '/assets/img/favicon/favicon.ico';
}

$path = realpath($ROOT . $uri);

// A directory is served with its index.php, the way Apache does it.
if ($path !== false && is_dir($path)) {
    $path = realpath($path . '/index.php');
}

if ($path === false || str_starts_with($path, $ROOT . DIRECTORY_SEPARATOR) === false || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain');
    echo 'Not Found';
    return true;
}

// Never expose local secrets / quarantined data.
$relative = ltrim(substr($path, strlen($ROOT)), DIRECTORY_SEPARATOR);
if (str_starts_with($relative, 'sensitive/') || str_starts_with($relative, '.env')) {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo 'Forbidden';
    return true;
}

// The logs can contain data of the app, so they are not served.
if (str_starts_with($relative, 'logs/') || str_ends_with(strtolower($relative), '.log')) {
    http_response_code(403);
    header('Content-Type: text/plain');
    echo 'Forbidden';
    return true;
}

if (str_ends_with($path, '.php')) {
    // Resolve the app's relative require paths against the script's own
    // directory, matching the original Apache behaviour.
    chdir(dirname($path));
    require $path;
    return true;
}

// The content type of the assets. mime_content_type() reports "text/plain"
// for css and js on some systems, and a browser refuses a stylesheet that is
// not served as text/css.
$mimeTypes = [
    'css' => 'text/css',
    'js' => 'text/javascript',
    'mjs' => 'text/javascript',
    'json' => 'application/json',
    'map' => 'application/json',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'ico' => 'image/x-icon',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
    'eot' => 'application/vnd.ms-fontobject',
    'txt' => 'text/plain',
    'html' => 'text/html',
    'xml' => 'application/xml',
    'pdf' => 'application/pdf',
    'zip' => 'application/zip',
];

$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = $mimeTypes[$extension] ?? (mime_content_type($path) ?: 'application/octet-stream');
header('Content-Type: ' . $mime);
readfile($path);
return true;
