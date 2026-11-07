#!/usr/bin/env php
<?php

/**
 * Sh - command line entry point.
 *
 *   php sh help
 *   php sh db:migrate
 *   php sh make:model Post
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

define('BASE_PATH', __DIR__);

if (!is_file(BASE_PATH . '/app/core/config.php')) {
    fwrite(STDERR, "Missing app/core/config.php\nCopy app/core/config.example.php and adjust the values.\n");
    exit(1);
}

chdir(BASE_PATH);

require BASE_PATH . '/app/sh/init.php';

$command = $argv[1] ?? 'help';
$args = array_slice($argv, 2);

$sh = new App\Sh\Sh();

switch ($command) {
    case 'help':
    case '--help':
    case '-h':
        $sh->help();
        break;

    case 'db:create':
        $sh->dbCreate();
        break;

    case 'db:drop':
        $sh->dbDrop();
        break;

    case 'db:migrate':
        $sh->dbMigrate();
        break;

    case 'db:seed':
        $sh->dbSeed();
        break;

    case 'migrate:status':
        $sh->migrateStatus();
        break;

    case 'migrate:rollback':
        $sh->migrateRollback();
        break;

    case 'migrate:reset':
        $sh->migrateReset();
        break;

    case 'migrate:refresh':
        $sh->migrateRefresh();
        break;

    case 'make:controller':
        $sh->makeController($args[0] ?? null);
        break;

    case 'make:model':
        $sh->makeModel($args[0] ?? null);
        break;

    case 'make:migration':
        $sh->makeMigration($args);
        break;

    default:
        $sh->error("unknown command '{$command}'.");
        $sh->help();
        exit(1);
}
