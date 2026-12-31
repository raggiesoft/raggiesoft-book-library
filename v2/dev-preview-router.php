<?php
/**
 * =============================================================================
 * FILE: subdomains/books/v2/dev-preview-router.php
 * APP:  RaggieSoft Book Reader v0.2 — Local PHP Built-in Server Router
 * =============================================================================
 * PLAIN-ENGLISH OVERVIEW FOR 100-LEVEL READERS:
 *   What is this file?
 *     Running `php -S 127.0.0.1:8789 v2/dev-preview-router.php` emulates Nginx's
 *     `try_files $uri /eleanor/isabel.php?$query_string` rule locally on macOS,
 *     Windows, or Linux—and optionally serves local `raggiesoft-assets/` files
 *     under `/__local_assets/*` when `?local_assets=1` is passed!
 * =============================================================================
 */

$uriPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$booksRoot = realpath(__DIR__ . '/..');
$serverRoot = dirname($booksRoot, 3);

/* Serve static files from `subdomains/books/` directly (icons, manifest, shell, sw.js) */
$staticCandidate = $booksRoot . $uriPath;
if ($uriPath !== '/' && is_file($staticCandidate) && !str_ends_with($staticCandidate, '.php')) {
    return false;
}

/* Serve local `raggiesoft-assets/` via `/__local_assets/*` during offline local testing */
if (str_starts_with($uriPath, '/__local_assets/')) {
    $rel = ltrim(substr($uriPath, strlen('/__local_assets/')), '/');
    $assetFile = $serverRoot . '/raggiesoft-assets/' . $rel;
    if (is_file($assetFile) && !str_contains($rel, '..')) {
        $ext = strtolower(pathinfo($assetFile, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'woff' => 'font/woff',
            default => 'application/octet-stream'
        };
        header('Content-Type: ' . $mime);
        readfile($assetFile);
        exit;
    }
}

if (isset($_GET['local_assets'])) {
    $_SERVER['RS_LOCAL_CDN_BASE_URL'] = '/__local_assets';
}

/* Dispatch directly through the real master router `eleanor/isabel.php` */
require $booksRoot . '/eleanor/isabel.php';
