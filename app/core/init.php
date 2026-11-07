<?php

/**
 * Framework bootstrap.
 *
 * Requires the application configuration, registers the autoloader and loads
 * the core classes. Entry points (public/index.php and the `sh` CLI) must
 * define BASE_PATH before including this file.
 */

defined('BASE_PATH') OR exit('Access Denied!');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.ini.php';

/** Composer autoloader, when dependencies are installed. */
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

/**
 * Lightweight PSR-4 style autoloader.
 *
 * Namespaces follow the directory layout, so Controller\Home lives in
 * app/controllers/Home.php and App\Models\User in app/models/User.php.
 */
spl_autoload_register(function (string $class): void {
    $prefixes = [
        'Controller\\'      => APP_PATH . 'controllers/',
        'App\\Models\\'     => APP_PATH . 'models/',
        'Core\\'            => APP_PATH . 'core/',
        'App\\Sh\\'         => APP_PATH . 'sh/',
        'App\\Migrations\\' => APP_PATH . 'migrations/',
    ];

    foreach ($prefixes as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $relative = substr($class, strlen($prefix));
        $file = $directory . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require_once $file;
            return;
        }
    }

    error_log("Autoloader: unable to load class '{$class}'.");
});

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Model.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/App.php';
