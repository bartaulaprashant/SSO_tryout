<?php

declare(strict_types=1);

namespace App;

final class Request
{
    /** @var array<string, mixed>|null */
    private ?array $parsedBody = null;

    private readonly string $path;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $files
     * @param array<string, string> $headers
     */
    /** @var array<string, string> */
    private readonly array $headers;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $files
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly string $method,
        string $path,
        private readonly array $query = [],
        private readonly string $body = '',
        private readonly array $files = [],
        array $headers = [],
        ?array $parsedBody = null
    ) {
        $this->path = self::normalizePath($path);
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower($name)] = $value;
        }
        $this->headers = $normalized;
        $this->parsedBody = $parsedBody;
    }

    private static function normalizePath(string $path): string
    {
        $path = explode('?', $path, 2)[0];
        if ($path === '' || $path === '/') {
            return '/';
        }

        return '/' . trim($path, '/');
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }
        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['content-length'] = (string) $_SERVER['CONTENT_LENGTH'];
        }

        $body = file_get_contents('php://input');
        if ($body === false) {
            $body = '';
        }

        $formData = $_POST !== [] ? $_POST : null;

        return new self($method, $path, $_GET, $body, $_FILES, $headers, $formData);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function queryAll(): array
    {
        return $this->query;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $data = $this->bodyData();

        return $data[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function inputAll(): array
    {
        return $this->bodyData();
    }

    public function file(string $key): mixed
    {
        return $this->files[$key] ?? null;
    }

    /** @return array<string, mixed> */
    public function files(): array
    {
        return $this->files;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function isJson(): bool
    {
        $type = strtolower($this->header('content-type', '') ?? '');

        return str_contains($type, 'application/json');
    }

    /** @return array<string, mixed> */
    private function bodyData(): array
    {
        if ($this->parsedBody !== null) {
            return $this->parsedBody;
        }

        if ($this->body === '') {
            return $this->parsedBody = [];
        }

        if ($this->isJson()) {
            $decoded = json_decode($this->body, true);

            return $this->parsedBody = is_array($decoded) ? $decoded : [];
        }

        $parsed = [];
        parse_str($this->body, $parsed);

        return $this->parsedBody = $parsed;
    }

    public function withPath(string $path): self
    {
        return new self(
            $this->method,
            $path,
            $this->query,
            $this->body,
            $this->files,
            $this->headers
        );
    }
}
