<?php

declare(strict_types=1);

if (($argv[1] ?? null) === 'test' || ($argv[1] ?? null) === '--test') {
    putenv('APP_ENV=test');
}

require __DIR__ . '/../src/bootstrap.php';

use App\Config;
use App\Database;
use App\Migrator;

Migrator::run(Database::pdo(), BASE_PATH . '/database/schema.sql');

echo 'Migration complete for database ' . Config::get('DB_NAME') . PHP_EOL;
