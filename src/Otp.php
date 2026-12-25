<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

final class Otp
{
    public const TTL_SECONDS = 600;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_ATTEMPTS = 5;

    public function generate(): string
    {
        return sprintf('%06d', random_int(0, 999999));
    }

    public function hash(string $code): string
    {
        return password_hash($code, PASSWORD_DEFAULT);
    }

    public function verify(string $code, string $hash): bool
    {
        if ($hash === '' || preg_match('/^\d{6}$/', $code) !== 1) {
            return false;
        }

        return password_verify($code, $hash);
    }

    public function expiresAt(): string
    {
        return (new DateTimeImmutable('+' . self::TTL_SECONDS . ' seconds'))->format('Y-m-d H:i:sP');
    }

    public function expiresTimestamp(): int
    {
        return time() + self::TTL_SECONDS;
    }

    public function resendTimestamp(): int
    {
        return time() + self::RESEND_COOLDOWN_SECONDS;
    }
}
