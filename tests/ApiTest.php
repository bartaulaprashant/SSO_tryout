<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\ApiController;
use App\Csrf;
use App\Database;
use App\Repositories\NoteRepository;
use App\Repositories\UserRepository;
use App\Request;
use App\Response;
use App\Upload;

function testApiSetup(): array
{
    $_SESSION = [];
    $_COOKIE = [];
    $pdo = Database::pdo();
    $auth = new Auth(new UserRepository($pdo));
    $csrf = new Csrf();
    $notes = new NoteRepository($pdo);
    $upload = new Upload();
    $controller = new ApiController($auth, $csrf, $notes, $upload);

    return [$controller, $auth, $csrf, $notes, $upload];
}

function apiLogin(Auth $auth, string $username): int
{
    $result = $auth->register($username, 'password123', 'password123');
    assertTrue($result['ok'], 'register failed: ' . json_encode($result['errors']));
    assertTrue($auth->attempt($username, 'password123'));

    return (int) $result['user_id'];
}

function apiJsonRequest(string $method, string $path, ?array $data = null, ?string $csrfToken = null): Request
{
    $headers = ['content-type' => 'application/json'];
    if ($csrfToken !== null) {
        $headers['x-csrf-token'] = $csrfToken;
    }
    $body = $data === null ? '' : json_encode($data, JSON_THROW_ON_ERROR);

    return new Request($method, $path, [], $body, [], $headers);
}

function apiJsonBody(Response $response): array
{
    $decoded = json_decode($response->getBody(), true);
    assertTrue(is_array($decoded), 'Expected JSON object, got: ' . $response->getBody());

    return $decoded;
}

function apiAssertError(Response $response, int $status, string $code): array
{
    assertSame($status, $response->getStatus());
    assertContains('application/json', (string) $response->getHeader('Content-Type'));
    $decoded = apiJsonBody($response);
    assertSame(['error'], array_keys($decoded));
    assertTrue(is_array($decoded['error']));
    assertSame(['code', 'message'], array_keys($decoded['error']));
    assertSame($code, $decoded['error']['code']);
    assertTrue(is_string($decoded['error']['message']) && $decoded['error']['message'] !== '');

    return $decoded['error'];
}

test('unauthenticated API access returns 401 JSON error', function (): void {
    [$controller] = testApiSetup();

    $responses = [
        $controller->csrf(new Request('GET', '/api/csrf')),
        $controller->index(new Request('GET', '/api/notes')),
        $controller->store(apiJsonRequest('POST', '/api/notes', ['title' => 'T', 'body' => 'B'])),
        $controller->show(new Request('GET', '/api/notes/1'), ['id' => '1']),
        $controller->update(apiJsonRequest('PUT', '/api/notes/1', ['title' => 'T', 'body' => 'B']), ['id' => '1']),
        $controller->destroy(apiJsonRequest('DELETE', '/api/notes/1'), ['id' => '1']),
    ];

    foreach ($responses as $response) {
        apiAssertError($response, 401, 'unauthenticated');
    }
});

test('missing or wrong X-CSRF-Token on state changes returns 403', function (): void {
    [$controller, $auth, $csrf, $notes] = testApiSetup();
    $userId = apiLogin($auth, 'api_csrf_user');
    $id = $notes->create($userId, 'Stable note', 'Stable body');
    $token = $csrf->token();

    $cases = [
        ['store no header', fn () => $controller->store(apiJsonRequest('POST', '/api/notes', ['title' => 'New', 'body' => 'Body']))],
        ['store wrong header', fn () => $controller->store(apiJsonRequest('POST', '/api/notes', ['title' => 'New', 'body' => 'Body'], 'wrong-token'))],
        ['store body token only', fn () => $controller->store(apiJsonRequest('POST', '/api/notes', ['_csrf' => $token, 'title' => 'New', 'body' => 'Body']))],
        ['update no header', fn () => $controller->update(apiJsonRequest('PUT', '/api/notes/' . $id, ['title' => 'Changed', 'body' => 'Changed']), ['id' => (string) $id])],
        ['update wrong header', fn () => $controller->update(apiJsonRequest('PUT', '/api/notes/' . $id, ['title' => 'Changed', 'body' => 'Changed'], 'wrong-token'), ['id' => (string) $id])],
        ['delete no header', fn () => $controller->destroy(apiJsonRequest('DELETE', '/api/notes/' . $id), ['id' => (string) $id])],
        ['delete wrong header', fn () => $controller->destroy(apiJsonRequest('DELETE', '/api/notes/' . $id, null, 'wrong-token'), ['id' => (string) $id])],
    ];

    foreach ($cases as [$label, $call]) {
        $response = $call();
        apiAssertError($response, 403, 'invalid_csrf');
    }

    $note = $notes->findForUser($id, $userId);
    assertNotNull($note);
    assertSame('Stable note', $note['title']);
    assertSame(1, count($notes->listForUser($userId)));
});

