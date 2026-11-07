<?php

/**
 * Front controller: every request enters the application here.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

error_reporting(E_ALL);
ini_set('log_errors', '1');

/** Minimum supported PHP version. */
if (version_compare(PHP_VERSION, '8.2.0', '<')) {
    http_response_code(500);
    exit('This application requires PHP 8.2 or newer. Current version: ' . PHP_VERSION);
}

require BASE_PATH . '/app/core/init.php';

ini_set('display_errors', DEBUG ? '1' : '0');

try {
    (new App())->loadController();
} catch (Throwable $e) {
    error_log(sprintf(
        'Unhandled %s: %s in %s:%d',
        $e::class,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    http_response_code(500);

    if (DEBUG) {
        show($e::class . ': ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    } else {
        echo 'Something went wrong. Please try again later.';
    }
}
