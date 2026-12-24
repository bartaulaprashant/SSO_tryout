<?php

declare(strict_types=1);

use App\Request;

test('request parses method path and query', function (): void {
    $request = new Request('GET', '/notes/42?ignored=1', ['q' => 'php', 'page' => '2']);

    assertSame('GET', $request->method());
    assertSame('/notes/42', $request->path());
    assertSame('php', $request->query('q'));
    assertSame('2', $request->query('page'));
    assertSame('fallback', $request->query('missing', 'fallback'));
    assertSame(['q' => 'php', 'page' => '2'], $request->queryAll());
});

test('request normalizes empty and trailing slash paths', function (): void {
    assertSame('/', (new Request('GET', ''))->path());
    assertSame('/', (new Request('GET', '/'))->path());
    assertSame('/notes', (new Request('GET', 'notes/'))->path());
});

test('request parses form body input', function (): void {
    $request = new Request('POST', '/notes', [], 'title=Hello&body=World+notes', [], [
        'content-type' => 'application/x-www-form-urlencoded',
    ]);

    assertSame('Hello', $request->input('title'));
    assertSame('World notes', $request->input('body'));
    assertSame('none', $request->input('missing', 'none'));
});

test('request parses json body input', function (): void {
    $request = new Request('POST', '/api/notes', [], '{"title":"API note","body":"text"}', [], [
        'Content-Type' => 'application/json',
    ]);

    assertTrue($request->isJson());
    assertSame('API note', $request->input('title'));
    assertSame('text', $request->input('body'));
    assertSame(['title' => 'API note', 'body' => 'text'], $request->inputAll());
});

test('request handles invalid json body as empty input', function (): void {
    $request = new Request('POST', '/api/notes', [], '{not json', [], [
        'content-type' => 'application/json',
    ]);

    assertSame([], $request->inputAll());
    assertNull($request->input('title'));
});

test('request reads headers and files case-insensitively', function (): void {
    $files = ['attachment' => ['name' => 'a.txt']];
    $request = new Request('POST', '/notes', [], '', $files, [
        'x-csrf-token' => 'token123',
        'accept' => 'application/json',
    ]);

    assertSame('token123', $request->header('X-CSRF-Token'));
    assertSame('application/json', $request->header('ACCEPT'));
    assertSame('default', $request->header('x-missing', 'default'));
    assertNull($request->header('x-missing'));
    assertSame($files['attachment'], $request->file('attachment'));
    assertNull($request->file('missing'));
});

test('request fromGlobals reads superglobals', function (): void {
    $oldServer = $_SERVER;
    $oldGet = $_GET;

    try {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/notes?q=test';
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'abc';
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_GET = ['q' => 'test'];

        $request = Request::fromGlobals();

        assertSame('POST', $request->method());
        assertSame('/notes', $request->path());
        assertSame('test', $request->query('q'));
        assertSame('abc', $request->header('x-csrf-token'));
        assertSame('application/json', $request->header('content-type'));
    } finally {
        $_SERVER = $oldServer;
        $_GET = $oldGet;
    }
});

test('request fromGlobals reads multipart post fields', function (): void {
    $oldServer = $_SERVER;
    $oldPost = $_POST;
    $oldFiles = $_FILES;

    try {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/notes/create';
        $_SERVER['CONTENT_TYPE'] = 'multipart/form-data; boundary=xyz';
        $_POST = ['_csrf' => 'multipart-token', 'title' => 'Multipart title'];
        $_FILES = ['attachment' => ['name' => 'a.txt', 'error' => UPLOAD_ERR_OK, 'tmp_name' => '/tmp/a', 'size' => 1]];

        $request = Request::fromGlobals();

        assertSame('POST', $request->method());
        assertSame('/notes/create', $request->path());
        assertSame('multipart-token', $request->input('_csrf'));
        assertSame('Multipart title', $request->input('title'));
        assertSame('a.txt', $request->file('attachment')['name']);
    } finally {
        $_SERVER = $oldServer;
        $_POST = $oldPost;
        $_FILES = $oldFiles;
    }
});
