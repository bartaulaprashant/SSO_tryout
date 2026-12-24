<?php

declare(strict_types=1);

use App\Database;
use App\RememberMe;
use App\Repositories\RememberTokenRepository;
use App\Repositories\UserRepository;

function testRememberSetup(): array
{
    $pdo = Database::pdo();
    $users = new UserRepository($pdo);
    $tokens = new RememberTokenRepository($pdo);
    $userId = $users->create('remember_user_' . bin2hex(random_bytes(4)), password_hash('password123', PASSWORD_DEFAULT));

    return [new RememberMe($tokens), $tokens, $userId];
}

test('remember-me issues selector validator cookie and stores hash only', function (): void {
    [$rm, $tokens, $userId] = testRememberSetup();

    $cookie = $rm->issue($userId);

    $parts = explode(':', $cookie);
    assertSame(2, count($parts));
    [$selector, $validator] = $parts;
    assertSame(32, strlen($selector));
    assertSame(64, strlen($validator));

    $row = $tokens->findBySelector($selector);
    assertNotNull($row);
    assertSame($userId, (int) $row['user_id']);
    assertSame(hash('sha256', $validator), $row['token_hash']);
    assertFalse($row['token_hash'] === $validator);
});

test('remember-me token expiry is about 30 days ahead', function (): void {
    [$rm, $tokens, $userId] = testRememberSetup();

    $cookie = $rm->issue($userId);
    $selector = explode(':', $cookie)[0];
    $row = $tokens->findBySelector($selector);

    $expires = new DateTimeImmutable((string) $row['expires_at']);
    $now = new DateTimeImmutable();
    $days = ($expires->getTimestamp() - $now->getTimestamp()) / 86400;

    assertTrue($days > 29.5 && $days <= 30.1, "Expected ~30 days, got {$days}");
});

test('remember-me validates and rotates token', function (): void {
    [$rm, $tokens, $userId] = testRememberSetup();
    $cookie = $rm->issue($userId);

    $result = $rm->validate($cookie);

    assertNotNull($result);
    assertSame($userId, $result['user_id']);
    assertFalse($result['cookie'] === $cookie);

    $oldSelector = explode(':', $cookie)[0];
    $newSelector = explode(':', $result['cookie'])[0];
    assertNull($tokens->findBySelector($oldSelector));
    assertNotNull($tokens->findBySelector($newSelector));

    assertNull($rm->validate($cookie));
});

test('remember-me rejects malformed and tampered cookies', function (): void {
    [$rm, $tokens, $userId] = testRememberSetup();
    $cookie = $rm->issue($userId);
    [$selector, $validator] = explode(':', $cookie);

    assertNull($rm->validate(''));
    assertNull($rm->validate('no-separator'));
    assertNull($rm->validate($selector . ':'));
    assertNull($rm->validate($selector . ':' . str_repeat('a', strlen($validator))));
    assertNull($rm->validate('unknown-selector:' . $validator));
});

test('remember-me rejects expired token and removes it', function (): void {
    [$rm, $tokens, $userId] = testRememberSetup();
    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $past = (new DateTimeImmutable('-1 day'))->format('Y-m-d H:i:sP');
    $tokens->create($userId, $selector, hash('sha256', $validator), $past);

    assertNull($rm->validate($selector . ':' . $validator));
    assertNull($tokens->findBySelector($selector));
});

test('remember-me revoke removes token by cookie', function (): void {
    [$rm, $tokens, $userId] = testRememberSetup();
    $cookie = $rm->issue($userId);

    $rm->revoke($cookie);

    assertNull($rm->validate($cookie));
    assertNull($tokens->findBySelector(explode(':', $cookie)[0]));
});

test('remember-me revokeAllForUser removes all user tokens', function (): void {
    [$rm, $tokens, $userId] = testRememberSetup();
    $first = $rm->issue($userId);
    $second = $rm->issue($userId);

    $rm->revokeAllForUser($userId);

    assertNull($tokens->findBySelector(explode(':', $first)[0]));
    assertNull($tokens->findBySelector(explode(':', $second)[0]));
});
