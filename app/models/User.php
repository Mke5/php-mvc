<?php

/**
 * User model: registration, authentication and profile images.
 */

namespace App\Models;

use RuntimeException;

defined('BASE_PATH') OR exit('Access Denied!');

class User
{
    use Model;

    protected string $table = 'users';

    protected array $allowedColumns = [
        'fname',
        'lname',
        'email',
        'password',
        'image',
        'role',
        'status',
    ];

    /** Validate the sign-in form. */
    public function validateLogin(array $data): bool
    {
        $this->errors = [];

        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($email === '') {
            $this->errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors['email'] = 'Enter a valid email address.';
        }

        if ($password === '') {
            $this->errors['password'] = 'Password is required.';
        }

        return $this->errors === [];
    }

    /** Validate the registration form. */
    public function validateRegistration(array $data): bool
    {
        $this->errors = [];

        $fname = trim((string) ($data['fname'] ?? ''));
        $lname = trim((string) ($data['lname'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($fname === '') {
            $this->errors['fname'] = 'First name is required.';
        } elseif (mb_strlen($fname) > 50) {
            $this->errors['fname'] = 'First name may not be longer than 50 characters.';
        }

        if ($lname === '') {
            $this->errors['lname'] = 'Last name is required.';
        } elseif (mb_strlen($lname) > 50) {
            $this->errors['lname'] = 'Last name may not be longer than 50 characters.';
        }

        if ($email === '') {
            $this->errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors['email'] = 'Enter a valid email address.';
        } elseif ($this->findByEmail($email) !== null) {
            $this->errors['email'] = 'That email address is already registered.';
        }

        if ($password === '') {
            $this->errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $this->errors['password'] = 'Password must be at least 8 characters.';
        }

        if (empty($data['terms'])) {
            $this->errors['terms'] = 'You must accept the terms to create an account.';
        }

        return $this->errors === [];
    }

    /** Create a user, optionally with a profile image. */
    public function register(array $data, ?array $image = null): bool
    {
        $imageName = null;

        if ($image !== null && ($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $imageName = $this->uploadImage($image);
        }

        return $this->insert([
            'fname'    => trim((string) $data['fname']),
            'lname'    => trim((string) $data['lname']),
            'email'    => strtolower(trim((string) $data['email'])),
            'password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'image'    => $imageName,
            'role'     => 'user',
            'status'   => 'active',
        ]);
    }

    /** Return the user matching the credentials, or null. */
    public function login(string $email, string $password): ?object
    {
        $user = $this->findByEmail($email);

        if ($user === null || !password_verify($password, (string) $user->password)) {
            return null;
        }

        if (password_needs_rehash((string) $user->password, PASSWORD_DEFAULT)) {
            $this->update($user->id, [
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        }

        unset($user->password);

        return $user;
    }

    public function findById(int|string $id): ?object
    {
        return $this->readOne(
            'SELECT * FROM `users` WHERE `id` = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public function findByEmail(string $email): ?object
    {
        return $this->readOne(
            'SELECT * FROM `users` WHERE `email` = :email LIMIT 1',
            ['email' => strtolower(trim($email))]
        );
    }

    public function getUserImage(int|string $userId): ?string
    {
        $user = $this->findById($userId);

        return $user->image ?? null;
    }

    /**
     * Validate and store an uploaded profile image.
     *
     * The MIME type is detected from the file contents rather than trusting
     * the client supplied type, and the extension is derived from that type.
     *
     * @param array<string, mixed> $file A single entry from $_FILES.
     * @return string Path relative to the public directory.
     */
    private function uploadImage(array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The image could not be uploaded (error code ' . $error . ').');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');

        if (!is_uploaded_file($tmpPath)) {
            throw new RuntimeException('The uploaded file was not received via HTTP POST.');
        }

        if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new RuntimeException('The image may not be larger than 2 MB.');
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath);

        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Only JPEG, PNG, WebP and GIF images are allowed.');
        }

        $directory = UPLOAD_PATH . 'profile';

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('The upload directory could not be created.');
        }

        $fileName = 'user_' . bin2hex(random_bytes(10)) . '.' . $allowed[$mime];

        if (!move_uploaded_file($tmpPath, $directory . '/' . $fileName)) {
            throw new RuntimeException('The image could not be saved.');
        }

        return 'uploads/profile/' . $fileName;
    }
}
