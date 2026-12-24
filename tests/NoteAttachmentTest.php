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

function attachmentSample(string $ext): string
{
    return match ($ext) {
        'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Z1ZcAAAAASUVORK5CYII='),
        'txt' => "attachment text content\n",
        'pdf' => "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n",
        default => 'data',
    };
}

function attachmentFixture(string $name, ?string $content = null): array
{
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $content ??= attachmentSample($ext);
    $tmp = tempnam(sys_get_temp_dir(), 'note_attach_');
    file_put_contents($tmp, $content);

    return [[
        'name' => $name,
        'type' => 'application/octet-stream',
        'tmp_name' => $tmp,
        'error' => UPLOAD_ERR_OK,
        'size' => strlen($content),
    ], $tmp, $content];
}

function testAttachmentSetup(): array
{
    $_SESSION = [];
    $_COOKIE = [];
    $pdo = Database::pdo();
    $view = new View(BASE_PATH . '/templates');
    $auth = new Auth(new UserRepository($pdo));
    $csrf = new Csrf();
    $notes = new NoteRepository($pdo);
    $upload = new Upload();
    $controller = new NoteController($view, $auth, $csrf, $notes, $upload);

    return [$controller, $auth, $csrf, $notes, $upload];
}

function attachmentRequest(string $path, array $data, array $files = []): Request
{
    return new Request('POST', $path, [], http_build_query($data), $files, [
        'content-type' => 'application/x-www-form-urlencoded',
    ]);
}

function attachmentLogin(Auth $auth, string $username): int
{
    $result = $auth->register($username, 'password123', 'password123');
    assertTrue($result['ok'], 'register failed: ' . json_encode($result['errors']));
    assertTrue($auth->attempt($username, 'password123'));

    return (int) $result['user_id'];
}

test('owner can create note with attachment stored outside public', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userId = attachmentLogin($auth, 'attach_create');
    $token = $csrf->token();
    [$file, $tmp, $content] = attachmentFixture('photo.png');

    try {
        $response = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'With attachment',
            'body' => 'Body',
        ], ['attachment' => $file]));

        assertSame(302, $response->getStatus());
        $location = (string) $response->getHeader('Location');
        $id = (int) substr($location, strlen('/notes/'));
        $note = $notes->findForUser($id, $userId);

        assertNotNull($note);
        assertTrue(preg_match('/^[0-9a-f]{32}\.png$/', (string) $note['attachment_path']) === 1);
        assertSame('photo.png', $note['attachment_name']);
        assertSame('image/png', $note['attachment_mime']);
        assertSame(strlen($content), (int) $note['attachment_size']);
        $storedPath = $upload->resolve((string) $note['attachment_path']);
        assertNotNull($storedPath);
        assertTrue(is_file($storedPath));
        assertSame($content, file_get_contents($storedPath));

        $show = $controller->show(new Request('GET', '/notes/' . $id), ['id' => (string) $id]);
        assertContains('/notes/' . $id . '/attachment', $show->getBody());
        assertContains('photo.png', $show->getBody());

        $upload->delete((string) $note['attachment_path']);
    } finally {
        @unlink($tmp);
    }
});

test('invalid attachment is rejected on create and no note or file is stored', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userId = attachmentLogin($auth, 'attach_invalid');
    $token = $csrf->token();
    [$file, $tmp] = attachmentFixture('script.php', '<?php echo 1;');
    $before = scandir($upload->directory()) ?: [];

    try {
        $response = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'Bad attachment',
            'body' => 'Body',
        ], ['attachment' => $file]));

        assertSame(422, $response->getStatus());
        assertContains('File type is not allowed.', $response->getBody());
        assertSame([], $notes->listForUser($userId));
        assertSame($before, scandir($upload->directory()) ?: []);
    } finally {
        @unlink($tmp);
    }
});

