<?php

declare(strict_types=1);

namespace App;

final class Csrf
{
    public function token(): string
    {
        $_SESSION ??= [];

        if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf']) || $_SESSION['_csrf'] === '') {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public function validate(?string $token): bool
    {
        $expected = $_SESSION['_csrf'] ?? null;
        if (!is_string($expected) || $expected === '' || $token === null || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    public function check(Request $request): bool
    {
        $provided = $request->header('X-CSRF-Token');
        if ($provided === null) {
            $input = $request->input('_csrf');
            $provided = is_string($input) ? $input : null;
        }

        return $this->validate($provided);
    }
}
