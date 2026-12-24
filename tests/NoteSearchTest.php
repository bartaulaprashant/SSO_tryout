<?php

declare(strict_types=1);

use App\Database;
use App\Repositories\NoteRepository;
use App\Repositories\UserRepository;

function testSearchSetup(): array
{
    $pdo = Database::pdo();
    $users = new UserRepository($pdo);
    $notes = new NoteRepository($pdo);
    $suffix = bin2hex(random_bytes(4));
    $userA = $users->create('search_a_' . $suffix, password_hash('password123', PASSWORD_DEFAULT));
    $userB = $users->create('search_b_' . $suffix, password_hash('password123', PASSWORD_DEFAULT));

    return [$notes, $userA, $userB];
}

test('search matches title and body case-insensitively', function (): void {
    [$notes, $userA] = testSearchSetup();
    $notes->create($userA, 'PHP Guide', 'Learn arrays');
    $notes->create($userA, 'Cooking', 'Pasta recipes');
    $notes->create($userA, 'Misc', 'Advanced PHP patterns');

    $byTitleAndBody = $notes->searchForUser($userA, 'php', 10, 0);
    assertSame(2, count($byTitleAndBody));
    assertSame(2, $notes->countForUser($userA, 'php'));

    $byBody = $notes->searchForUser($userA, 'PASTA', 10, 0);
    assertSame(1, count($byBody));
    assertSame('Cooking', $byBody[0]['title']);

    $bodyOtherCase = $notes->searchForUser($userA, 'ArRaYs', 10, 0);
    assertSame(1, count($bodyOtherCase));
    assertSame('PHP Guide', $bodyOtherCase[0]['title']);
});

test('empty and whitespace search returns all owner notes newest first', function (): void {
    [$notes, $userA] = testSearchSetup();
    $first = $notes->create($userA, 'One', 'Body');
    $second = $notes->create($userA, 'Two', 'Body');
    $third = $notes->create($userA, 'Three', 'Body');

    $all = $notes->searchForUser($userA, '', 10, 0);
    assertSame([$third, $second, $first], array_map(static fn (array $n): int => (int) $n['id'], $all));
    assertSame(3, $notes->countForUser($userA, ''));

    $blank = $notes->searchForUser($userA, '   ', 10, 0);
    assertSame(3, count($blank));
    assertSame(3, $notes->countForUser($userA, '   '));
});

test('search is owner-scoped', function (): void {
    [$notes, $userA, $userB] = testSearchSetup();
    $notes->create($userA, 'Shared keyword A', 'Body');
    $notes->create($userB, 'Shared keyword B', 'Body');

    $aResults = $notes->searchForUser($userA, 'keyword', 10, 0);
    assertSame(1, count($aResults));
    assertSame('Shared keyword A', $aResults[0]['title']);
    assertSame(1, $notes->countForUser($userA, 'keyword'));

    $bResults = $notes->searchForUser($userB, 'keyword', 10, 0);
    assertSame(1, count($bResults));
    assertSame('Shared keyword B', $bResults[0]['title']);
});

test('special characters percent and underscore are treated literally', function (): void {
    [$notes, $userA] = testSearchSetup();
    $notes->create($userA, '100% complete', 'normal body');
    $notes->create($userA, 'Half done', 'under_score');
    $notes->create($userA, 'Plain', 'underXscore');

    $percent = $notes->searchForUser($userA, '%', 10, 0);
    assertSame(1, count($percent));
    assertSame('100% complete', $percent[0]['title']);
    assertSame(1, $notes->countForUser($userA, '%'));

    $underscore = $notes->searchForUser($userA, '_', 10, 0);
    assertSame(1, count($underscore));
    assertSame('Half done', $underscore[0]['title']);
    assertSame(1, $notes->countForUser($userA, '_'));

    $pattern = $notes->searchForUser($userA, 'under_', 10, 0);
    assertSame(1, count($pattern));
    assertSame('Half done', $pattern[0]['title']);
    assertSame(1, $notes->countForUser($userA, 'under_'));
});

test('pagination slices search results newest first', function (): void {
    [$notes, $userA] = testSearchSetup();
    for ($i = 1; $i <= 12; $i++) {
        $notes->create($userA, sprintf('Paged %02d', $i), 'Body');
    }

    assertSame(12, $notes->countForUser($userA, ''));

    $page1 = $notes->searchForUser($userA, '', 10, 0);
    assertSame(10, count($page1));
    assertSame('Paged 12', $page1[0]['title']);
    assertSame('Paged 03', $page1[9]['title']);

    $page2 = $notes->searchForUser($userA, '', 10, 10);
    assertSame(2, count($page2));
    assertSame('Paged 02', $page2[0]['title']);
    assertSame('Paged 01', $page2[1]['title']);
});
