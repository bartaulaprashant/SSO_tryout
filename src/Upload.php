<?php

declare(strict_types=1);

namespace App;

use finfo;
use RuntimeException;

final class Upload
{
    public const MAX_BYTES = 2097152;

    /** @var array<string, string> */
    private const ALLOWED = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
    ];

    private string $directory;

    public function __construct(?string $directory = null, private readonly int $maxBytes = self::MAX_BYTES)
    {
        $dir = $directory ?? (string) Config::get('UPLOAD_DIR', 'storage/uploads');
        if (!str_starts_with($dir, '/')) {
            $dir = BASE_PATH . '/' . $dir;
        }
        $this->directory = rtrim($dir, '/');
    }

    public function directory(): string
    {
        return $this->directory;
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok: bool, error: string|null, path: string|null, name: string|null, mime: string|null, size: int|null}
     */
    public function store(array $file): array
    {
        $code = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if (in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return self::failure('File is too large (max 2 MB).');
        }
        if ($code === UPLOAD_ERR_NO_FILE) {
            return self::failure('No file uploaded.');
        }
        if ($code !== UPLOAD_ERR_OK) {
            return self::failure('File upload failed.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp) || !is_readable($tmp)) {
            return self::failure('File upload failed.');
        }

        $size = filesize($tmp);
        if ($size === false) {
            return self::failure('File upload failed.');
        }
        if ($size > $this->maxBytes) {
            return self::failure('File is too large (max 2 MB).');
        }

        $name = $this->originalName($file['name'] ?? '');
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$extension])) {
            return self::failure('File type is not allowed.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if (!is_string($mime) || !in_array($mime, self::ALLOWED, true)) {
            return self::failure('File type is not allowed.');
        }
        if (self::ALLOWED[$extension] !== $mime) {
            return self::failure('File type does not match its extension.');
        }

        if (!is_dir($this->directory)
            && !@mkdir($this->directory, 0775, true)
            && !is_dir($this->directory)
        ) {
            throw new RuntimeException('Cannot create upload directory');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $this->directory . '/' . $storedName;

        if (is_uploaded_file($tmp)) {
            if (!move_uploaded_file($tmp, $destination)) {
                return self::failure('File upload failed.');
            }
        } elseif (!@copy($tmp, $destination)) {
            return self::failure('File upload failed.');
        }

        return [
            'ok' => true,
            'error' => null,
            'path' => $storedName,
            'name' => $name,
            'mime' => $mime,
            'size' => $size,
        ];
    }

    public function resolve(string $storedName): ?string
    {
        if ($storedName === ''
            || str_contains($storedName, '/')
            || str_contains($storedName, '\\')
            || str_contains($storedName, '..')
        ) {
            return null;
        }

        return $this->directory . '/' . $storedName;
    }

    public function delete(string $storedName): bool
    {
        $path = $this->resolve($storedName);
        if ($path === null || !is_file($path)) {
            return false;
        }

        return @unlink($path);
    }

    private function originalName(mixed $name): string
    {
        $name = is_string($name) ? $name : '';
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = preg_replace('/[\x00-\x1F\x7F"\\\\]/', '', $name) ?? '';
        $name = trim($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return 'file';
        }

        return strlen($name) > 255 ? substr($name, 0, 255) : $name;
    }

    /**
     * @return array{ok: bool, error: string|null, path: null, name: null, mime: null, size: null}
     */
    private static function failure(string $message): array
    {
        return [
            'ok' => false,
            'error' => $message,
            'path' => null,
            'name' => null,
            'mime' => null,
            'size' => null,
        ];
    }
}
