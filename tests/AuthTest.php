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

test('registration validation rejects bad username short password and mismatch', function (): void {
    $auth = testAuth();

    $r1 = $auth->register('ab', 'password123', 'password123');
    assertFalse($r1['ok']);
    assertTrue(isset($r1['errors']['username']));

    $r2 = $auth->register('bad name', 'password123', 'password123');
    assertFalse($r2['ok']);
    assertTrue(isset($r2['errors']['username']));

    $r3 = $auth->register('valid_name', 'short', 'short');
    assertFalse($r3['ok']);
    assertTrue(isset($r3['errors']['password']));

    $r4 = $auth->register('valid_name', 'password123', 'different123');
    assertFalse($r4['ok']);
    assertTrue(isset($r4['errors']['password_confirmation']));
});

test('registration stores hashed password never plaintext', function (): void {
    $auth = testAuth();
    $plain = 'secret-pass-123';

    $result = $auth->register('alice', $plain, $plain);

    assertTrue($result['ok']);
    assertNotNull($result['user_id']);

    $user = (new UserRepository(Database::pdo()))->findById($result['user_id']);
    assertNotNull($user);
    assertSame('alice', $user['username']);
    assertFalse($user['password_hash'] === $plain);
    assertTrue(password_verify($plain, (string) $user['password_hash']));
});

test('duplicate username is rejected', function (): void {
    $auth = testAuth();

    $first = $auth->register('bob', 'password123', 'password123');
    assertTrue($first['ok']);

    $second = $auth->register('bob', 'password456', 'password456');
    assertFalse($second['ok']);
    assertContains('already taken', $second['errors']['username'][0]);
});

test('login succeeds with correct credentials and sets auth state', function (): void {
    $auth = testAuth();
    $result = $auth->register('carol', 'password123', 'password123');

    assertTrue($auth->attempt('carol', 'password123'));
    assertTrue($auth->check());
    assertSame($result['user_id'], $auth->id());
    assertSame('carol', $auth->user()['username']);
});

test('login fails with wrong password or unknown user', function (): void {
    $auth = testAuth();
    $auth->register('dave', 'password123', 'password123');

    assertFalse($auth->attempt('dave', 'wrong-password'));
    assertFalse($auth->check());
    assertNull($auth->user());

    assertFalse($auth->attempt('nobody', 'password123'));
    assertFalse($auth->check());
});

test('logout clears auth state', function (): void {
    $auth = testAuth();
    $auth->register('erin', 'password123', 'password123');
    $auth->attempt('erin', 'password123');
    assertTrue($auth->check());

    $auth->logout();

    assertFalse($auth->check());
    assertNull($auth->user());
    assertNull($auth->id());
});

test('loginById logs in existing user and rejects missing id', function (): void {
    $auth = testAuth();
    $result = $auth->register('frank', 'password123', 'password123');
    $auth->logout();

    assertFalse($auth->loginById(999999));
    assertFalse($auth->check());

    assertTrue($auth->loginById((int) $result['user_id']));
    assertSame('frank', $auth->user()['username']);
});
