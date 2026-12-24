<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\ApiController;
use App\Controllers\HomeController;
use App\Csrf;
use App\Database;
use App\Repositories\NoteRepository;
use App\Repositories\UserRepository;
use App\Upload;
use App\Request;
use App\View;

test('home controller renders home page with 200', function (): void {
    $_SESSION = [];
    $controller = new HomeController(
        new View(BASE_PATH . '/templates'),
        new Auth(new UserRepository(Database::pdo())),
        new Csrf()
    );

    $response = $controller->index(new Request('GET', '/'));

    assertSame(200, $response->getStatus());
    assertSame('text/html; charset=UTF-8', $response->getHeader('Content-Type'));
    assertContains('Notes App', $response->getBody());
});

test('api health controller returns ok json', function (): void {
    $_SESSION = [];
    $pdo = Database::pdo();
    $controller = new ApiController(
        new Auth(new UserRepository($pdo)),
        new Csrf(),
        new NoteRepository($pdo),
        new Upload()
    );

    $response = $controller->health(new Request('GET', '/api/health'));

    assertSame(200, $response->getStatus());
    assertSame('application/json; charset=UTF-8', $response->getHeader('Content-Type'));
    assertSame('{"status":"ok"}', $response->getBody());
});
