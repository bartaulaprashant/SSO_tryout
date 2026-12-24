<?php

declare(strict_types=1);

use App\HttpException;
use App\Request;
use App\Router;

test('router matches static path', function (): void {
    $router = new Router();
    $handler = static fn (): string => 'home';
    $router->get('/', $handler);

    $match = $router->match(new Request('GET', '/'));

    assertSame($handler, $match['handler']);
    assertSame([], $match['params']);
});

test('router matches path with parameter and extracts params', function (): void {
    $router = new Router();
    $handler = static fn (): string => 'note';
    $router->get('/notes/{id}', $handler);

    $match = $router->match(new Request('GET', '/notes/42'));

    assertSame($handler, $match['handler']);
    assertSame(['id' => '42'], $match['params']);
});

test('router distinguishes methods on the same path', function (): void {
    $router = new Router();
    $getHandler = static fn (): string => 'get';
    $postHandler = static fn (): string => 'post';
    $router->get('/notes', $getHandler);
    $router->post('/notes', $postHandler);

    assertSame($getHandler, $router->match(new Request('GET', '/notes'))['handler']);
    assertSame($postHandler, $router->match(new Request('POST', '/notes'))['handler']);
});

test('router throws 404 for unknown path', function (): void {
    $router = new Router();
    $router->get('/', static fn (): string => 'home');

    $e = assertThrows(fn () => $router->match(new Request('GET', '/missing')), HttpException::class);

    assertSame(404, $e->status);
});

test('router throws 405 for wrong method', function (): void {
    $router = new Router();
    $router->get('/', static fn (): string => 'home');

    $e = assertThrows(fn () => $router->match(new Request('POST', '/')), HttpException::class);

    assertSame(405, $e->status);
});

test('router supports put and delete methods', function (): void {
    $router = new Router();
    $put = static fn (): string => 'update';
    $delete = static fn (): string => 'delete';
    $router->put('/notes/{id}', $put);
    $router->delete('/notes/{id}', $delete);

    assertSame($put, $router->match(new Request('PUT', '/notes/1'))['handler']);
    assertSame($delete, $router->match(new Request('DELETE', '/notes/1'))['handler']);
});

test('router does not match parameter across slash', function (): void {
    $router = new Router();
    $router->get('/notes/{id}', static fn (): string => 'note');

    assertThrows(fn () => $router->match(new Request('GET', '/notes/1/edit')), HttpException::class);
});
