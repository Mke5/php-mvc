<?php

declare(strict_types=1);

putenv('APP_ENV=testing');
putenv('APP_DEBUG=1');
putenv('DB_DRIVER=sqlite');
putenv('DB_NAME=:memory:');

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/core/init.php';

// Start a cookie-less session up front so session tests never fight with
// PHPUnit's output.
ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
