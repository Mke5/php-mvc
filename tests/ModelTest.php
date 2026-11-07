<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use PHPUnit\Framework\TestCase;

final class ModelTest extends TestCase
{
    private User $users;

    protected function setUp(): void
    {
        $this->users = new User();
        $pdo = $this->users->connect();

        $pdo->exec('DROP TABLE IF EXISTS users');
        $pdo->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                fname TEXT,
                lname TEXT,
                email TEXT UNIQUE,
                password TEXT,
                image TEXT,
                role TEXT DEFAULT \'user\',
                status TEXT DEFAULT \'active\'
            )'
        );
    }

    private function createUser(string $email = 'jane@example.com'): void
    {
        $this->users->insert([
            'fname'    => 'Jane',
            'lname'    => 'Doe',
            'email'    => $email,
            'password' => password_hash('password123', PASSWORD_DEFAULT),
        ]);
    }

    public function testInsertAndFindByEmail(): void
    {
        $this->createUser();

        $user = $this->users->findByEmail('jane@example.com');

        $this->assertNotNull($user);
        $this->assertSame('Jane', $user->fname);
    }

    public function testFindByEmailIsCaseInsensitive(): void
    {
        $this->createUser();

        $this->assertNotNull($this->users->findByEmail('JANE@example.com'));
    }

    public function testFindByIdReturnsNullWhenMissing(): void
    {
        $this->assertNull($this->users->findById(42));
    }

    public function testFirstReturnsNullOnEmptyTable(): void
    {
        $this->assertNull($this->users->first(['email' => 'nobody@example.com']));
    }

    public function testSearchMatchesPartOfTheValue(): void
    {
        $this->createUser('jane@example.com');
        $this->createUser('john@other.test');

        $results = $this->users->search(['email'], 'example.com');

        $this->assertCount(1, $results);
        $this->assertSame('jane@example.com', $results[0]->email);
    }

    public function testCountAndUpdateAndDelete(): void
    {
        $this->createUser();
        $this->assertSame(1, $this->users->count());

        $user = $this->users->findByEmail('jane@example.com');
        $this->assertTrue($this->users->update($user->id, ['lname' => 'Smith']));
        $this->assertSame('Smith', $this->users->findById($user->id)->lname);

        $this->assertTrue($this->users->delete($user->id));
        $this->assertSame(0, $this->users->count());
    }

    public function testMassAssignmentIgnoresUnknownColumns(): void
    {
        $this->users->insert([
            'fname'     => 'Jane',
            'lname'     => 'Doe',
            'email'     => 'jane@example.com',
            'password'  => 'hash',
            'is_admin'  => 1,
        ]);

        $user = $this->users->findByEmail('jane@example.com');

        $this->assertObjectNotHasProperty('is_admin', $user);
    }

    public function testRegistrationValidationReturnsErrors(): void
    {
        $this->assertFalse($this->users->validateRegistration([]));
        $this->assertArrayHasKey('email', $this->users->errors);
        $this->assertArrayHasKey('password', $this->users->errors);
        $this->assertArrayHasKey('terms', $this->users->errors);
    }

    public function testRegisterHashesThePassword(): void
    {
        $this->assertTrue($this->users->register([
            'fname'    => 'Jane',
            'lname'    => 'Doe',
            'email'    => 'Jane@Example.com',
            'password' => 'password123',
        ]));

        $user = $this->users->findByEmail('jane@example.com');

        $this->assertNotNull($user);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(password_verify('password123', $user->password));
    }

    public function testLoginAcceptsValidCredentialsOnly(): void
    {
        $this->createUser();

        $this->assertNull($this->users->login('jane@example.com', 'wrong-password'));

        $user = $this->users->login('jane@example.com', 'password123');

        $this->assertNotNull($user);
        $this->assertObjectNotHasProperty('password', $user);
    }
}
