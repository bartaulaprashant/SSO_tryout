<?php

declare(strict_types=1);

use App\Config;

test('config reads env values and applies defaults', function (): void {
    Config::set('TEST_STRING', 'hello');
    Config::set('TEST_BOOL', 'true');
    Config::set('TEST_INT', '42');

    assertSame('hello', Config::get('TEST_STRING'));
    assertSame('fallback', Config::get('TEST_MISSING', 'fallback'));
    assertNull(Config::get('TEST_MISSING'));
    assertTrue(Config::bool('TEST_BOOL'));
    assertFalse(Config::bool('TEST_MISSING_BOOL'));
    assertSame(42, Config::int('TEST_INT'));
    assertSame(7, Config::int('TEST_MISSING_INT', 7));
});

test('config load parses dotenv file with comments and quotes', function (): void {
    $file = sys_get_temp_dir() . '/notes_env_test_' . getmypid();
    file_put_contents($file, "# comment\n\nLOAD_QUOTED=\"quoted value\"\nLOAD_SINGLE='single'\nLOAD_PLAIN=plain\n");

    try {
        Config::load($file);

        assertSame('quoted value', Config::get('LOAD_QUOTED'));
        assertSame('single', Config::get('LOAD_SINGLE'));
        assertSame('plain', Config::get('LOAD_PLAIN'));
    } finally {
        @unlink($file);
    }
});

test('test environment selects test database and upload directory', function (): void {
    assertSame('test', Config::get('APP_ENV'));
    assertSame('basic_php_app_test', Config::get('DB_NAME'));
    assertSame('storage/test-uploads', Config::get('UPLOAD_DIR'));
});
