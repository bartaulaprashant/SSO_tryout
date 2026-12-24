<?php

declare(strict_types=1);

namespace App;

final class Response
{
    /** @var array<string, string> */
    private array $headers = [];

    public function __construct(
        private string $body = '',
        private int $status = 200
    ) {
    }

    public function html(string $body, int $status = 200): self
    {
        $this->body = $body;
        $this->status = $status;
        $this->header('Content-Type', 'text/html; charset=UTF-8');

        return $this;
    }

    /** @param array<string, mixed> $data */
    public function json(array $data, int $status = 200): self
    {
        $this->body = json_encode(
            $data,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
        $this->status = $status;
        $this->header('Content-Type', 'application/json; charset=UTF-8');

        return $this;
    }

    public function redirect(string $url, int $status = 302): self
    {
        $this->body = '';
        $this->status = $status;
        $this->header('Location', $url);

        return $this;
    }

    public function file(string $content, string $contentType, string $downloadName): self
    {
        $safe = trim(str_replace(['"', '\\', "\r", "\n"], '', $downloadName));
        if ($safe === '') {
            $safe = 'file';
        }

        $this->body = $content;
        $this->status = 200;
        $this->header('Content-Type', $contentType);
        $this->header(
            'Content-Disposition',
            'attachment; filename="' . $safe . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName)
        );
        $this->header('X-Content-Type-Options', 'nosniff');
        $this->header('Content-Length', (string) strlen($content));

        return $this;
    }

    public function status(int $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function header(string $name, string $value): self
    {
        $this->headers[strtolower($name)] = $value;

        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getHeader(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }
}
