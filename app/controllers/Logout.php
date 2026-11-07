<?php

namespace Controller;

use Core\Session;

defined('BASE_PATH') OR exit('Access Denied!');

/** Ends the current session. */
class Logout extends Controller
{
    public function index(): void
    {
        $this->requirePost();
        $this->validateCsrf();

        (new Session())->logout();

        redirect('home');
    }
}
