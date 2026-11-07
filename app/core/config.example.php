<?php

/**
 * Application configuration.
 *
 * Copy this file to app/core/config.php and adjust the values below,
 * or set the equivalent environment variables (see .env.example).
 *
 * config.php is git-ignored so local credentials never get committed.
 */

defined('BASE_PATH') OR exit('Access Denied!');

/* -------------------------------------------------------------------------
 | Environment
 | ---------------------------------------------------------------------- */

define('APP_ENV', getenv('APP_ENV') ?: 'local');
define('DEBUG', filter_var(getenv('APP_DEBUG') ?: (APP_ENV === 'local'), FILTER_VALIDATE_BOOL));

define('APP_NAME', getenv('APP_NAME') ?: 'PHP MVC');
define('APP_DESC', getenv('APP_DESC') ?: 'A lightweight PHP MVC framework');

/* -------------------------------------------------------------------------
 | Database
 |
 | DB_DRIVER: "mysql" or "sqlite".
 |   - mysql  : DBNAME is the schema name.
 |   - sqlite : DBNAME is the database file path (relative to BASE_PATH or absolute).
 | ---------------------------------------------------------------------- */

define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql');
define('DBNAME', getenv('DB_NAME') ?: 'mvc');
define('DBHOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DBUSER', getenv('DB_USER') ?: 'root');
define('DBPASS', getenv('DB_PASS') ?: '');
define('DBPORT', (int) (getenv('DB_PORT') ?: 3306));

/* -------------------------------------------------------------------------
 | URLs and paths
 |
 | APP_URL must be the public base URL without a trailing slash. When it is
 | not set it is derived from the current request so the app works from any
 | sub-directory (e.g. http://localhost/php-mvc/public).
 | ---------------------------------------------------------------------- */

$isHttps = (($_SERVER['HTTPS'] ?? '') === 'on')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

define('PROTOCOL', $isHttps ? 'https' : 'http');

$defaultUrl = PROTOCOL . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$appUrl = getenv('APP_URL') ?: $defaultUrl;

define('ROOT_URL', rtrim($appUrl, '/'));
define('ASSETS', ROOT_URL . '/assets');

/** Filesystem paths (always absolute, independent of the working directory). */
define('APP_PATH', BASE_PATH . '/app/');
define('PUBLIC_PATH', BASE_PATH . '/public/');
define('ROOTPATH', PUBLIC_PATH); // web root, kept for backwards compatibility

/** Where uploaded images are written (must be writable by the web server). */
define('UPLOAD_PATH', PUBLIC_PATH . 'uploads/');
define('UPLOAD_URL', ROOT_URL . '/uploads');
