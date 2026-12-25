<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\GoogleAuth;
use App\HttpException;
use App\Registration;
use App\RememberMe;
use App\Request;
use App\Response;
use App\View;

final class AuthController
{
    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly RememberMe $rememberMe,
        private readonly Registration $registration,
        private readonly ?GoogleAuth $googleAuth = null
    ) {
    }

    /** @param array<string, string> $params */
    public function showRegister(Request $request, array $params = []): Response
    {
        if ($this->auth->check()) {
            return (new Response())->redirect('/notes');
        }

        $this->registration->clear();

        return (new Response())->html($this->view->render('auth/register', [
            'title' => 'Register',
            'csrfToken' => $this->csrf->token(),
            'errors' => [],
            'old' => ['username' => '', 'email' => ''],
            'googleEnabled' => $this->googleAuth?->isConfigured() ?? false,
            'authUser' => null,
            'flash' => Flash::pull(),
        ], 'layout_auth'));
    }

    /** @param array<string, string> $params */
    public function register(Request $request, array $params = []): Response
    {
        $this->requireCsrf($request);

        $username = (string) $request->input('username', '');
        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');

        $result = $this->registration->start($username, $email, $password, $confirmation);

        if (!$result['ok']) {
            return (new Response())->html($this->view->render('auth/register', [
                'title' => 'Register',
                'csrfToken' => $this->csrf->token(),
                'errors' => $result['errors'],
                'old' => ['username' => trim($username), 'email' => strtolower(trim($email))],
                'googleEnabled' => $this->googleAuth?->isConfigured() ?? false,
                'authUser' => null,
                'flash' => [],
            ], 'layout_auth'), 422);
        }

        Flash::add('success', 'We sent a 6-digit verification code to your email.');

        return (new Response())->redirect('/register/verify');
    }

    /** @param array<string, string> $params */
    public function showLogin(Request $request, array $params = []): Response
    {
        if ($this->auth->check()) {
            return (new Response())->redirect('/notes');
        }

        return (new Response())->html($this->view->render('auth/login', [
            'title' => 'Login',
            'csrfToken' => $this->csrf->token(),
            'errors' => [],
            'old' => ['username' => ''],
            'googleEnabled' => $this->googleAuth?->isConfigured() ?? false,
            'authUser' => null,
            'flash' => Flash::pull(),
        ], 'layout_auth'));
    }

    /** @param array<string, string> $params */
    public function login(Request $request, array $params = []): Response
    {
        $this->requireCsrf($request);

        $username = (string) $request->input('username', '');
        $password = (string) $request->input('password', '');
        $remember = in_array((string) $request->input('remember', ''), ['1', 'on', 'true'], true);

        if (!$this->auth->attempt($username, $password)) {
            return (new Response())->html($this->view->render('auth/login', [
                'title' => 'Login',
                'csrfToken' => $this->csrf->token(),
                'errors' => ['credentials' => ['Invalid username or password.']],
                'old' => ['username' => $username],
                'googleEnabled' => $this->googleAuth?->isConfigured() ?? false,
                'authUser' => null,
                'flash' => [],
            ], 'layout_auth'), 422);
        }

        if ($remember) {
            $userId = $this->auth->id();
            if ($userId !== null) {
                $this->rememberMe->setCookie($this->rememberMe->issue($userId));
            }
        } elseif (isset($_COOKIE[$this->rememberMe->cookieName()])) {
            $existing = $_COOKIE[$this->rememberMe->cookieName()];
            if (is_string($existing)) {
                $this->rememberMe->revoke($existing);
            }
            $this->rememberMe->clearCookie();
        }

        Flash::add('success', 'Logged in.');

        return (new Response())->redirect('/notes');
    }

    /** @param array<string, string> $params */
    public function logout(Request $request, array $params = []): Response
    {
        $this->requireCsrf($request);

        $userId = $this->auth->id();
        $cookie = $_COOKIE[$this->rememberMe->cookieName()] ?? null;

        if ($userId !== null) {
            $this->rememberMe->revokeAllForUser($userId);
        }
        if (is_string($cookie) && $cookie !== '') {
            $this->rememberMe->revoke($cookie);
        }
        $this->rememberMe->clearCookie();
        $this->auth->logout();

        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        Flash::add('success', 'Logged out.');

        return (new Response())->redirect('/login');
    }

    private function requireCsrf(Request $request): void
    {
        if (!$this->csrf->check($request)) {
            throw new HttpException(403, 'Invalid CSRF token');
        }
    }
}
