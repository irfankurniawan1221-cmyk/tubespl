<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Induk semua entity. Setiap entity dapat dibuat dari baris database
 * (fromRow) dan diubah kembali menjadi array (toArray).
 */
abstract class Model
{
    abstract public static function fromRow(array $row): static;

    abstract public function getId(): ?int;

    abstract public function toArray(): array;

    public function exists(): bool
    {
        return $this->getId() !== null;
    }
}
