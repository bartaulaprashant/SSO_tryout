<?php

declare(strict_types=1);

use App\Database;

test('database connects to test database', function (): void {
    $pdo = Database::pdo();

    assertSame('pgsql', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));

    $row = $pdo->query('SELECT current_database() AS db, 1 AS one')->fetch();
    assertSame('basic_php_app_test', $row['db']);
    assertSame(1, $row['one']);
});

test('database uses exception error mode and assoc fetch', function (): void {
    $pdo = Database::pdo();

    assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
    assertSame(PDO::FETCH_ASSOC, $pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE));
    assertSame(false, $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES));
});
