<?php

/**
 * Global helper functions.
 */

defined('BASE_PATH') OR exit('Access Denied!');

check_extensions();

/**
 * Verify the extensions this framework actually needs.
 *
 * Audio/video helpers used to abort the whole application when optional
 * extensions were missing; only the hard requirements fail now.
 */
function check_extensions(): void
{
    $required = ['pdo', 'mbstring', 'fileinfo', 'json'];

    $required[] = DB_DRIVER === 'sqlite' ? 'pdo_sqlite' : 'pdo_mysql';

    $missing = array_values(array_filter(
        $required,
        static fn (string $ext): bool => !extension_loaded($ext)
    ));

    if ($missing !== []) {
        $message = 'The following PHP extensions are required: ' . implode(', ', $missing);
        error_log($message);

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $message . PHP_EOL);
            exit(1);
        }

        http_response_code(500);
        exit('Server configuration error. Please contact the administrator.');
    }

    $optional = ['gd', 'intl', 'curl', 'exif', 'mysqli'];
    $notLoaded = array_values(array_filter(
        $optional,
        static fn (string $ext): bool => !extension_loaded($ext)
    ));

    if ($notLoaded !== [] && DEBUG && !in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
        error_log('Optional PHP extensions not loaded: ' . implode(', ', $notLoaded));
    }
}

/** Print a value in a readable form (development only). */
function show(mixed $stuff): void
{
    echo '<pre>';
    print_r($stuff);
    echo '</pre>';
}

/** Escape a value for HTML output. */
function esc(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute application URL. */
function url(string $path = ''): string
{
    return ROOT_URL . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

/** Build an asset URL. */
function assets(string $path = ''): string
{
    return ASSETS . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

/** Redirect to a path inside the application and stop execution. */
function redirect(string $path = ''): never
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }

    exit;
}

/** Redirect back to the referring page, or to a fallback path. */
function back(string $fallback = 'home'): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url($referer, PHP_URL_HOST);

    if ($referer !== '' && $host !== null && $host === ($_SERVER['HTTP_HOST'] ?? null)) {
        redirect($referer);
    }

    redirect($fallback);
}

/** Return (and optionally store) a flash message. */
function message(string $msg = '', bool $clear = false): mixed
{
    $session = new Core\Session();

    if ($msg !== '') {
        $session->set('message', $msg);
        return null;
    }

    $stored = $session->get('message');

    if ($stored === '') {
        return false;
    }

    if ($clear) {
        $session->pop('message');
    }

    return $stored;
}

/** Store a flash value, or read and remove it when called without a value. */
function flash(string $key, ?string $value = null): mixed
{
    $session = new Core\Session();

    if ($value !== null) {
        $session->set('flash_' . $key, $value);
        return null;
    }

    return $session->pop('flash_' . $key, null);
}

/** Hidden input carrying the CSRF token. */
function csrf_field(): string
{
    $token = (new Core\Session())->csrf_token();

    return '<input type="hidden" name="csrf_token" value="' . esc($token) . '">';
}

/** Current CSRF token. */
function csrf_token(): string
{
    return (new Core\Session())->csrf_token();
}

/** Last submitted value for a field, used to repopulate forms after a redirect. */
function old_value(string $key, mixed $default = '', string $mode = 'post'): mixed
{
    $source = $mode === 'get' ? $_GET : $_POST;

    if (array_key_exists($key, $source)) {
        return $source[$key];
    }

    $old = (new Core\Session())->get('old_input', []);

    return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
}

/** Return "checked" when a checkbox/radio matched the submitted value. */
function old_checked(string $key, string $value, string $default = ''): string
{
    $submitted = $_POST[$key] ?? (new Core\Session())->get('old_input', [])[$key] ?? null;

    if ($submitted !== null) {
        return (string) $submitted === $value ? ' checked ' : '';
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $default === $value) {
        return ' checked ';
    }

    return '';
}

/** Return "selected" for a matching <option>. */
function old_select(string $key, mixed $value, mixed $default = '', string $mode = 'post'): string
{
    $source = $mode === 'get' ? $_GET : $_POST;
    $current = $source[$key] ?? (new Core\Session())->get('old_input', [])[$key] ?? $default;

    return (string) $current === (string) $value ? ' selected ' : '';
}

/** Resolve an uploaded image path, falling back to a placeholder. */
function get_image(mixed $file = '', string $type = 'post'): string
{
    $file = ltrim((string) $file, '/');

    if ($file !== '' && is_file(PUBLIC_PATH . $file)) {
        return url($file);
    }

    return $type === 'user'
        ? assets('images/user.webp')
        : assets('images/no_image.jpg');
}

/** Human readable date, e.g. "7th Nov, 2026". */
function get_date(?string $date): string
{
    $timestamp = $date ? strtotime($date) : false;

    return $timestamp ? date('jS M, Y', $timestamp) : '';
}

/** Pagination state parsed from the query string. */
function get_pagination_vars(): array
{
    $page = max(1, (int) ($_GET['page'] ?? 1));

    return [
        'page'      => $page,
        'prev_page' => max(1, $page - 1),
        'next_page' => $page + 1,
    ];
}

/** Read a segment of the current route, e.g. url_segment('section'). */
function url_segment(string $key): mixed
{
    $segments = explode('/', trim($_GET['url'] ?? '', '/'));

    return match ($key) {
        'page', '0'   => $segments[0] ?? null,
        'section', 'slug', '1' => $segments[1] ?? null,
        'action', '2' => $segments[2] ?? null,
        'id', '3'     => $segments[3] ?? null,
        default       => null,
    };
}

/** Random alphanumeric string, e.g. for tokens or file names. */
function get_random_string_max(int $length = 10): string
{
    $length = max(1, $length);
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $max = strlen($characters) - 1;
    $text = '';

    for ($i = 0; $i < $length; $i++) {
        $text .= $characters[random_int(0, $max)];
    }

    return $text;
}
