<?php

declare(strict_types=1);

namespace App;

interface HttpClient
{
    /**
     * @param array<int, string> $headers
     * @return array{status: int, body: string}
     */
    public function send(string $method, string $url, array $headers, string $body): array;
}
