<?php

declare(strict_types=1);

use App\Database;
use App\Migrator;

test('migration creates users remember_tokens notes and password_reset_otps tables', function (): void {
    $pdo = Database::pdo();
    Migrator::run($pdo, BASE_PATH . '/database/schema.sql');

    $rows = $pdo->query(
        "SELECT table_name FROM information_schema.tables
         WHERE table_schema = 'public'
           AND table_name IN ('users', 'remember_tokens', 'notes', 'password_reset_otps')"
    )->fetchAll(PDO::FETCH_COLUMN);

    sort($rows);
    assertSame(['notes', 'password_reset_otps', 'remember_tokens', 'users'], $rows);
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

    $userColumns = $pdo->query(
        "SELECT column_name FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = 'users'"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach (['email', 'google_sub', 'email_verified_at', 'session_version'] as $column) {
        assertTrue(in_array($column, $userColumns, true), "Missing users column: {$column}");
    }

    $resetColumns = $pdo->query(
        "SELECT column_name FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = 'password_reset_otps'"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach (['id', 'user_id', 'otp_hash', 'expires_at', 'attempts', 'last_sent_at', 'created_at'] as $column) {
        assertTrue(in_array($column, $resetColumns, true), "Missing password_reset_otps column: {$column}");
    }
});

test('running migration twice succeeds', function (): void {
    $pdo = Database::pdo();

    Migrator::run($pdo, BASE_PATH . '/database/schema.sql');
    Migrator::run($pdo, BASE_PATH . '/database/schema.sql');

    $count = (int) $pdo->query(
        "SELECT count(*) FROM information_schema.tables
         WHERE table_schema = 'public'
           AND table_name IN ('users', 'remember_tokens', 'notes', 'password_reset_otps')"
    )->fetchColumn();

    assertSame(4, $count);
});
