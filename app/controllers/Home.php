<?php

namespace Controller;

use Core\Session;

defined('BASE_PATH') OR exit('Access Denied!');

/** Landing page. */
class Home extends Controller
{
    public function index(): void
    {
        $session = new Session();

        $this->view('home', [
            'title'    => APP_NAME,
            'loggedIn' => $session->is_logged_in(),
            'user'     => $session->user(),
        ]);
    }
}
