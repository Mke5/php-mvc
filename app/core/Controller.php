<?php

/**
 * Base controller shared by every application controller.
 */

namespace Controller;

defined('BASE_PATH') OR exit('Access Denied!');

class Controller
{
    /**
     * Render a view.
     *
     * The view file is app/views/{$name}.view.php. When $layout is given the
     * view is rendered into a layout from app/views/layouts/ using the
     * $content variable; pass null to render the view on its own.
     */
    protected function view(string $name, array $data = [], ?string $layout = 'main'): void
    {
        $filename = APP_PATH . 'views/' . $name . '.view.php';

        if (!is_file($filename)) {
            error_log("View not found: {$filename}");
            $this->notFound();
        }

        $data['title'] ??= APP_NAME;

        // Render the view in isolation so it cannot leak variables.
        $content = (static function () use ($filename, $data): string {
            extract($data, EXTR_SKIP);
            ob_start();
            require $filename;

            return (string) ob_get_clean();
        })();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = APP_PATH . 'views/layouts/' . $layout . '.view.php';

        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }

        extract($data, EXTR_SKIP);
        require $layoutFile;
    }

    /** Instantiate a model from app/models, or null when it does not exist. */
    protected function loadModel(string $model): ?object
    {
        $class = 'App\\Models\\' . $model;

        if (!class_exists($class)) {
            error_log("Model not found: {$class}");
            return null;
        }

        return new $class();
    }

    /** Send a JSON response and stop. */
    protected function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Render the 404 page and stop. */
    protected function notFound(): never
    {
        http_response_code(404);
        $this->view('404', ['title' => 'Page not found'], 'main');
        exit;
    }

    /** Redirect within the application and stop. */
    protected function redirect(string $path = ''): never
    {
        redirect($path);
    }

    /** Reject anything but a POST request. */
    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->notFound();
        }
    }

    /** Abort the request when the submitted CSRF token is not valid. */
    protected function validateCsrf(): void
    {
        if (!(new \Core\Session())->validate_csrf($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            $this->view('errors/419', ['title' => 'Session expired'], 'main');
            exit;
        }
    }
}
