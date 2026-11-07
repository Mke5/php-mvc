<?php

namespace Controller;

use App\Models\User;
use Core\Session;

defined('BASE_PATH') OR exit('Access Denied!');

/** Sign-in form and authentication. */
class Signin extends Controller
{
    public function index(): void
    {
        if ((new Session())->is_logged_in()) {
            $this->redirect('home');
        }

        $this->view('signin', ['title' => 'Sign in']);
    }

    public function authenticate(): void
    {
        $this->requirePost();
        $this->validateCsrf();

        $session = new Session();
        $user = new User();

        if (!$user->validateLogin($_POST)) {
            $session->set('old_input', ['email' => (string) ($_POST['email'] ?? '')]);
            flash('error', implode(' ', $user->errors));
            $this->redirect('signin');
        }

        $email = strtolower(trim((string) $_POST['email']));
        $authenticated = $user->login($email, (string) $_POST['password']);

        if ($authenticated === null) {
            $session->set('old_input', ['email' => $email]);
            flash('error', 'Those credentials do not match our records.');
            $this->redirect('signin');
        }

        $session->auth([
            'id'    => $authenticated->id,
            'email' => $authenticated->email,
            'name'  => trim($authenticated->fname . ' ' . $authenticated->lname),
            'role'  => $authenticated->role,
        ]);

        $session->set('old_input', []);
        flash('success', 'Welcome back!');

        $this->redirect('home');
    }
}
