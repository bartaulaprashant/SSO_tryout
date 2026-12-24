<?php

declare(strict_types=1);

namespace App;

use App\Repositories\RememberTokenRepository;
use DateTimeImmutable;

final class RememberMe
{
    public const COOKIE_NAME = 'remember_me';

    public function __construct(
        private readonly RememberTokenRepository $tokens,
        private readonly int $ttlDays = 30
    ) {
    }

    public function issue(int $userId): string
    {
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $expiresAt = (new DateTimeImmutable("+{$this->ttlDays} days"))
            ->format('Y-m-d H:i:sP');

        $this->tokens->create(
            $userId,
            $selector,
            hash('sha256', $validator),
            $expiresAt
        );

        return $selector . ':' . $validator;
    }

    /**
     * Validates the cookie value and rotates the token.
     *
     * @return array{user_id: int, cookie: string}|null
     */
    public function validate(string $cookieValue): ?array
    {
        $parsed = $this->parse($cookieValue);
        if ($parsed === null) {
            return null;
        }

        $row = $this->tokens->findBySelector($parsed['selector']);
        if ($row === null) {
            return null;
        }

        $expiresAt = new DateTimeImmutable((string) $row['expires_at']);
        if ($expiresAt <= new DateTimeImmutable()) {
            $this->tokens->deleteBySelector($parsed['selector']);

            return null;
        }

        if (!hash_equals((string) $row['token_hash'], hash('sha256', $parsed['validator']))) {
            return null;
        }

        $userId = (int) $row['user_id'];
        $this->tokens->deleteBySelector($parsed['selector']);

        return [
            'user_id' => $userId,
            'cookie' => $this->issue($userId),
        ];
    }

    public function revoke(string $cookieValue): void
    {
        $parsed = $this->parse($cookieValue);
        if ($parsed !== null) {
            $this->tokens->deleteBySelector($parsed['selector']);
        }
    }

    public function revokeAllForUser(int $userId): void
    {
        $this->tokens->deleteByUserId($userId);
    }

    public function cookieName(): string
    {
        return self::COOKIE_NAME;
    }

    public function setCookie(string $value): void
    {
        if (headers_sent()) {
            return;
        }

        setcookie(self::COOKIE_NAME, $value, [
            'expires' => time() + $this->ttlDays * 86400,
            'path' => '/',
            'secure' => $this->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $value;
    }

    public function clearCookie(): void
    {
        if (!headers_sent()) {
            setcookie(self::COOKIE_NAME, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => $this->isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE[self::COOKIE_NAME]);
    }

    /** @return array{selector: string, validator: string}|null */
    private function parse(string $cookieValue): ?array
    {
        $parts = explode(':', $cookieValue, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        return ['selector' => $parts[0], 'validator' => $parts[1]];
    }

    private function isSecure(): bool
    {
        return ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') === '443';
    }
}
