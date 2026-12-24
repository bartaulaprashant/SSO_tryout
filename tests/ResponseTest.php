<?php

declare(strict_types=1);

use App\Response;

test('response html sets status content type and body', function (): void {
    $response = (new Response())->html('<h1>Hi</h1>');

    assertSame(200, $response->getStatus());
    assertSame('<h1>Hi</h1>', $response->getBody());
    assertSame('text/html; charset=UTF-8', $response->getHeader('Content-Type'));
    assertSame('text/html; charset=UTF-8', $response->getHeader('content-type'));
});

test('response json encodes data and sets content type', function (): void {
    $response = (new Response())->json(['status' => 'ok', 'count' => 2]);

    assertSame(200, $response->getStatus());
    assertSame('{"status":"ok","count":2}', $response->getBody());
    assertSame('application/json; charset=UTF-8', $response->getHeader('Content-Type'));
});

test('response json accepts status code', function (): void {
    $response = (new Response())->json(['error' => 'bad'], 422);

    assertSame(422, $response->getStatus());
    assertContains('"error":"bad"', $response->getBody());
});

test('response redirect sets location and status', function (): void {
    $response = (new Response())->redirect('/login');

    assertSame(302, $response->getStatus());
    assertSame('/login', $response->getHeader('Location'));
    assertSame('', $response->getBody());

    $response->redirect('/notes', 303);
    assertSame(303, $response->getStatus());
    assertSame('/notes', $response->getHeader('Location'));
});

test('response helpers chain status and custom headers', function (): void {
    $response = (new Response())
        ->html('created', 201)
        ->status(202)
        ->header('X-Test', 'yes');

    assertSame(202, $response->getStatus());
    assertSame('created', $response->getBody());
    assertSame('yes', $response->getHeader('x-test'));
    assertTrue(array_key_exists('x-test', $response->headers()));
});

test('response file sets download headers and content', function (): void {
    $response = (new Response())->file('file-bytes', 'text/plain', 'note.txt');

    assertSame(200, $response->getStatus());
    assertSame('file-bytes', $response->getBody());
    assertSame('text/plain', $response->getHeader('Content-Type'));
    assertContains('filename="note.txt"', (string) $response->getHeader('Content-Disposition'));
    assertSame('nosniff', $response->getHeader('X-Content-Type-Options'));
    assertSame('10', $response->getHeader('Content-Length'));
});
