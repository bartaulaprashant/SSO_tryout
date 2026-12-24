<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\NoteController;
use App\Csrf;
use App\Database;
use App\HttpException;
use App\Repositories\NoteRepository;
use App\Repositories\UserRepository;
use App\Request;
use App\Upload;
use App\View;

function testNoteControllerSetup(): array
{
    $_SESSION = [];
    $_COOKIE = [];
    $pdo = Database::pdo();
    $view = new View(BASE_PATH . '/templates');
    $auth = new Auth(new UserRepository($pdo));
    $csrf = new Csrf();
    $notes = new NoteRepository($pdo);
    $controller = new NoteController($view, $auth, $csrf, $notes, new Upload());

    return [$controller, $auth, $csrf, $notes, $view];
}

function noteFormRequest(string $path, array $data): Request
{
    return new Request('POST', $path, [], http_build_query($data), [], [
        'content-type' => 'application/x-www-form-urlencoded',
    ]);
}

function noteLoginUser(Auth $auth, string $username): int
{
    $result = $auth->register($username, 'password123', 'password123');
    assertTrue($result['ok'], 'register failed: ' . json_encode($result['errors']));
    assertTrue($auth->attempt($username, 'password123'));

    return (int) $result['user_id'];
}

test('notes routes redirect unauthenticated users to login', function (): void {
    [$controller] = testNoteControllerSetup();

    foreach ([
        ['index', []],
        ['showCreate', []],
        ['store', []],
        ['show', ['id' => '1']],
        ['edit', ['id' => '1']],
        ['update', ['id' => '1']],
        ['destroy', ['id' => '1']],
    ] as [$method, $params]) {
        $response = $controller->{$method}(new Request('GET', '/notes'), $params);
        assertSame(302, $response->getStatus(), $method);
        assertSame('/login', $response->getHeader('Location'), $method);
    }
});

test('owner can create a note via POST and is redirected to show page', function (): void {
    [$controller, $auth, $csrf, $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'creator');
    $token = $csrf->token();

    $response = $controller->store(noteFormRequest('/notes/create', [
        '_csrf' => $token,
        'title' => '  My Note  ',
        'body' => "Line one\nLine two",
    ]));

    assertSame(302, $response->getStatus());
    $location = (string) $response->getHeader('Location');
    assertTrue(str_starts_with($location, '/notes/'));
    $id = (int) substr($location, strlen('/notes/'));
    $note = $notes->findForUser($id, $userId);
    assertNotNull($note);
    assertSame('My Note', $note['title']);
    assertSame("Line one\nLine two", $note['body']);
});

test('note create validation rejects empty and over-length input', function (): void {
    [$controller, $auth, $csrf, $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'validator_user');
    $token = $csrf->token();

    $empty = $controller->store(noteFormRequest('/notes/create', [
        '_csrf' => $token,
        'title' => '',
        'body' => '',
    ]));
    assertSame(422, $empty->getStatus());
    assertContains('Title is required.', $empty->getBody());
    assertContains('Body is required.', $empty->getBody());

    $longTitle = $controller->store(noteFormRequest('/notes/create', [
        '_csrf' => $token,
        'title' => str_repeat('a', 121),
        'body' => 'Body',
    ]));
    assertSame(422, $longTitle->getStatus());
    assertContains('Title must be at most 120 characters.', $longTitle->getBody());

    $longBody = $controller->store(noteFormRequest('/notes/create', [
        '_csrf' => $token,
        'title' => 'Title',
        'body' => str_repeat('b', 10001),
    ]));
    assertSame(422, $longBody->getStatus());
    assertContains('Body must be at most 10000 characters.', $longBody->getBody());

    assertSame([], $notes->listForUser($userId));
});

test('owner can view note and foreign or unknown note returns 404', function (): void {
    [$controller, $auth, , $notes] = testNoteControllerSetup();
    $userA = noteLoginUser($auth, 'viewer_a');
    $id = $notes->create($userA, 'Visible title', 'Visible body');

    $response = $controller->show(new Request('GET', '/notes/' . $id), ['id' => (string) $id]);
    assertSame(200, $response->getStatus());
    assertContains('Visible title', $response->getBody());
    assertContains('Visible body', $response->getBody());

    assertSame(404, assertThrows(
        fn () => $controller->show(new Request('GET', '/notes/999999'), ['id' => '999999']),
        HttpException::class
    )->status);
    assertSame(404, assertThrows(
        fn () => $controller->show(new Request('GET', '/notes/abc'), ['id' => 'abc']),
        HttpException::class
    )->status);

    $auth->logout();
    noteLoginUser($auth, 'viewer_b');
    assertSame(404, assertThrows(
        fn () => $controller->show(new Request('GET', '/notes/' . $id), ['id' => (string) $id]),
        HttpException::class
    )->status);
});

