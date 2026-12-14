<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Perhitungan paginasi untuk tabel Recent Records (FR-06).
 */
final class Paginator
{
    public readonly int $page;
    public readonly int $totalPages;

    /** @param list<mixed> $items */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        int $page,
        public readonly int $perPage
    ) {
        $this->totalPages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->page = min(max(1, $page), $this->totalPages);
    }

    public static function offsetFor(int $page, int $perPage): int
    {
        return (max(1, $page) - 1) * max(1, $perPage);
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : ($this->page - 1) * $this->perPage + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages;
    }

    /**
     * Nomor halaman yang ditampilkan, dengan null sebagai penanda "…".
     * @return list<int|null>
     */
    public function pageNumbers(int $window = 1): array
    {
        $pages = [];
        for ($i = 1; $i <= $this->totalPages; $i++) {
            if ($i === 1 || $i === $this->totalPages || abs($i - $this->page) <= $window) {
                $pages[] = $i;
            } elseif (end($pages) !== null) {
                $pages[] = null;
            }
        }
        return $pages;
    }

    public function isEmpty(): bool
    {
        return $this->total === 0;
    }
}
