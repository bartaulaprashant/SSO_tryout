<?php

declare(strict_types=1);

namespace App;

final class Paginator
{
    private function __construct(
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $total,
        public readonly int $totalPages
    ) {
    }

    public static function create(int $page, int $perPage, int $total): self
    {
        $perPage = max(1, $perPage);
        $total = max(0, $total);
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $perPage);

        $page = max(1, $page);
        if ($totalPages === 0) {
            $page = 1;
        } else {
            $page = min($page, $totalPages);
        }

        return new self($page, $perPage, $total, $totalPages);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function hasPrev(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages;
    }
}
