<?php

declare(strict_types=1);

namespace App;

use App\Repositories\UserRepository;

final class Auth
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function attempt(string $identifier, string $password): bool
    {
        $user = $this->users->findByLogin($identifier);
        if ($user === null) {
            return false;
        }

        $hash = $user['password_hash'] ?? null;
        if (!is_string($hash) || $hash === '' || !password_verify($password, $hash)) {
            return false;
        }

        $this->login($user);

        return true;
    }

    public function loginById(int $userId): bool
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            return false;
        }

        $this->login($user);

        return true;
    }

    /** @param array<string, mixed> $user */
    public function login(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION ??= [];
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['session_version'] = (int) ($user['session_version'] ?? 1);
    }

    public function logout(): void
    {
        $_SESSION ??= [];
        unset($_SESSION['user_id'], $_SESSION['session_version']);
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }
    }

    public function id(): ?int
    {
        $id = $_SESSION['user_id'] ?? null;

        return is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        $id = $this->id();
        if ($id === null) {
            return null;
        }

        $user = $this->users->findById($id);
        if ($user === null) {
            return null;
        }

        $currentVersion = (int) ($user['session_version'] ?? 1);
        $sessionVersion = (int) ($_SESSION['session_version'] ?? 1);
        if ($currentVersion !== $sessionVersion) {
            unset($_SESSION['user_id'], $_SESSION['session_version']);

            return null;
        }

        return $user;
    }
}
