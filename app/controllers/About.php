<?php

namespace Controller;

defined('BASE_PATH') OR exit('Access Denied!');

/** About page. */
class About extends Controller
{
    public function index(): void
    {
        $this->view('about', ['title' => 'About']);
    }
}
