<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, username, password_hash, email, google_sub, created_at FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, password_hash, email, google_sub, created_at FROM users WHERE username = :username'
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByGoogleSub(string $googleSub): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, password_hash, email, google_sub, created_at FROM users WHERE google_sub = :google_sub'
        );
        $stmt->execute(['google_sub' => $googleSub]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, password_hash, email, google_sub, created_at FROM users WHERE lower(email) = :email'
        );
        $stmt->execute(['email' => strtolower($email)]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(string $username, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, password_hash) VALUES (:username, :password_hash) RETURNING id'
        );
        $stmt->execute(['username' => $username, 'password_hash' => $passwordHash]);

        return (int) $stmt->fetchColumn();
    }

    public function createGoogleUser(string $username, string $email, string $googleSub): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, password_hash, email, google_sub)
             VALUES (:username, NULL, :email, :google_sub) RETURNING id'
        );
        $stmt->execute([
            'username' => $username,
            'email' => strtolower($email),
            'google_sub' => $googleSub,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function linkGoogleSub(int $userId, string $googleSub): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET google_sub = :google_sub WHERE id = :id AND google_sub IS NULL'
        );
        $stmt->execute(['google_sub' => $googleSub, 'id' => $userId]);

        return $stmt->rowCount() === 1;
    }
}
