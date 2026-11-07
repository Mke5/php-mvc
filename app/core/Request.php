<?php

/**
 * Read-only access to the current HTTP request.
 *
 * Values are returned unescaped: escape at the point of output with esc().
 * CSRF handling lives in Core\Session so there is a single source of truth.
 */

namespace Core;

defined('BASE_PATH') OR exit('Access Denied!');

class Request
{
    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function posted(): bool
    {
        return $this->isPost() && $_POST !== [];
    }

    /** Read from $_POST. */
    public function post(string $key = '', mixed $default = ''): mixed
    {
        if ($key === '') {
            return $_POST;
        }

        return $_POST[$key] ?? $default;
    }

    /** Read from $_GET. */
    public function get(string $key = '', mixed $default = ''): mixed
    {
        if ($key === '') {
            return $_GET;
        }

        return $_GET[$key] ?? $default;
    }

    /** Read from $_FILES. */
    public function files(string $key = '', mixed $default = ''): mixed
    {
        if ($key === '') {
            return $_FILES;
        }

        return $_FILES[$key] ?? $default;
    }

    /** Read a value from the query string, falling back to the body. */
    public function input(string $key, mixed $default = ''): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /** Query string values merged with the body (body wins). */
    public function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    /** CSRF token submitted with the request. */
    public function csrfToken(): ?string
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        return is_string($token) ? $token : null;
    }

    /** Whether the submitted CSRF token matches the session token. */
    public function validate_csrf(): bool
    {
        return (new Session())->validate_csrf($this->csrfToken());
    }
}
