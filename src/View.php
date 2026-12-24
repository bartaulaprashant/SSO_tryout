<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class View
{
    public function __construct(private readonly string $templatesDir)
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = $this->renderFile($template, $data);

        if ($layout === null || $layout === '') {
            return $content;
        }

        $data['content'] = $content;

        return $this->renderFile($layout, $data);
    }

    /** @param array<string, mixed> $data */
    private function renderFile(string $template, array $data): string
    {
        $file = $this->templatesDir . '/' . ltrim($template, '/') . '.php';
        if (!str_starts_with(realpath(dirname($file)) ?: '', realpath($this->templatesDir) ?: '')) {
            throw new RuntimeException("Template not found: {$template}");
        }
        if (!is_file($file)) {
            throw new RuntimeException("Template not found: {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    /** @param array<string, mixed> $data */
    public static function partial(string $template, array $data = []): string
    {
        $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__);

        return (new self($root . '/templates'))->renderFile($template, $data);
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars(
            $value === null ? '' : (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
