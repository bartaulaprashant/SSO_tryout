<?php

declare(strict_types=1);

namespace App;

use App\Repositories\UserRepository;
use PDOException;

final class Auth
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    /**
     * @return array{ok: bool, errors: array<string, array<int, string>>, user_id: int|null}
     */
    public function register(string $username, string $password, string $passwordConfirmation): array
    {
        $validator = new Validator([
            'username' => $username,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ]);

        $validator
            ->required('username', 'Username')
            ->length('username', 3, 30, 'Username')
            ->pattern('username', '/^[A-Za-z0-9_]+$/', 'Username may contain only letters, numbers, and underscores.')
            ->required('password', 'Password')
            ->length('password', 8, 200, 'Password')
            ->same('password_confirmation', 'password', 'Passwords do not match.');

        $errors = $validator->errors();

        if ($errors === [] && $this->users->findByUsername($username) !== null) {
            $errors['username'][] = 'Username is already taken.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'user_id' => null];
        }

        try {
            $id = $this->users->create($username, password_hash($password, PASSWORD_DEFAULT));
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23505') {
                return [
                    'ok' => false,
                    'errors' => ['username' => ['Username is already taken.']],
                    'user_id' => null,
                ];
            }
            throw $e;
        }

        return ['ok' => true, 'errors' => [], 'user_id' => $id];
    }

    public function attempt(string $username, string $password): bool
    {
        $user = $this->users->findByUsername($username);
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
    }

    public function logout(): void
    {
        $_SESSION ??= [];
        unset($_SESSION['user_id']);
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

        return $this->users->findById($id);
    }
}
