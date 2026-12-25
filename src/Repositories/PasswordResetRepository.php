<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PasswordResetRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, otp_hash, expires_at, attempts, last_sent_at, created_at
             FROM password_reset_otps WHERE user_id = :user_id'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function replace(int $userId, string $otpHash, string $expiresAt): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO password_reset_otps (user_id, otp_hash, expires_at, attempts, last_sent_at)
             VALUES (:user_id, :otp_hash, :expires_at, 0, now())
             ON CONFLICT (user_id) DO UPDATE SET
                 otp_hash = EXCLUDED.otp_hash,
                 expires_at = EXCLUDED.expires_at,
                 attempts = 0,
                 last_sent_at = now()'
        );
        $stmt->execute([
            'user_id' => $userId,
            'otp_hash' => $otpHash,
            'expires_at' => $expiresAt,
        ]);
    }

    public function incrementAttempts(int $id): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE password_reset_otps SET attempts = attempts + 1 WHERE id = :id RETURNING attempts'
        );
        $stmt->execute(['id' => $id]);
        $attempts = $stmt->fetchColumn();

        return $attempts === false ? 0 : (int) $attempts;
    }

    public function deleteByUserId(int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM password_reset_otps WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }
}
