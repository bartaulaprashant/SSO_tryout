<?php

declare(strict_types=1);

use App\Upload;

function uploadSample(string $ext): string
{
    return match ($ext) {
        'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Z1ZcAAAAASUVORK5CYII='),
        'jpg', 'jpeg' => base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='),
        'webp' => base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA'),
        'pdf' => "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n",
        'txt' => "hello plain text\n",
        default => 'data',
    };
}

function uploadFixture(string $name, string $content): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'upload_test_');
    file_put_contents($tmp, $content);

    return [[
        'name' => $name,
        'type' => 'application/octet-stream',
        'tmp_name' => $tmp,
        'error' => UPLOAD_ERR_OK,
        'size' => strlen($content),
    ], $tmp];
}

test('valid png jpg webp pdf txt uploads are stored randomly outside public', function (): void {
    $upload = new Upload();
    $expected = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
    ];

    foreach ($expected as $ext => $mime) {
        $content = uploadSample($ext);
        [$file, $tmp] = uploadFixture('photo.' . $ext, $content);

        try {
            $result = $upload->store($file);

            assertTrue($result['ok'], "upload {$ext} failed: " . (string) $result['error']);
            assertNotNull($result['path']);
            assertSame($mime, $result['mime']);
            assertSame('photo.' . $ext, $result['name']);
            assertSame(strlen($content), $result['size']);
            assertTrue(preg_match('/^[0-9a-f]{32}\.' . $ext . '$/', $result['path']) === 1, 'random stored name');
            assertFalse($result['path'] === 'photo.' . $ext);

            $storedPath = $upload->directory() . '/' . $result['path'];
            assertTrue(is_file($storedPath));
            assertSame($content, file_get_contents($storedPath));

            $publicDir = realpath(BASE_PATH . '/public');
            $uploadDir = realpath($upload->directory());
            assertTrue($uploadDir !== false && $publicDir !== false);
            assertFalse(str_starts_with($uploadDir, $publicDir), 'uploads must be outside public');

            assertTrue($upload->delete($result['path']));
            assertFalse(is_file($storedPath));
        } finally {
            @unlink($tmp);
        }
    }
});

test('jpeg extension is accepted for jpeg content', function (): void {
    $upload = new Upload();
    [$file, $tmp] = uploadFixture('photo.jpeg', uploadSample('jpeg'));

    try {
        $result = $upload->store($file);
        assertTrue($result['ok'], (string) $result['error']);
        assertSame('image/jpeg', $result['mime']);
        assertTrue(str_ends_with((string) $result['path'], '.jpeg'));
        assertTrue($upload->delete((string) $result['path']));
    } finally {
        @unlink($tmp);
    }
});

test('oversize file over 2 MB is rejected', function (): void {
    $upload = new Upload();
    $content = str_repeat('a', Upload::MAX_BYTES + 1);
    [$file, $tmp] = uploadFixture('big.txt', $content);
    $before = scandir($upload->directory()) ?: [];

    try {
        $result = $upload->store($file);

        assertFalse($result['ok']);
        assertContains('2 MB', (string) $result['error']);
        assertNull($result['path']);
        assertSame($before, scandir($upload->directory()) ?: []);
    } finally {
        @unlink($tmp);
    }
});

test('disallowed extensions and mime types are rejected', function (): void {
    $upload = new Upload();

    $cases = [
        ['script.php', '<?php echo 1;', 'not allowed'],
        ['page.html', '<html><body>hi</body></html>', 'not allowed'],
        ['evil.txt', uploadSample('png'), 'does not match'],
        ['fake.png', 'plain text content', 'does not match'],
    ];

    foreach ($cases as [$name, $content, $expectedError]) {
        [$file, $tmp] = uploadFixture($name, $content);
        try {
            $result = $upload->store($file);
            assertFalse($result['ok'], $name);
            assertContains($expectedError, strtolower((string) $result['error']));
            assertNull($result['path']);
        } finally {
            @unlink($tmp);
        }
    }
});

test('upload php error statuses are reported', function (): void {
    $upload = new Upload();

    $tooBig = $upload->store(['name' => 'a.txt', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0]);
    assertFalse($tooBig['ok']);
    assertContains('2 MB', (string) $tooBig['error']);

    $noFile = $upload->store(['name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0]);
    assertFalse($noFile['ok']);

    $missingTmp = $upload->store([
        'name' => 'a.txt',
        'tmp_name' => sys_get_temp_dir() . '/definitely-missing-' . bin2hex(random_bytes(4)),
        'error' => UPLOAD_ERR_OK,
        'size' => 1,
    ]);
    assertFalse($missingTmp['ok']);
    assertContains('failed', strtolower((string) $missingTmp['error']));
});

test('delete removes stored file and rejects path traversal', function (): void {
    $upload = new Upload();
    [$file, $tmp] = uploadFixture('note.txt', uploadSample('txt'));

    try {
        $result = $upload->store($file);
        assertTrue($result['ok']);
        $storedPath = $upload->directory() . '/' . $result['path'];
        assertTrue(is_file($storedPath));

        assertTrue($upload->delete((string) $result['path']));
        assertFalse(is_file($storedPath));
        assertFalse($upload->delete((string) $result['path']));

        assertNull($upload->resolve('../public/index.php'));
        assertFalse($upload->delete('../public/index.php'));
        assertTrue(is_file(BASE_PATH . '/public/index.php'));
    } finally {
        @unlink($tmp);
    }
});
