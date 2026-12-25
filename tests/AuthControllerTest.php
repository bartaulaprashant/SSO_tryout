<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\AuthController;
use App\Csrf;
use App\Database;
use App\HttpException;
use App\RememberMe;
use App\Repositories\RememberTokenRepository;
use App\Repositories\UserRepository;
use App\Request;
use App\Registration;
use App\View;

function testAuthController(): array
{
    $_SESSION = [];
    $_COOKIE = [];
    $pdo = Database::pdo();
    $view = new View(BASE_PATH . '/templates');
    $auth = new Auth(new UserRepository($pdo));
    $csrf = new Csrf();
    $tokens = new RememberTokenRepository($pdo);
    $rememberMe = new RememberMe($tokens);
    $mailer = new FakeMailer();
    $registration = makeTestRegistration($mailer);
    $controller = new AuthController($view, $auth, $csrf, $rememberMe, $registration);

    return [$controller, $auth, $csrf, $tokens, $rememberMe, $view, $registration, $mailer];
}

function formRequest(string $path, array $data): Request
{
    return new Request('POST', $path, [], http_build_query($data), [], [
        'content-type' => 'application/x-www-form-urlencoded',
    ]);
}

test('registration POST without csrf token is rejected with 403', function (): void {
    [$controller] = testAuthController();

    $request = formRequest('/register', [
        'username' => 'csrf_user',
        'email' => 'csrf_user@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $e = assertThrows(fn () => $controller->register($request), HttpException::class);
    assertSame(403, $e->status);
});

test('login POST without csrf token is rejected with 403', function (): void {
    [$controller] = testAuthController();

    $request = formRequest('/login', ['username' => 'a', 'password' => 'b']);

    $e = assertThrows(fn () => $controller->login($request), HttpException::class);
    assertSame(403, $e->status);
});

test('registration rejects invalid input and renders errors with 422', function (): void {
    [$controller, $auth, $csrf, , , , , $mailer] = testAuthController();
    $token = $csrf->token();

    $request = formRequest('/register', [
        '_csrf' => $token,
        'username' => 'x',
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response = $controller->register($request);

    assertSame(422, $response->getStatus());
    assertContains('Username must be at least 3 characters.', $response->getBody());
    assertContains('Password must be at least 8 characters.', $response->getBody());
    assertContains('Email must be a valid email address.', $response->getBody());
    assertContains('not-an-email', $response->getBody());
    assertFalse($auth->check());
    assertSame([], $mailer->sent);
});

test('registration with valid input starts pending verification and redirects to verify', function (): void {
    [$controller, , $csrf, , , , $registration, $mailer] = testAuthController();
    $token = $csrf->token();

    $request = formRequest('/register', [
        '_csrf' => $token,
        'username' => 'grace',
        'email' => 'Grace@Example.Test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response = $controller->register($request);

    assertSame(302, $response->getStatus());
    assertSame('/register/verify', $response->getHeader('Location'));
    assertTrue($registration->hasPending());
    assertSame('grace@example.test', $registration->pendingEmail());
    assertNull((new UserRepository(Database::pdo()))->findByUsername('grace'));
    assertSame(1, count($mailer->sent));
    assertSame('grace@example.test', $mailer->sent[0]['to_email']);
    assertNotNull($mailer->lastCode());
});

test('registration rejects duplicate username with 422', function (): void {
    [$controller, $auth, $csrf] = testAuthController();
    createVerifiedTestUser('heidi', 'password123', 'heidi@example.test');
    $token = $csrf->token();

    $response = $controller->register(formRequest('/register', [
        '_csrf' => $token,
        'username' => 'heidi',
        'email' => 'other-heidi@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]));

    assertSame(422, $response->getStatus());
    assertContains('Username is already taken.', $response->getBody());
    assertFalse($auth->check());
});

test('login with valid credentials logs in and redirects home', function (): void {
    [$controller, $auth, $csrf] = testAuthController();
    createVerifiedTestUser('ivan');
    $token = $csrf->token();

    $response = $controller->login(formRequest('/login', [
        '_csrf' => $token,
        'username' => 'ivan',
        'password' => 'password123',
    ]));

    assertSame(302, $response->getStatus());
    assertSame('/notes', $response->getHeader('Location'));
    assertTrue($auth->check());
    assertSame('ivan', $auth->user()['username']);
});

test('login with email address works', function (): void {
    [$controller, $auth, $csrf] = testAuthController();
    createVerifiedTestUser('ivan_email', 'password123', 'ivan.email@example.test');
    $token = $csrf->token();

    $response = $controller->login(formRequest('/login', [
        '_csrf' => $token,
        'username' => 'IVAN.EMAIL@EXAMPLE.TEST',
        'password' => 'password123',
    ]));

    assertSame(302, $response->getStatus());
    assertSame('/notes', $response->getHeader('Location'));
    assertSame('ivan_email', $auth->user()['username']);
});

test('login with wrong credentials renders error with 422', function (): void {
    [$controller, $auth, $csrf] = testAuthController();
    createVerifiedTestUser('judy');
    $token = $csrf->token();

    $response = $controller->login(formRequest('/login', [
        '_csrf' => $token,
        'username' => 'judy',
        'password' => 'wrong-password',
    ]));

    assertSame(422, $response->getStatus());
    assertContains('Invalid username or password.', $response->getBody());
    assertFalse($auth->check());
});

test('login with remember checkbox issues and stores remember token', function (): void {
    [$controller, $auth, $csrf, $tokens] = testAuthController();
    $userId = createVerifiedTestUser('ken');
    $token = $csrf->token();

    $response = $controller->login(formRequest('/login', [
        '_csrf' => $token,
        'username' => 'ken',
        'password' => 'password123',
        'remember' => '1',
    ]));

    assertSame(302, $response->getStatus());
    $rows = Database::pdo()
        ->query('SELECT count(*) FROM remember_tokens WHERE user_id = ' . $userId)
        ->fetchColumn();
    assertSame(1, (int) $rows);
});

test('logout requires csrf token', function (): void {
    [$controller] = testAuthController();

    $e = assertThrows(fn () => $controller->logout(new Request('POST', '/logout')), HttpException::class);
    assertSame(403, $e->status);
});

test('logout clears auth state and revokes remember token', function (): void {
    [$controller, $auth, $csrf, $tokens, $rememberMe] = testAuthController();
    $userId = createVerifiedTestUser('mallory');
    assertTrue($auth->attempt('mallory', 'password123'));
    $cookie = $rememberMe->issue($userId);
    $selector = explode(':', $cookie)[0];
    $_COOKIE[$rememberMe->cookieName()] = $cookie;
    $token = $csrf->token();

    $response = $controller->logout(formRequest('/logout', ['_csrf' => $token]));

    assertSame(302, $response->getStatus());
    assertSame('/login', $response->getHeader('Location'));
    assertFalse($auth->check());
    assertNull($tokens->findBySelector($selector));
    assertFalse(isset($_COOKIE[$rememberMe->cookieName()]));
});

test('register and login pages render forms with csrf token', function (): void {
    [$controller, , $csrf] = testAuthController();

    $register = $controller->showRegister(new Request('GET', '/register'));
    assertSame(200, $register->getStatus());
    assertContains('name="_csrf"', $register->getBody());
    assertContains($csrf->token(), $register->getBody());
    assertContains('name="email"', $register->getBody());

    $login = $controller->showLogin(new Request('GET', '/login'));
    assertSame(200, $login->getStatus());
    assertContains('name="remember"', $login->getBody());
    assertContains('Username or email', $login->getBody());
    assertContains('/forgot-password', $login->getBody());
});
