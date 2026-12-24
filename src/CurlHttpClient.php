<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class CurlHttpClient implements HttpClient
{
    /**
     * @param array<int, string> $headers
     * @return array{status: int, body: string}
     */
    public function send(string $method, string $url, array $headers, string $body): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP curl extension is required for Google sign-in.');
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Unable to initialize a cURL handle.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if ($method !== 'GET') {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($handle, $options);

        $responseBody = curl_exec($handle);
        if ($responseBody === false) {
            throw new RuntimeException('HTTP request failed: ' . curl_error($handle));
        }

        return [
            'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            'body' => (string) $responseBody,
        ];
    }
}
