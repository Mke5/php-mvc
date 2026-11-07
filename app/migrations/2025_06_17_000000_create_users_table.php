<?php

namespace App\Migrations;

defined('BASE_PATH') OR exit('Access Denied!');

/**
 * Create the users table.
 *
 * Generates MySQL or SQLite / DDL depending on the configured driver.
 */
class CreateUsersTable
{
    public function up(): string
    {
        if (DB_DRIVER === 'sqlite') {
            return 'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                fname TEXT NOT NULL,
                lname TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                image TEXT DEFAULT NULL,
                role TEXT NOT NULL DEFAULT \'user\',
                status TEXT NOT NULL DEFAULT \'active\',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                deleted_at TEXT DEFAULT NULL
            )';
        }

        return 'CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            fname VARCHAR(50) NOT NULL,
            lname VARCHAR(50) NOT NULL,
            email VARCHAR(255) NOT NULL,
            password VARCHAR(255) NOT NULL,
            image VARCHAR(255) DEFAULT NULL,
            role ENUM(\'user\', \'admin\') NOT NULL DEFAULT \'user\',
            status ENUM(\'active\', \'inactive\') NOT NULL DEFAULT \'active\',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL DEFAULT NULL,
            UNIQUE KEY users_email_unique (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    }

    public function down(): string
    {
        return 'DROP TABLE IF EXISTS users;';
    }
}
