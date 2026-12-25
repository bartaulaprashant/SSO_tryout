<?php

declare(strict_types=1);

putenv('APP_ENV=test');

require __DIR__ . '/../src/bootstrap.php';

use App\Config;
use App\Database;
use App\Migrator;

final class AssertionFailure extends RuntimeException
{
}

/** @var array<int, array{name: string, fn: callable}> $__tests */
$__tests = [];

function test(string $name, callable $fn): void
{
    global $__tests;
    $__tests[] = ['name' => $name, 'fn' => $fn];
}

function fail(string $message): never
{
    throw new AssertionFailure($message);
}

function assertTrue(mixed $value, string $message = ''): void
{
    if ($value !== true) {
        fail($message !== '' ? $message : 'Expected true, got ' . var_export($value, true));
    }
}

function assertFalse(mixed $value, string $message = ''): void
{
    if ($value !== false) {
        fail($message !== '' ? $message : 'Expected false, got ' . var_export($value, true));
    }
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        fail($message !== '' ? $message : sprintf(
            'Expected %s, got %s',
            var_export($expected, true),
            var_export($actual, true)
        ));
    }
}

function assertContains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        fail($message !== '' ? $message : sprintf(
            'Expected %s to contain %s',
            var_export($haystack, true),
            var_export($needle, true)
        ));
    }
}

function assertNull(mixed $value, string $message = ''): void
{
    if ($value !== null) {
        fail($message !== '' ? $message : 'Expected null, got ' . var_export($value, true));
    }
}

function assertNotNull(mixed $value, string $message = ''): void
{
    if ($value === null) {
        fail($message !== '' ? $message : 'Expected non-null value');
    }
}

function assertThrows(callable $fn, string $class = Throwable::class, ?string $messageContains = null): Throwable
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!$e instanceof $class) {
            fail(sprintf('Expected %s, got %s: %s', $class, $e::class, $e->getMessage()));
        }
        if ($messageContains !== null && !str_contains($e->getMessage(), $messageContains)) {
            fail(sprintf(
                'Expected exception message to contain %s, got %s',
                var_export($messageContains, true),
                var_export($e->getMessage(), true)
            ));
        }

        return $e;
    }

    fail(sprintf('Expected %s to be thrown, nothing was thrown', $class));
}

function __removeDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }

    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $dir . '/' . $entry;
        is_dir($path) ? __removeDir($path) : @unlink($path);
    }
    @rmdir($dir);
}

$testsDir = BASE_PATH . '/tests';
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--dir=')) {
        $testsDir = substr($arg, 6);
    }
}

Migrator::run(Database::pdo(), BASE_PATH . '/database/schema.sql');
Database::pdo()->exec('TRUNCATE users, remember_tokens, notes, password_reset_otps RESTART IDENTITY CASCADE');

require __DIR__ . '/helpers.php';

$testUploads = BASE_PATH . '/' . Config::get('UPLOAD_DIR', 'storage/test-uploads');
if (is_dir($testUploads)) {
    foreach (scandir($testUploads) ?: [] as $entry) {
        if ($entry !== '.' && $entry !== '..' && is_file($testUploads . '/' . $entry)) {
            @unlink($testUploads . '/' . $entry);
        }
    }
} else {
    @mkdir($testUploads, 0775, true);
}

$files = glob(rtrim($testsDir, '/') . '/*Test.php') ?: [];
sort($files);

foreach ($files as $file) {
    require $file;
}

$passed = 0;
$failed = 0;

foreach ($__tests as $case) {
    try {
        ($case['fn'])();
        $passed++;
        echo 'PASS ' . $case['name'] . PHP_EOL;
    } catch (Throwable $e) {
        $failed++;
        echo 'FAIL ' . $case['name'] . ': ' . $e->getMessage() . PHP_EOL;
    }
}

echo sprintf('%d passed, %d failed', $passed, $failed) . PHP_EOL;

if ($failed > 0) {
    exit(1);
}

if (is_dir($testUploads)) {
    __removeDir($testUploads);
}
