<?php

/**
 * Front controller: maps a URL to a controller, method and parameters.
 *
 *   /                      -> Controller\Home::index()
 *   /about                 -> Controller\About::index()
 *   /signin/authenticate   -> Controller\Signin::authenticate()
 *   /post/show/12          -> Controller\Post::show('12')
 */

defined('BASE_PATH') OR exit('Access Denied!');

class App
{
    private string $controller = 'Home';
    private string $method = 'index';

    /** @var array<int, string> */
    protected array $params = [];

    public function __construct()
    {
        $this->params = $this->splitUrl();
    }

    /**
     * Split the requested URL into sanitized segments.
     *
     * @return array<int, string>
     */
    private function splitUrl(): array
    {
        $url = (string) ($_GET['url'] ?? '');
        $url = trim($url, '/');

        if ($url === '') {
            return [];
        }

        $segments = explode('/', $url);

        return array_values(array_filter(
            array_map(static fn (string $segment): string => trim(urldecode($segment)), $segments),
            static fn (string $segment): bool => $segment !== ''
        ));
    }

    /** Resolve the URL and run the matching controller method. */
    public function loadController(): void
    {
        $segments = $this->params;

        $controllerName = $this->resolveController($segments[0] ?? '');
        $method = $this->resolveMethod($controllerName, $segments[1] ?? null);

        if ($method === null) {
            $this->dispatchNotFound();

            return;
        }

        $class = 'Controller\\' . $controllerName;

        if (!class_exists($class)) {
            $this->dispatchNotFound();

            return;
        }

        $controller = new $class();
        $params = array_slice($segments, 2);

        call_user_func_array([$controller, $method], $params);
    }

    /** Map a URL segment such as "user-profile" to "UserProfile". */
    private function resolveController(string $segment): string
    {
        if ($segment === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $segment)) {
            return 'Home';
        }

        $name = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', strtolower($segment))));

        return is_file(APP_PATH . 'controllers/' . $name . '.php') ? $name : '_404';
    }

    /** Return a callable public method name, or null when it does not exist. */
    private function resolveMethod(string $controllerName, ?string $segment): ?string
    {
        if ($controllerName === '_404') {
            return 'index';
        }

        if ($segment === null) {
            return 'index';
        }

        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $segment)) {
            return null;
        }

        $class = 'Controller\\' . $controllerName;

        if (!class_exists($class)) {
            return null;
        }

        // get_class_methods() only returns methods this scope can call, so it
        // already excludes private/protected and magic methods.
        // Case-insensitive match so /signin/authenticate reaches authenticate().
        foreach (get_class_methods($class) as $method) {
            if (strcasecmp($method, $segment) === 0) {
                return $method;
            }
        }

        return null;
    }

    /** Render the 404 controller. */
    private function dispatchNotFound(): void
    {
        http_response_code(404);

        $class = 'Controller\\_404';

        if (class_exists($class)) {
            (new $class())->index();

            return;
        }

        echo 'Page not found';
    }
}