test('csrf endpoint returns session csrf token when authenticated', function (): void {
    [$controller, $auth, $csrf] = testApiSetup();
    apiLogin($auth, 'api_csrf_token');

    $response = $controller->csrf(new Request('GET', '/api/csrf'));

    assertSame(200, $response->getStatus());
    assertContains('application/json', (string) $response->getHeader('Content-Type'));
    $decoded = apiJsonBody($response);
    assertSame($csrf->token(), $decoded['csrf_token']);
    assertSame(64, strlen($decoded['csrf_token']));
});

test('API list supports q and page with pagination metadata', function (): void {
    [$controller, $auth, , $notes] = testApiSetup();
    $userId = apiLogin($auth, 'api_list_user');
    for ($i = 1; $i <= 12; $i++) {
        $body = $i === 12 ? 'Contains needle in body' : 'Body number ' . $i;
        $notes->create($userId, sprintf('Api Note %02d', $i), $body);
    }

    $page1 = $controller->index(new Request('GET', '/api/notes', ['page' => '1']));
    assertSame(200, $page1->getStatus());
    $decoded = apiJsonBody($page1);
    assertSame(10, count($decoded['data']));
    assertSame(['page' => 1, 'per_page' => 10, 'total' => 12, 'total_pages' => 2], $decoded['meta']);
    assertSame('Api Note 12', $decoded['data'][0]['title']);
    assertSame('Api Note 03', $decoded['data'][9]['title']);
    assertSame(
        ['id', 'title', 'body', 'attachment', 'created_at', 'updated_at'],
        array_keys($decoded['data'][0])
    );
    assertNull($decoded['data'][0]['attachment']);

    $page2 = $controller->index(new Request('GET', '/api/notes', ['page' => '2']));
    $decoded2 = apiJsonBody($page2);
    assertSame(2, count($decoded2['data']));
    assertSame(2, $decoded2['meta']['page']);
    assertSame('Api Note 02', $decoded2['data'][0]['title']);
    assertSame('Api Note 01', $decoded2['data'][1]['title']);

    $clamped = $controller->index(new Request('GET', '/api/notes', ['page' => '99']));
    $decodedClamped = apiJsonBody($clamped);
    assertSame(2, $decodedClamped['meta']['page']);
    assertSame(2, count($decodedClamped['data']));

    $search = $controller->index(new Request('GET', '/api/notes', ['q' => 'NEEDLE']));
    $decodedSearch = apiJsonBody($search);
    assertSame(1, count($decodedSearch['data']));
    assertSame('Api Note 12', $decodedSearch['data'][0]['title']);
    assertSame(1, $decodedSearch['meta']['total']);
    assertSame(1, $decodedSearch['meta']['total_pages']);
});

test('API create returns 201 with note JSON and rejects invalid input with 422', function (): void {
    [$controller, $auth, $csrf, $notes] = testApiSetup();
    $userId = apiLogin($auth, 'api_create_user');
    $token = $csrf->token();

    $created = $controller->store(apiJsonRequest('POST', '/api/notes', [
        'title' => '  API title  ',
        'body' => 'API body',
    ], $token));

    assertSame(201, $created->getStatus());
    $decoded = apiJsonBody($created);
    assertSame(['data'], array_keys($decoded));
    $data = $decoded['data'];
    assertTrue(is_int($data['id']) && $data['id'] > 0);
    assertSame('API title', $data['title']);
    assertSame('API body', $data['body']);
    assertNull($data['attachment']);
    assertTrue(is_string($data['created_at']) && $data['created_at'] !== '');
    assertTrue(is_string($data['updated_at']) && $data['updated_at'] !== '');
    assertNotNull($notes->findForUser($data['id'], $userId));
    assertSame(1, count($notes->listForUser($userId)));

    $invalidCases = [
        [['title' => '', 'body' => ''], 'Title is required.'],
        [['title' => str_repeat('a', 121), 'body' => 'Body'], 'at most 120'],
        [['title' => 'Title', 'body' => str_repeat('b', 10001)], 'at most 10000'],
        [['title' => ['not', 'string'], 'body' => 'Body'], 'Title is required.'],
    ];
    foreach ($invalidCases as [$payload, $expectedMessage]) {
        $response = $controller->store(apiJsonRequest('POST', '/api/notes', $payload, $token));
        $error = apiAssertError($response, 422, 'validation_failed');
        assertContains($expectedMessage, $error['message']);
    }

    assertSame(1, count($notes->listForUser($userId)));
});