test('owner can download attachment with correct headers and content', function (): void {
    [$controller, $auth, $csrf, , $upload] = testAttachmentSetup();
    attachmentLogin($auth, 'attach_download');
    $token = $csrf->token();
    [$file, $tmp, $content] = attachmentFixture('secret.png');

    try {
        $create = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'Downloadable',
            'body' => 'Body',
        ], ['attachment' => $file]));
        $location = (string) $create->getHeader('Location');
        $id = (int) substr($location, strlen('/notes/'));
        $note = $controller->show(new Request('GET', '/notes/' . $id), ['id' => (string) $id]);

        $download = $controller->attachment(new Request('GET', '/notes/' . $id . '/attachment'), ['id' => (string) $id]);

        assertSame(200, $download->getStatus());
        assertSame('image/png', $download->getHeader('Content-Type'));
        assertContains('attachment', strtolower((string) $download->getHeader('Content-Disposition')));
        assertContains('secret.png', (string) $download->getHeader('Content-Disposition'));
        assertSame('nosniff', $download->getHeader('X-Content-Type-Options'));
        assertSame($content, $download->getBody());
        assertNotNull($note);

        $list = $controller->index(new Request('GET', '/notes'));
        assertContains('Downloadable', $list->getBody());

        $row = Database::pdo()->query('SELECT attachment_path FROM notes WHERE id = ' . $id)->fetch();
        $upload->delete((string) $row['attachment_path']);
    } finally {
        @unlink($tmp);
    }
});

test('foreign user and unauthenticated user cannot download attachment', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userA = attachmentLogin($auth, 'attach_owner_a');
    $token = $csrf->token();
    [$file, $tmp] = attachmentFixture('private.txt');

    try {
        $create = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'Private file',
            'body' => 'Body',
        ], ['attachment' => $file]));
        $id = (int) substr((string) $create->getHeader('Location'), strlen('/notes/'));
        $note = $notes->findForUser($id, $userA);
        $storedPath = (string) $note['attachment_path'];

        $auth->logout();
        attachmentLogin($auth, 'attach_other_b');
        $foreign = assertThrows(
            fn () => $controller->attachment(new Request('GET', '/notes/' . $id . '/attachment'), ['id' => (string) $id]),
            HttpException::class
        );
        assertSame(404, $foreign->status);

        $auth->logout();
        $unauth = $controller->attachment(new Request('GET', '/notes/' . $id . '/attachment'), ['id' => (string) $id]);
        assertSame(302, $unauth->getStatus());
        assertSame('/login', $unauth->getHeader('Location'));

        $auth->attempt('attach_owner_a', 'password123');
        $owner = $controller->attachment(new Request('GET', '/notes/' . $id . '/attachment'), ['id' => (string) $id]);
        assertSame(200, $owner->getStatus());

        $upload->delete($storedPath);
    } finally {
        @unlink($tmp);
    }
});

test('missing attachment or missing file returns 404 gracefully', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userId = attachmentLogin($auth, 'attach_missing');
    $noAttachment = $notes->create($userId, 'No file', 'Body');

    $e1 = assertThrows(
        fn () => $controller->attachment(new Request('GET', '/notes/' . $noAttachment . '/attachment'), ['id' => (string) $noAttachment]),
        HttpException::class
    );
    assertSame(404, $e1->status);

    $missing = $notes->create($userId, 'Missing file', 'Body', [
        'path' => 'doesnotexist.png',
        'name' => 'gone.png',
        'mime' => 'image/png',
        'size' => 10,
    ]);
    $e2 = assertThrows(
        fn () => $controller->attachment(new Request('GET', '/notes/' . $missing . '/attachment'), ['id' => (string) $missing]),
        HttpException::class
    );
    assertSame(404, $e2->status);

    $traversal = $notes->create($userId, 'Traversal', 'Body', [
        'path' => '../public/index.php',
        'name' => 'index.php',
        'mime' => 'text/plain',
        'size' => 10,
    ]);
    $e3 = assertThrows(
        fn () => $controller->attachment(new Request('GET', '/notes/' . $traversal . '/attachment'), ['id' => (string) $traversal]),
        HttpException::class
    );
    assertSame(404, $e3->status);
});

