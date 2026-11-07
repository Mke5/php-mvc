<?php

namespace Controller;

defined('BASE_PATH') OR exit('Access Denied!');

/** Not-found controller. */
class _404 extends Controller
{
    public function index(): void
    {
        http_response_code(404);

        $this->view('404', ['title' => 'Page not found']);
    }
}
