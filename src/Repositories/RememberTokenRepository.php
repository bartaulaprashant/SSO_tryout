<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class RememberTokenRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, string $selector, string $tokenHash, string $expiresAt): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
             VALUES (:user_id, :selector, :token_hash, :expires_at)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'selector' => $selector,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function findBySelector(string $selector): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, selector, token_hash, expires_at, created_at
             FROM remember_tokens WHERE selector = :selector'
        );
        $stmt->execute(['selector' => $selector]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function deleteBySelector(string $selector): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE selector = :selector');
        $stmt->execute(['selector' => $selector]);
    }

    public function deleteByUserId(int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }
}