test('notes list shows only own notes newest first', function (): void {
    [$controller, $auth, , $notes] = testNoteControllerSetup();
    $userA = noteLoginUser($auth, 'list_a');
    $notes->create($userA, 'A-first', 'Body');
    $notes->create($userA, 'A-second', 'Body');
    $auth->logout();
    $userB = noteLoginUser($auth, 'list_b');
    $notes->create($userB, 'B-private', 'Body');
    $auth->logout();

    assertTrue($auth->attempt('list_a', 'password123'));
    $response = $controller->index(new Request('GET', '/notes'));
    $body = $response->getBody();

    assertSame(200, $response->getStatus());
    assertContains('A-first', $body);
    assertContains('A-second', $body);
    assertFalse(str_contains($body, 'B-private'));
    assertTrue(strpos($body, 'A-second') < strpos($body, 'A-first'));
});

test('owner can edit and update note', function (): void {
    [$controller, $auth, $csrf, $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'editor');
    $id = $notes->create($userId, 'Old title', 'Old body');

    $edit = $controller->edit(new Request('GET', '/notes/' . $id . '/edit'), ['id' => (string) $id]);
    assertSame(200, $edit->getStatus());
    assertContains('Old title', $edit->getBody());
    assertContains('Edit Note', $edit->getBody());

    $token = $csrf->token();
    $response = $controller->update(noteFormRequest('/notes/' . $id . '/edit', [
        '_csrf' => $token,
        'title' => 'New title',
        'body' => 'New body',
    ]), ['id' => (string) $id]);

    assertSame(302, $response->getStatus());
    assertSame('/notes/' . $id, $response->getHeader('Location'));
    $row = $notes->findForUser($id, $userId);
    assertSame('New title', $row['title']);
    assertSame('New body', $row['body']);
});

test('note update validation rejects invalid input and leaves note unchanged', function (): void {
    [$controller, $auth, $csrf, $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'update_validator');
    $id = $notes->create($userId, 'Keep title', 'Keep body');
    $token = $csrf->token();

    $response = $controller->update(noteFormRequest('/notes/' . $id . '/edit', [
        '_csrf' => $token,
        'title' => '',
        'body' => str_repeat('x', 10001),
    ]), ['id' => (string) $id]);

    assertSame(422, $response->getStatus());
    assertContains('Title is required.', $response->getBody());
    assertContains('Body must be at most 10000 characters.', $response->getBody());
    $row = $notes->findForUser($id, $userId);
    assertSame('Keep title', $row['title']);
    assertSame('Keep body', $row['body']);
});

test('foreign user cannot update note and gets 404', function (): void {
    [$controller, $auth, $csrf, $notes] = testNoteControllerSetup();
    $userA = noteLoginUser($auth, 'update_a');
    $id = $notes->create($userA, 'Protected', 'Protected body');
    $auth->logout();
    noteLoginUser($auth, 'update_b');
    $token = $csrf->token();

    $e = assertThrows(
        fn () => $controller->update(noteFormRequest('/notes/' . $id . '/edit', [
            '_csrf' => $token,
            'title' => 'Hacked',
            'body' => 'Hacked',
        ]), ['id' => (string) $id]),
        HttpException::class
    );
    assertSame(404, $e->status);
    assertSame('Protected', $notes->findForUser($id, $userA)['title']);
});

test('owner can delete note via POST and row is removed', function (): void {
    [$controller, $auth, $csrf, $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'deleter');
    $id = $notes->create($userId, 'Delete me', 'Body');
    $token = $csrf->token();

    $response = $controller->destroy(
        noteFormRequest('/notes/' . $id . '/delete', ['_csrf' => $token]),
        ['id' => (string) $id]
    );

    assertSame(302, $response->getStatus());
    assertSame('/notes', $response->getHeader('Location'));
    assertNull($notes->findForUser($id, $userId));
    assertSame([], $notes->listForUser($userId));
});

test('foreign or nonexistent note delete returns 404 and leaves data intact', function (): void {
    [$controller, $auth, $csrf, $notes] = testNoteControllerSetup();
    $userA = noteLoginUser($auth, 'delete_a');
    $id = $notes->create($userA, 'Keep me', 'Body');
    $auth->logout();
    noteLoginUser($auth, 'delete_b');
    $token = $csrf->token();

    $foreign = assertThrows(
        fn () => $controller->destroy(
            noteFormRequest('/notes/' . $id . '/delete', ['_csrf' => $token]),
            ['id' => (string) $id]
        ),
        HttpException::class
    );
    assertSame(404, $foreign->status);
    assertNotNull($notes->findForUser($id, $userA));

    $missing = assertThrows(
        fn () => $controller->destroy(
            noteFormRequest('/notes/999999/delete', ['_csrf' => $token]),
            ['id' => '999999']
        ),
        HttpException::class
    );
    assertSame(404, $missing->status);
});

