<?php

declare(strict_types=1);

test('runner exits 0 when tests pass', function (): void {
    $dir = sys_get_temp_dir() . '/notes_runner_pass_' . getmypid();
    @mkdir($dir, 0775, true);
    file_put_contents($dir . '/PassTest.php', "<?php\ntest('passing test', function (): void { assertTrue(true); });\n");

    try {
        $out = [];
        $code = 0;
        exec(sprintf(
            '%s %s --dir=%s 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(BASE_PATH . '/tests/run.php'),
            escapeshellarg($dir)
        ), $out, $code);

        $output = implode("\n", $out);
        assertSame(0, $code, $output);
        assertContains('PASS passing test', $output);
        assertContains('1 passed, 0 failed', $output);
    } finally {
        @unlink($dir . '/PassTest.php');
        @rmdir($dir);
    }
});

test('runner exits 1 when a test fails', function (): void {
    $dir = sys_get_temp_dir() . '/notes_runner_fail_' . getmypid();
    @mkdir($dir, 0775, true);
    file_put_contents($dir . '/FailTest.php', "<?php\ntest('failing test', function (): void { assertSame(1, 2); });\n");

    try {
        $out = [];
        $code = 0;
        exec(sprintf(
            '%s %s --dir=%s 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(BASE_PATH . '/tests/run.php'),
            escapeshellarg($dir)
        ), $out, $code);

        $output = implode("\n", $out);
        assertSame(1, $code, $output);
        assertContains('FAIL failing test', $output);
        assertContains('0 passed, 1 failed', $output);
    } finally {
        @unlink($dir . '/FailTest.php');
        @rmdir($dir);
    }
});
