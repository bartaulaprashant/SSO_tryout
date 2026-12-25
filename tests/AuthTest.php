<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Repositories\UserRepository;

function testAuth(): Auth
{
    $_SESSION = [];

    return new Auth(new UserRepository(Database::pdo()));
}

test('login succeeds with username and keeps password hashed', function (): void {
    $auth = testAuth();
    $plain = 'secret-pass-123';
    $userId = createVerifiedTestUser('alice', $plain);

    $user = (new UserRepository(Database::pdo()))->findById($userId);
    assertNotNull($user);
    assertSame('alice', $user['username']);
    assertFalse($user['password_hash'] === $plain);
    assertTrue(password_verify($plain, (string) $user['password_hash']));
    assertNotNull($user['email_verified_at']);

    assertTrue($auth->attempt('alice', $plain));
    assertTrue($auth->check());
    assertSame($userId, $auth->id());
    assertSame('alice', $auth->user()['username']);
});

test('login succeeds with email case-insensitively', function (): void {
    $auth = testAuth();
    $userId = createVerifiedTestUser('bob', 'password123', 'Bob.User@Example.Test');

    assertTrue($auth->attempt('bob.user@example.test', 'password123'));
    assertSame($userId, $auth->id());
    assertSame('bob', $auth->user()['username']);

    $auth->logout();
    assertTrue($auth->attempt('  BOB.USER@EXAMPLE.TEST ', 'password123'));
    assertSame($userId, $auth->id());
});

test('login fails with wrong password, unknown user, or google-only account', function (): void {
    $auth = testAuth();
    createVerifiedTestUser('dave');

    assertFalse($auth->attempt('dave', 'wrong-password'));
    assertFalse($auth->check());
    assertNull($auth->user());

    assertFalse($auth->attempt('nobody', 'password123'));
    assertFalse($auth->check());

    $pdo = Database::pdo();
    $pdo->prepare(
        "INSERT INTO users (username, password_hash, email, google_sub, email_verified_at)
         VALUES ('googleonly', NULL, 'googleonly@example.test', 'sub-googleonly', now())"
    )->execute();
    assertFalse($auth->attempt('googleonly', 'password123'));
    assertFalse($auth->attempt('googleonly@example.test', ''));
});

test('logout clears auth state', function (): void {
    $auth = testAuth();
    loginVerifiedTestUser($auth, 'erin');
    assertTrue($auth->check());

    $auth->logout();

    assertFalse($auth->check());
    assertNull($auth->user());
    assertNull($auth->id());
});

test('loginById logs in existing user and rejects missing id', function (): void {
    $auth = testAuth();
    $userId = loginVerifiedTestUser($auth, 'frank');
    $auth->logout();

    assertFalse($auth->loginById(999999));
    assertFalse($auth->check());

    assertTrue($auth->loginById($userId));
    assertSame('frank', $auth->user()['username']);
});

test('session is rejected when session_version changes after password reset', function (): void {
    $auth = testAuth();
    $userId = loginVerifiedTestUser($auth, 'grace');
    assertTrue($auth->check());

    (new UserRepository(Database::pdo()))->updatePasswordAndBumpSessionVersion(
        $userId,
        password_hash('new-password-123', PASSWORD_DEFAULT)
    );

    assertFalse($auth->check());
    assertNull($auth->user());
    assertNull($auth->id());
});
