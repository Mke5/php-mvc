<?php

namespace Controller;

use App\Models\User;
use Core\Session;
use Throwable;

defined('BASE_PATH') OR exit('Access Denied!');

/** Registration form and new-account creation. */
class Signup extends Controller
{
    public function index(): void
    {
        if ((new Session())->is_logged_in()) {
            $this->redirect('home');
        }

        $this->view('signup', ['title' => 'Create an account']);
    }

    public function store(): void
    {
        $this->requirePost();
        $this->validateCsrf();

        $session = new Session();
        $user = new User();

        if (!$user->validateRegistration($_POST)) {
            $session->set('old_input', [
                'fname' => (string) ($_POST['fname'] ?? ''),
                'lname' => (string) ($_POST['lname'] ?? ''),
                'email' => (string) ($_POST['email'] ?? ''),
            ]);

            flash('error', implode(' ', $user->errors));
            $this->redirect('signup');
        }

        try {
            $user->register($_POST, $_FILES['image'] ?? null);
        } catch (Throwable $e) {
            error_log('Registration failed: ' . $e->getMessage());
            $session->set('old_input', [
                'fname' => (string) ($_POST['fname'] ?? ''),
                'lname' => (string) ($_POST['lname'] ?? ''),
                'email' => (string) ($_POST['email'] ?? ''),
            ]);

            flash('error', DEBUG ? $e->getMessage() : 'Your account could not be created.');
            $this->redirect('signup');
        }

        $session->set('old_input', []);
        flash('success', 'Account created. You can sign in now.');

        $this->redirect('signin');
    }
}
