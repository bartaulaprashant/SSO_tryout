<?php

declare(strict_types=1);

namespace App;

final class Flash
{
    public static function add(string $type, string $message): void
    {
        $_SESSION ??= [];
        $_SESSION['_flash'][$type][] = $message;
    }

    /** @return array<string, array<int, string>> */
    public static function pull(): array
    {
        $flash = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return is_array($flash) ? $flash : [];
    }
}