test('replacing attachment removes the old file', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userId = attachmentLogin($auth, 'attach_replace');
    $token = $csrf->token();
    [$oldFile, $oldTmp] = attachmentFixture('old.png');
    [$newFile, $newTmp, $newContent] = attachmentFixture('new.txt');

    try {
        $create = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'Replace me',
            'body' => 'Body',
        ], ['attachment' => $oldFile]));
        $id = (int) substr((string) $create->getHeader('Location'), strlen('/notes/'));
        $oldRow = $notes->findForUser($id, $userId);
        $oldPath = (string) $oldRow['attachment_path'];
        assertTrue(is_file((string) $upload->resolve($oldPath)));

        $update = $controller->update(attachmentRequest('/notes/' . $id . '/edit', [
            '_csrf' => $token,
            'title' => 'Replace me',
            'body' => 'Body',
        ], ['attachment' => $newFile]), ['id' => (string) $id]);

        assertSame(302, $update->getStatus());
        $newRow = $notes->findForUser($id, $userId);
        $newPath = (string) $newRow['attachment_path'];
        assertFalse($newPath === $oldPath);
        assertSame('new.txt', $newRow['attachment_name']);
        assertSame('text/plain', $newRow['attachment_mime']);
        assertFalse(is_file((string) $upload->resolve($oldPath)));
        assertTrue(is_file((string) $upload->resolve($newPath)));

        $download = $controller->attachment(new Request('GET', '/notes/' . $id . '/attachment'), ['id' => (string) $id]);
        assertSame('text/plain', $download->getHeader('Content-Type'));
        assertSame($newContent, $download->getBody());

        $upload->delete($newPath);
    } finally {
        @unlink($oldTmp);
        @unlink($newTmp);
    }
});

test('editing without a new file keeps the existing attachment', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userId = attachmentLogin($auth, 'attach_keep');
    $token = $csrf->token();
    [$file, $tmp] = attachmentFixture('keep.pdf');

    try {
        $create = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'Keep file',
            'body' => 'Body',
        ], ['attachment' => $file]));
        $id = (int) substr((string) $create->getHeader('Location'), strlen('/notes/'));
        $before = $notes->findForUser($id, $userId);
        $path = (string) $before['attachment_path'];

        $update = $controller->update(attachmentRequest('/notes/' . $id . '/edit', [
            '_csrf' => $token,
            'title' => 'Keep file updated',
            'body' => 'New body',
        ]), ['id' => (string) $id]);

        assertSame(302, $update->getStatus());
        $after = $notes->findForUser($id, $userId);
        assertSame($path, $after['attachment_path']);
        assertTrue(is_file((string) $upload->resolve($path)));

        $upload->delete($path);
    } finally {
        @unlink($tmp);
    }
});

test('failed note validation on edit does not store or replace attachment', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userId = attachmentLogin($auth, 'attach_no_replace');
    $token = $csrf->token();
    [$oldFile, $oldTmp] = attachmentFixture('original.txt');
    [$newFile, $newTmp] = attachmentFixture('replacement.txt', 'replacement content');

    try {
        $create = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'Valid note',
            'body' => 'Body',
        ], ['attachment' => $oldFile]));
        $id = (int) substr((string) $create->getHeader('Location'), strlen('/notes/'));
        $oldPath = (string) $notes->findForUser($id, $userId)['attachment_path'];
        $before = scandir($upload->directory()) ?: [];

        $update = $controller->update(attachmentRequest('/notes/' . $id . '/edit', [
            '_csrf' => $token,
            'title' => '',
            'body' => 'Body',
        ], ['attachment' => $newFile]), ['id' => (string) $id]);

        assertSame(422, $update->getStatus());
        assertContains('Title is required.', $update->getBody());
        $row = $notes->findForUser($id, $userId);
        assertSame($oldPath, $row['attachment_path']);
        assertTrue(is_file((string) $upload->resolve($oldPath)));
        assertSame($before, scandir($upload->directory()) ?: []);

        $upload->delete($oldPath);
    } finally {
        @unlink($oldTmp);
        @unlink($newTmp);
    }
});

test('deleting note removes its attachment file', function (): void {
    [$controller, $auth, $csrf, $notes, $upload] = testAttachmentSetup();
    $userId = attachmentLogin($auth, 'attach_delete');
    $token = $csrf->token();
    [$file, $tmp] = attachmentFixture('todelete.txt');

    try {
        $create = $controller->store(attachmentRequest('/notes/create', [
            '_csrf' => $token,
            'title' => 'Delete note with file',
            'body' => 'Body',
        ], ['attachment' => $file]));
        $id = (int) substr((string) $create->getHeader('Location'), strlen('/notes/'));
        $note = $notes->findForUser($id, $userId);
        $path = (string) $note['attachment_path'];
        $stored = $upload->resolve($path);
        assertNotNull($stored);
        assertTrue(is_file($stored));

        $response = $controller->destroy(
            attachmentRequest('/notes/' . $id . '/delete', ['_csrf' => $token]),
            ['id' => (string) $id]
        );

        assertSame(302, $response->getStatus());
        assertNull($notes->findForUser($id, $userId));
        assertFalse(is_file($stored));
    } finally {
        @unlink($tmp);
    }
});
