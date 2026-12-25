<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    private const COLUMNS = 'id, username, password_hash, email, google_sub, email_verified_at, session_version, created_at';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE username = :username'
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByLogin(string $identifier): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE username = :username OR lower(email) = :email LIMIT 1'
        );
        $stmt->execute([
            'username' => $identifier,
            'email' => strtolower(trim($identifier)),
        ]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByGoogleSub(string $googleSub): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE google_sub = :google_sub'
        );
        $stmt->execute(['google_sub' => $googleSub]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE lower(email) = :email'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);

        return $stmt->fetchColumn() !== false;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE lower(email) = :email');
        $stmt->execute(['email' => strtolower(trim($email))]);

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

    public function createVerified(string $username, string $email, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, password_hash, email, email_verified_at)
             VALUES (:username, :password_hash, :email, now()) RETURNING id'
        );
        $stmt->execute([
            'username' => $username,
            'password_hash' => $passwordHash,
            'email' => strtolower(trim($email)),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function createGoogleUser(string $username, string $email, string $googleSub): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, password_hash, email, google_sub, email_verified_at)
             VALUES (:username, NULL, :email, :google_sub, now()) RETURNING id'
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
            'UPDATE users
             SET google_sub = :google_sub,
                 email_verified_at = COALESCE(email_verified_at, now())
             WHERE id = :id AND google_sub IS NULL'
        );
        $stmt->execute(['google_sub' => $googleSub, 'id' => $userId]);

        return $stmt->rowCount() === 1;
    }

    public function updatePasswordAndBumpSessionVersion(int $userId, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 session_version = session_version + 1
             WHERE id = :id'
        );
        $stmt->execute(['password_hash' => $passwordHash, 'id' => $userId]);
    }
}
