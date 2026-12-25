<?php

declare(strict_types=1);

namespace App;

final class Validator
{
    /** @var array<string, array<int, string>> */
    private array $errors = [];

    /** @param array<string, mixed> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function required(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;
        if ($value === null || trim((string) $value) === '') {
            $this->addError($field, "{$label} is required.");
        }

        return $this;
    }

    public function length(string $field, int $min, int $max, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value === '') {
            return $this;
        }

        $length = strlen($value);
        if ($length < $min) {
            $this->addError($field, "{$label} must be at least {$min} characters.");
        } elseif ($length > $max) {
            $this->addError($field, "{$label} must be at most {$max} characters.");
        }

        return $this;
    }

    public function pattern(string $field, string $pattern, string $message): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && preg_match($pattern, $value) !== 1) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function email(string $field, string $label = 'Email'): self
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value === '') {
            return $this;
        }

        if (strlen($value) > 255) {
            $this->addError($field, "{$label} must be at most 255 characters.");

            return $this;
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "{$label} must be a valid email address.");
        }

        return $this;
    }

    public function same(string $field, string $otherField, string $message): self
    {
        $value = (string) ($this->data[$field] ?? '');
        $other = (string) ($this->data[$otherField] ?? '');
        if ($value !== $other) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
