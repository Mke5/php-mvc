<?php

namespace App\Seeders;

use App\Models\User;
use PDO;

defined('BASE_PATH') OR exit('Access Denied!');

/**
 * Creates the demo account used on the sign-in page.
 */
class DemoSeeder
{
    public const EMAIL = 'demo@example.com';
    public const PASSWORD = 'password123';

    public function run(PDO $pdo): string
    {
        $user = new User();

        if ($user->findByEmail(self::EMAIL) !== null) {
            return 'Demo user already exists, nothing to do.';
        }

        $user->insert([
            'fname'    => 'Demo',
            'lname'    => 'User',
            'email'    => self::EMAIL,
            'password' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'role'     => 'user',
            'status'   => 'active',
        ]);

        return 'Created demo user ' . self::EMAIL . ' (password: ' . self::PASSWORD . ').';
    }
}
