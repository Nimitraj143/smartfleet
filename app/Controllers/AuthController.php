<?php
namespace App\Controllers;

use App\Core\{Auth, Request, Response, Validator, View};
use App\Models\User;

final class AuthController
{
    public function showLogin(Request $r, array $p): void
    {
        if (Auth::user()) Response::redirect('/');
        View::render('auth/login', ['title' => 'Login', 'errors' => [], 'old' => []]);
    }

    public function login(Request $r, array $p): void
    {
        Auth::start();
        $in = $r->input();
        $errors = Validator::check($in, ['email' => 'required|email', 'password' => 'required']);

        // Simple brute-force protection: 5 failed tries -> 60 second lock
        if (($_SESSION['lock_until'] ?? 0) > time()) {
            $errors['email'] = 'Too many attempts. Try again in a minute.';
        }

        if (!$errors) {
            $user = User::findByEmail((string)$in['email']);
            if ($user && password_verify((string)$in['password'], $user['password_hash'])) {
                unset($_SESSION['fails'], $_SESSION['lock_until']);
                Auth::login($user, !empty($in['remember']));
                Response::redirect('/');
            }
            $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
            if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
            $errors['email'] = 'Invalid email or password.';
        }
        http_response_code(422);
        View::render('auth/login', ['title' => 'Login', 'errors' => $errors, 'old' => ['email' => (string)($in['email'] ?? '')]]);
    }

    public function logout(Request $r, array $p): void
    {
        Auth::logout();
        Response::redirect('/login');
    }
}
