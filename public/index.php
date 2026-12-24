<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\GoogleAuthController;
use App\Controllers\HomeController;
use App\Controllers\NoteController;
use App\CurlHttpClient;
use App\Csrf;
use App\Database;
use App\GoogleAuth;
use App\HttpException;
use App\RememberMe;
use App\Repositories\NoteRepository;
use App\Repositories\RememberTokenRepository;
use App\Repositories\UserRepository;
use App\Request;
use App\Response;
use App\Router;
use App\Upload;
use App\View;

require __DIR__ . '/../src/bootstrap.php';

$pdo = Database::pdo();
$view = new View(BASE_PATH . '/templates');
$users = new UserRepository($pdo);
$auth = new Auth($users);
$csrf = new Csrf();
$rememberMe = new RememberMe(new RememberTokenRepository($pdo));
$googleAuth = new GoogleAuth($users, $auth, new CurlHttpClient());

if (!$auth->check()) {
    $cookie = $_COOKIE[$rememberMe->cookieName()] ?? null;
    if (is_string($cookie) && $cookie !== '') {
        $remembered = $rememberMe->validate($cookie);
        if ($remembered !== null && $auth->loginById($remembered['user_id'])) {
            $rememberMe->setCookie($remembered['cookie']);
        } else {
            $rememberMe->clearCookie();
        }
    }
}

$home = new HomeController($view, $auth, $csrf);
$authController = new AuthController($view, $auth, $csrf, $rememberMe, $googleAuth);
$googleController = new GoogleAuthController($googleAuth, $csrf);
$upload = new Upload();
$noteController = new NoteController($view, $auth, $csrf, new NoteRepository($pdo), $upload);
$api = new ApiController($auth, $csrf, new NoteRepository($pdo), $upload);

$router = new Router();
$router->get('/', [$home, 'index']);
$router->get('/register', [$authController, 'showRegister']);
$router->post('/register', [$authController, 'register']);
$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->post('/logout', [$authController, 'logout']);
$router->post('/auth/google', [$googleController, 'start']);
$router->get('/auth/google/callback', [$googleController, 'callback']);
$router->get('/notes', [$noteController, 'index']);
$router->get('/notes/create', [$noteController, 'showCreate']);
$router->post('/notes/create', [$noteController, 'store']);
$router->get('/notes/{id}', [$noteController, 'show']);
$router->get('/notes/{id}/edit', [$noteController, 'edit']);
$router->post('/notes/{id}/edit', [$noteController, 'update']);
$router->post('/notes/{id}/delete', [$noteController, 'destroy']);
$router->get('/notes/{id}/attachment', [$noteController, 'attachment']);
$router->get('/api/health', [$api, 'health']);
$router->get('/api/csrf', [$api, 'csrf']);
$router->get('/api/notes', [$api, 'index']);
$router->post('/api/notes', [$api, 'store']);
$router->get('/api/notes/{id}', [$api, 'show']);
$router->put('/api/notes/{id}', [$api, 'update']);
$router->delete('/api/notes/{id}', [$api, 'destroy']);

$request = Request::fromGlobals();

try {
    $match = $router->match($request);
    $response = ($match['handler'])($request, $match['params']);

    if (!$response instanceof Response) {
        throw new RuntimeException('Route handler must return a Response');
    }
} catch (HttpException $e) {
    if (str_starts_with($request->path(), '/api/')) {
        $code = match ($e->status) {
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            422 => 'validation_failed',
            default => 'http_error',
        };
        $response = (new Response())->json([
            'error' => ['code' => $code, 'message' => $e->getMessage()],
        ], $e->status);
    } else {
        $template = match ($e->status) {
            403 => 'errors/403',
            404 => 'errors/404',
            405 => 'errors/405',
            default => 'errors/500',
        };
        $response = (new Response())->html(
            $view->render($template, [
                'title' => $e->status . ' ' . $e->getMessage(),
                'message' => $e->getMessage(),
                'authUser' => $auth->user(),
                'csrfToken' => $csrf->token(),
            ]),
            $e->status
        );
    }
} catch (Throwable $e) {
    error_log((string) $e);
    if (str_starts_with($request->path(), '/api/')) {
        $response = (new Response())->json([
            'error' => ['code' => 'server_error', 'message' => 'Internal Server Error'],
        ], 500);
    } else {
        $response = (new Response())->html(
            $view->render('errors/500', [
                'title' => '500 Internal Server Error',
                'message' => 'Internal Server Error',
                'authUser' => null,
                'csrfToken' => '',
            ]),
            500
        );
    }
}

$response->send();
