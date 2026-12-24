<?php

declare(strict_types=1);

use App\Database;
use App\Migrator;

test('migration creates users remember_tokens and notes tables', function (): void {
    $pdo = Database::pdo();
    Migrator::run($pdo, BASE_PATH . '/database/schema.sql');

    $rows = $pdo->query(
        "SELECT table_name FROM information_schema.tables
         WHERE table_schema = 'public' AND table_name IN ('users', 'remember_tokens', 'notes')"
    )->fetchAll(PDO::FETCH_COLUMN);

    sort($rows);
    assertSame(['notes', 'remember_tokens', 'users'], $rows);
});

test('migration creates expected columns', function (): void {
    $pdo = Database::pdo();
    Migrator::run($pdo, BASE_PATH . '/database/schema.sql');

    $columns = $pdo->query(
        "SELECT column_name FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = 'notes'"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach (['id', 'user_id', 'title', 'body', 'attachment_path', 'attachment_name',
              'attachment_mime', 'attachment_size', 'created_at', 'updated_at'] as $column) {
        assertTrue(in_array($column, $columns, true), "Missing notes column: {$column}");
    }
});

test('running migration twice succeeds', function (): void {
    $pdo = Database::pdo();

    Migrator::run($pdo, BASE_PATH . '/database/schema.sql');
    Migrator::run($pdo, BASE_PATH . '/database/schema.sql');

    $count = (int) $pdo->query(
        "SELECT count(*) FROM information_schema.tables
         WHERE table_schema = 'public' AND table_name IN ('users', 'remember_tokens', 'notes')"
    )->fetchColumn();

    assertSame(3, $count);
});
