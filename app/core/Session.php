<?php

/**
 * Session wrapper with hardened cookie settings and CSRF support.
 */

namespace Core;

defined('BASE_PATH') OR exit('Access Denied!');

class Session
{
    private string $mainkey = 'APP';
    private string $userkey = 'USER';
    private string $csrfkey = 'CSRF_TOKEN';

    /** Start the session once, with secure defaults. */
    private function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (($_SERVER['HTTPS'] ?? '') === 'on')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');

        session_start([
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => 1,
            'cookie_secure'   => $isHttps,
            'cookie_samesite' => 'Lax',
            'cookie_path'     => '/',
        ]);
    }

    /** Store one value or an array of values. */
    public function set(string|array $keyOrArray, mixed $value = ''): void
    {
        $this->start();

        if (is_array($keyOrArray)) {
            foreach ($keyOrArray as $key => $val) {
                $_SESSION[$this->mainkey][$key] = $val;
            }

            return;
        }

        $_SESSION[$this->mainkey][$keyOrArray] = $value;
    }

    /** Read a value. */
    public function get(string $key, mixed $default = ''): mixed
    {
        $this->start();

        return $_SESSION[$this->mainkey][$key] ?? $default;
    }

    /** Read and remove a value. */
    public function pop(string $key, mixed $default = ''): mixed
    {
        $this->start();

        if (!isset($_SESSION[$this->mainkey][$key])) {
            return $default;
        }

        $value = $_SESSION[$this->mainkey][$key];
        unset($_SESSION[$this->mainkey][$key]);

        return $value;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $this->start();

        return $_SESSION[$this->mainkey] ?? [];
    }

    /** Log a user in: store their row and rotate the session id. */
    public function auth(mixed $userRow): void
    {
        $this->start();
        session_regenerate_id(true);

        $_SESSION[$this->userkey] = $userRow;

        $this->rotateCsrfToken();
    }

    /** Destroy the session completely. */
    public function logout(): void
    {
        $this->start();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }

    public function is_logged_in(): bool
    {
        $this->start();

        return isset($_SESSION[$this->userkey]);
    }

    /** Return the authenticated user row, or one of its fields. */
    public function user(string $key = '', mixed $default = ''): mixed
    {
        $this->start();

        if ($key === '') {
            return $_SESSION[$this->userkey] ?? $default;
        }

        return $_SESSION[$this->userkey][$key] ?? $default;
    }

    /** Generate (or return the existing) CSRF token. */
    public function csrf_token(): string
    {
        $this->start();

        if (empty($_SESSION[$this->csrfkey])) {
            $_SESSION[$this->csrfkey] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$this->csrfkey];
    }

    /** Alias kept for backwards compatibility. */
    public function generateCsrfToken(): string
    {
        return $this->csrf_token();
    }

    /** Replace the stored CSRF token. */
    public function rotateCsrfToken(): string
    {
        $this->start();
        $_SESSION[$this->csrfkey] = bin2hex(random_bytes(32));

        return $_SESSION[$this->csrfkey];
    }

    /**
     * Constant-time CSRF check. Returns false instead of killing the request
     * so controllers can flash an error and redirect.
     */
    public function validate_csrf(?string $token): bool
    {
        $this->start();

        if ($token === null || $token === '' || empty($_SESSION[$this->csrfkey])) {
            return false;
        }

        return hash_equals($_SESSION[$this->csrfkey], $token);
    }
}
