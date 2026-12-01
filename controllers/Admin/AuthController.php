<?php
/**
 * Admin authentication (login form, login submit, logout).
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\Controller;
use Core\Validator;

final class AuthController extends Controller
{
    public function showLogin(): string
    {
        if (auth()->check()) {
            return app()->redirect('/admin');
        }
        return $this->renderLogin([], '', 200);
    }

    public function login(): string
    {
        if (auth()->check()) {
            return app()->redirect('/admin');
        }

        $request = app()->request();
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $remember = (bool) $request->input('remember', false);

        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => 'required|email',
            'password' => 'required|min:6',
        ], ['email' => 'Email address', 'password' => 'Password']);

        if ($validator->fails()) {
            return $this->renderLogin(['email' => $email], $validator->firstError() ?? 'Invalid credentials.', 422);
        }

        $result = app()->auth()->attempt($email, $password, $remember);
        if (is_string($result)) {
            app()->audit()->record('auth.login_failed', 'user', null, ['email' => $email]);
            return $this->renderLogin(['email' => $email], $result, 401);
        }

        app()->audit()->record('auth.login', 'user', (int) $result['id']);

        if (app()->auth()->requiresPasswordChange()) {
            flash('warning', 'For security, please choose a new password before continuing.');
            return app()->redirect('/admin/profile/password');
        }

        $intended = (string) ($_SESSION['_intended'] ?? '');
        unset($_SESSION['_intended']);
        if ($intended !== '' && str_starts_with($intended, '/admin')) {
            return app()->redirect($intended, 302, true);
        }
        return app()->redirect('/admin');
    }

    public function logout(): string
    {
        $userId = auth()->id();
        app()->auth()->logout();
        if ($userId > 0) {
            app()->audit()->record('auth.logout', 'user', $userId);
        }
        flash('success', 'You have been signed out.');
        return app()->redirect('/admin/login');
    }

    private function renderLogin(array $old, string $error, int $status): string
    {
        http_response_code($status);
        $errorBag = [];
        if ($error !== '') {
            $errorBag[] = $error;
        }
        $content = $this->view('admin/auth/login', ['old' => $old, 'errors' => $errorBag]);
        return $this->view('admin/layouts/auth', ['content' => $content, 'title' => 'Admin sign in']);
    }
}
