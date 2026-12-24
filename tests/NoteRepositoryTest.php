<?php

declare(strict_types=1);

use App\Database;
use App\Repositories\NoteRepository;
use App\Repositories\UserRepository;

function testNoteRepoSetup(): array
{
    $pdo = Database::pdo();
    $users = new UserRepository($pdo);
    $notes = new NoteRepository($pdo);
    $suffix = bin2hex(random_bytes(4));
    $userA = $users->create('note_a_' . $suffix, password_hash('password123', PASSWORD_DEFAULT));
    $userB = $users->create('note_b_' . $suffix, password_hash('password123', PASSWORD_DEFAULT));

    return [$notes, $userA, $userB];
}

test('note create find update delete work for owner', function (): void {
    [$notes, $userA] = testNoteRepoSetup();

    $id = $notes->create($userA, 'First title', 'First body');
    assertTrue($id > 0);

    $row = $notes->findForUser($id, $userA);
    assertNotNull($row);
    assertSame($userA, (int) $row['user_id']);
    assertSame('First title', $row['title']);
    assertSame('First body', $row['body']);
    assertNotNull($row['created_at']);
    assertNotNull($row['updated_at']);

    assertTrue($notes->updateForUser($id, $userA, 'Second title', 'Second body'));
    $updated = $notes->findForUser($id, $userA);
    assertSame('Second title', $updated['title']);
    assertSame('Second body', $updated['body']);

    assertTrue($notes->deleteForUser($id, $userA));
    assertNull($notes->findForUser($id, $userA));
});

test('note list is newest first', function (): void {
    [$notes, $userA] = testNoteRepoSetup();

    $first = $notes->create($userA, 'One', 'Body 1');
    $second = $notes->create($userA, 'Two', 'Body 2');
    $third = $notes->create($userA, 'Three', 'Body 3');

    $ids = array_map(static fn (array $n): int => (int) $n['id'], $notes->listForUser($userA));
    assertSame([$third, $second, $first], $ids);
});

test('note update refreshes updated_at', function (): void {
    [$notes, $userA] = testNoteRepoSetup();
    $id = $notes->create($userA, 'Original', 'Body');
    $before = $notes->findForUser($id, $userA);

    usleep(50000);
    $notes->updateForUser($id, $userA, 'Changed', 'Body');

    $after = $notes->findForUser($id, $userA);
    $beforeTime = new DateTimeImmutable((string) $before['updated_at']);
    $afterTime = new DateTimeImmutable((string) $after['updated_at']);
    assertTrue($afterTime > $beforeTime, 'Expected updated_at to increase');
    assertSame('Changed', $after['title']);
});

test('note queries are owner-scoped', function (): void {
    [$notes, $userA, $userB] = testNoteRepoSetup();
    $id = $notes->create($userA, 'Private note', 'Secret body');

    assertNull($notes->findForUser($id, $userB));
    assertFalse($notes->updateForUser($id, $userB, 'Hacked', 'Hacked body'));
    assertFalse($notes->deleteForUser($id, $userB));

    $row = $notes->findForUser($id, $userA);
    assertNotNull($row);
    assertSame('Private note', $row['title']);
    assertSame([], $notes->listForUser($userB));
    assertSame(1, count($notes->listForUser($userA)));
});

test('deleting nonexistent or foreign note has no effect', function (): void {
    [$notes, $userA, $userB] = testNoteRepoSetup();
    $id = $notes->create($userA, 'Keep me', 'Body');

    assertFalse($notes->deleteForUser(99999999, $userA));
    assertFalse($notes->deleteForUser($id, $userB));
    assertNotNull($notes->findForUser($id, $userA));

    assertTrue($notes->deleteForUser($id, $userA));
    assertFalse($notes->deleteForUser($id, $userA));
});
