<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\HttpException;
use App\PasswordReset;
use App\Request;
use App\Response;
use App\Validator;
use App\View;

final class PasswordResetController
{
    public function __construct(
        private readonly View $view,
        private readonly PasswordReset $passwordReset,
        private readonly Auth $auth,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string, string> $params */
    public function showForgot(Request $request, array $params = []): Response
    {
        if ($this->auth->check()) {
            return (new Response())->redirect('/notes');
        }

        $email = strtolower(trim((string) $request->query('email', '')));

        return (new Response())->html($this->view->render('auth/forgot-password', [
            'title' => 'Forgot password',
            'csrfToken' => $this->csrf->token(),
            'errors' => [],
            'old' => ['email' => $email],
            'authUser' => null,
            'flash' => Flash::pull(),
        ], 'layout_auth'));
    }

    /** @param array<string, string> $params */
    public function forgot(Request $request, array $params = []): Response
    {
        $this->requireCsrf($request);

        $email = strtolower(trim((string) $request->input('email', '')));
        $validator = new Validator(['email' => $email]);
        $validator->required('email', 'Email')->email('email', 'Email');
        $errors = $validator->errors();

        if ($errors !== []) {
            return (new Response())->html($this->view->render('auth/forgot-password', [
                'title' => 'Forgot password',
                'csrfToken' => $this->csrf->token(),
                'errors' => $errors,
                'old' => ['email' => $email],
                'authUser' => null,
                'flash' => [],
            ], 'layout_auth'), 422);
        }

        $this->passwordReset->request($email);
        Flash::add('info', 'If that email is registered, a password reset code has been sent.');

        return (new Response())->redirect('/reset-password?email=' . rawurlencode($email));
    }

    /** @param array<string, string> $params */
    public function showReset(Request $request, array $params = []): Response
    {
        if ($this->auth->check()) {
            return (new Response())->redirect('/notes');
        }

        $email = strtolower(trim((string) $request->query('email', '')));

        return (new Response())->html($this->view->render('auth/reset-password', [
            'title' => 'Reset password',
            'csrfToken' => $this->csrf->token(),
            'errors' => [],
            'old' => ['email' => $email],
            'authUser' => null,
            'flash' => Flash::pull(),
        ], 'layout_auth'));
    }

    /** @param array<string, string> $params */
    public function reset(Request $request, array $params = []): Response
    {
        $this->requireCsrf($request);

        $email = strtolower(trim((string) $request->input('email', '')));
        $code = (string) $request->input('code', '');
        $password = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        $result = $this->passwordReset->reset($email, $code, $password, $confirmation);

        if (!$result['ok']) {
            return (new Response())->html($this->view->render('auth/reset-password', [
                'title' => 'Reset password',
                'csrfToken' => $this->csrf->token(),
                'errors' => $result['errors'],
                'old' => ['email' => $email],
                'authUser' => null,
                'flash' => [],
            ], 'layout_auth'), 422);
        }

        $this->auth->logout();
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        Flash::add('success', 'Password reset. Please log in.');

        return (new Response())->redirect('/login');
    }

    private function requireCsrf(Request $request): void
    {
        if (!$this->csrf->check($request)) {
            throw new HttpException(403, 'Invalid CSRF token');
        }
    }
}
