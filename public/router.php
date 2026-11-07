<?php

/**
 * Router for PHP's built-in server (development only).
 *
 *   php -S localhost:8000 -t public public/router.php
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

// Let the built-in server serve real files (CSS, images, uploads).
if ($path !== '/' && is_file($file)) {
    return false;
}

$_GET['url'] = ltrim($path, '/');

require __DIR__ . '/index.php';
