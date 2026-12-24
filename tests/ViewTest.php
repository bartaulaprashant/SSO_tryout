<?php

declare(strict_types=1);

use App\View;

test('view renders template inside layout', function (): void {
    $view = new View(BASE_PATH . '/templates');

    $html = $view->render('home', ['title' => 'Welcome']);

    assertContains('<title>Welcome — Notes</title>', $html);
    assertContains('Notes App', $html);
    assertContains('/css/app.css', $html);
});

test('view escapes html special characters', function (): void {
    $view = new View(BASE_PATH . '/templates');
    $payload = '<script>alert("x")</script>&';

    $html = $view->render('errors/404', ['title' => 'Escape', 'message' => $payload]);

    assertContains('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;&amp;', $html);
    assertFalse(str_contains($html, $payload));
});

test('view renders raw template without layout', function (): void {
    $dir = sys_get_temp_dir() . '/notes_view_' . getmypid();
    @mkdir($dir, 0775, true);
    file_put_contents($dir . '/raw.php', 'Hello <?= \\App\\View::e($name) ?>');

    try {
        $view = new View($dir);
        $html = $view->render('raw', ['name' => '<b>World</b>'], null);

        assertSame('Hello &lt;b&gt;World&lt;/b&gt;', $html);
    } finally {
        @unlink($dir . '/raw.php');
        @rmdir($dir);
    }
});

test('view throws for missing template', function (): void {
    $view = new View(BASE_PATH . '/templates');

    assertThrows(
        fn () => $view->render('does-not-exist'),
        RuntimeException::class,
        'Template not found'
    );
});

test('view rejects path traversal', function (): void {
    $view = new View(BASE_PATH . '/templates');

    assertThrows(
        fn () => $view->render('../requirements'),
        RuntimeException::class,
        'Template not found'
    );
});