test('note state-changing actions reject missing csrf token with 403', function (): void {
    [$controller, $auth, , $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'csrf_notes');
    $id = $notes->create($userId, 'CSRF note', 'Body');

    foreach ([
        ['store', '/notes/create', []],
        ['update', '/notes/' . $id . '/edit', ['id' => (string) $id]],
        ['destroy', '/notes/' . $id . '/delete', ['id' => (string) $id]],
    ] as [$method, $path, $params]) {
        $e = assertThrows(
            fn () => $controller->{$method}(noteFormRequest($path, [
                'title' => 'No csrf',
                'body' => 'No csrf',
            ]), $params),
            HttpException::class,
            'CSRF'
        );
        assertSame(403, $e->status, $method);
    }

    assertSame('CSRF note', $notes->findForUser($id, $userId)['title']);
});

test('notes list supports case-insensitive keyword search', function (): void {
    [$controller, $auth, , $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'search_ctrl');
    $notes->create($userId, 'Needle in title', 'Body');
    $notes->create($userId, 'Other', 'Contains NEEDLE in body');
    $notes->create($userId, 'Noise', 'Nothing relevant');

    $response = $controller->index(new Request('GET', '/notes', ['q' => 'needle']));
    $body = $response->getBody();

    assertSame(200, $response->getStatus());
    assertContains('Needle in title', $body);
    assertContains('Other', $body);
    assertFalse(str_contains($body, 'Noise'));
    assertContains('value="needle"', $body);
});

test('notes list paginates 10 per page', function (): void {
    [$controller, $auth, , $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'pager_ctrl');
    for ($i = 1; $i <= 12; $i++) {
        $notes->create($userId, sprintf('Paged note %02d', $i), 'Body');
    }

    $page1 = $controller->index(new Request('GET', '/notes'));
    $body1 = $page1->getBody();
    assertSame(200, $page1->getStatus());
    assertContains('Paged note 12', $body1);
    assertFalse(str_contains($body1, 'Paged note 01'));
    assertFalse(str_contains($body1, 'Paged note 02'));
    assertContains('page=2', $body1);
    assertContains('Page 1 of 2', $body1);

    $page2 = $controller->index(new Request('GET', '/notes', ['page' => '2']));
    $body2 = $page2->getBody();
    assertSame(200, $page2->getStatus());
    assertContains('Paged note 02', $body2);
    assertContains('Paged note 01', $body2);
    assertFalse(str_contains($body2, 'Paged note 12'));
    assertContains('Page 2 of 2', $body2);
});

test('pagination links preserve search query', function (): void {
    [$controller, $auth, , $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'pager_query_ctrl');
    for ($i = 1; $i <= 12; $i++) {
        $notes->create($userId, sprintf('Needle item %02d', $i), 'Body');
    }
    $notes->create($userId, 'Noise note', 'Nothing here');

    $page1 = $controller->index(new Request('GET', '/notes', ['q' => 'needle']));
    $decoded = html_entity_decode($page1->getBody(), ENT_QUOTES);
    assertSame(200, $page1->getStatus());
    assertContains('Needle item 12', $decoded);
    assertFalse(str_contains($decoded, 'Noise note'));
    assertContains('q=needle&page=2', $decoded);

    $page2 = $controller->index(new Request('GET', '/notes', ['q' => 'needle', 'page' => '2']));
    $body2 = $page2->getBody();
    assertContains('Needle item 02', $body2);
    assertContains('Needle item 01', $body2);
    assertFalse(str_contains($body2, 'Needle item 12'));
    assertFalse(str_contains($body2, 'Noise note'));
});

test('out-of-range and invalid page values are handled safely', function (): void {
    [$controller, $auth, , $notes] = testNoteControllerSetup();
    $userId = noteLoginUser($auth, 'pager_bounds_ctrl');
    $notes->create($userId, 'Bound note one', 'Body');
    $notes->create($userId, 'Bound note two', 'Body');

    foreach (['999', 'abc', '0', '-5', ''] as $pageValue) {
        $response = $controller->index(new Request('GET', '/notes', ['page' => $pageValue]));
        assertSame(200, $response->getStatus(), "page={$pageValue}");
        assertContains('Bound note two', $response->getBody());
        assertContains('Bound note one', $response->getBody());
    }
});
