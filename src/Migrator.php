<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Migrator
{
    public static function run(PDO $pdo, string $schemaFile): void
    {
        $sql = file_get_contents($schemaFile);
        if ($sql === false) {
            throw new RuntimeException("Cannot read schema file: {$schemaFile}");
        }

        $pdo->exec($sql);
    }
}