test('API show update delete work for owner', function (): void {
    [$controller, $auth, $csrf] = testApiSetup();
    apiLogin($auth, 'api_owner_user');
    $token = $csrf->token();

    $created = $controller->store(apiJsonRequest('POST', '/api/notes', [
        'title' => 'Owner note',
        'body' => 'Owner body',
    ], $token));
    $id = (int) apiJsonBody($created)['data']['id'];

    $show = $controller->show(new Request('GET', '/api/notes/' . $id), ['id' => (string) $id]);
    assertSame(200, $show->getStatus());
    assertSame('Owner note', apiJsonBody($show)['data']['title']);

    $update = $controller->update(apiJsonRequest('PUT', '/api/notes/' . $id, [
        'title' => 'Updated title',
        'body' => 'Updated body',
    ], $token), ['id' => (string) $id]);
    assertSame(200, $update->getStatus());
    $updated = apiJsonBody($update)['data'];
    assertSame($id, $updated['id']);
    assertSame('Updated title', $updated['title']);
    assertSame('Updated body', $updated['body']);

    $badUpdate = $controller->update(apiJsonRequest('PUT', '/api/notes/' . $id, [
        'title' => '',
        'body' => '',
    ], $token), ['id' => (string) $id]);
    apiAssertError($badUpdate, 422, 'validation_failed');

    $delete = $controller->destroy(apiJsonRequest('DELETE', '/api/notes/' . $id, null, $token), ['id' => (string) $id]);
    assertSame(204, $delete->getStatus());
    assertSame('', $delete->getBody());

    $afterDelete = $controller->show(new Request('GET', '/api/notes/' . $id), ['id' => (string) $id]);
    apiAssertError($afterDelete, 404, 'not_found');
    apiAssertError(
        $controller->destroy(apiJsonRequest('DELETE', '/api/notes/' . $id, null, $token), ['id' => (string) $id]),
        404,
        'not_found'
    );
    apiAssertError(
        $controller->update(apiJsonRequest('PUT', '/api/notes/abc', ['title' => 'T', 'body' => 'B'], $token), ['id' => 'abc']),
        404,
        'not_found'
    );
});

test('foreign and missing notes return 404 JSON for show update delete', function (): void {
    [$controller, $auth, $csrf, $notes] = testApiSetup();
    $userA = apiLogin($auth, 'api_foreign_a');
    $id = $notes->create($userA, 'Private API note', 'Private body');

    $auth->logout();
    apiLogin($auth, 'api_foreign_b');
    $token = $csrf->token();

    apiAssertError($controller->show(new Request('GET', '/api/notes/' . $id), ['id' => (string) $id]), 404, 'not_found');
    apiAssertError(
        $controller->update(apiJsonRequest('PUT', '/api/notes/' . $id, ['title' => 'Hacked', 'body' => 'Hacked'], $token), ['id' => (string) $id]),
        404,
        'not_found'
    );
    apiAssertError(
        $controller->destroy(apiJsonRequest('DELETE', '/api/notes/' . $id, null, $token), ['id' => (string) $id]),
        404,
        'not_found'
    );
    apiAssertError($controller->show(new Request('GET', '/api/notes/999999'), ['id' => '999999']), 404, 'not_found');

    $note = $notes->findForUser($id, $userA);
    assertNotNull($note);
    assertSame('Private API note', $note['title']);
});

test('API delete removes note attachment file', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testApiSetup();
    $userId = apiLogin($auth, 'api_attach_user');
    $token = $csrf->token();
    $tmp = tempnam(sys_get_temp_dir(), 'api_attach_');
    file_put_contents($tmp, "api attachment\n");

    try {
        $stored = $upload->store([
            'name' => 'api.txt',
            'type' => 'text/plain',
            'tmp_name' => $tmp,
            'error' => UPLOAD_ERR_OK,
            'size' => 15,
        ]);
        assertTrue($stored['ok'], (string) $stored['error']);
        $id = $notes->create($userId, 'API attachment note', 'Body', [
            'path' => (string) $stored['path'],
            'name' => 'api.txt',
            'mime' => 'text/plain',
            'size' => 15,
        ]);
        $path = $upload->resolve((string) $stored['path']);
        assertNotNull($path);
        assertTrue(is_file($path));

        $show = $controller->show(new Request('GET', '/api/notes/' . $id), ['id' => (string) $id]);
        $attachment = apiJsonBody($show)['data']['attachment'];
        assertSame('api.txt', $attachment['name']);
        assertSame('text/plain', $attachment['mime']);
        assertSame('/notes/' . $id . '/attachment', $attachment['url']);

        $delete = $controller->destroy(apiJsonRequest('DELETE', '/api/notes/' . $id, null, $token), ['id' => (string) $id]);
        assertSame(204, $delete->getStatus());
        assertFalse(is_file($path));
    } finally {
        @unlink($tmp);
    }
});
