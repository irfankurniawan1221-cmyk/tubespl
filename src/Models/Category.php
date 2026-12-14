<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryType;

/**
 * Induk abstrak kategori. Kategori dapat dinonaktifkan (is_active = 0)
 * alih-alih dihapus jika sudah dipakai (BR-12).
 */
abstract class Category extends Model
{
    public function __construct(
        protected ?int $id,
        protected string $name,
        protected ?string $description = null,
        protected bool $active = true,
        protected int $usageCount = 0
    ) {
    }

    abstract public function getType(): EntryType;

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function isActive(): bool { return $this->active; }
    public function getUsageCount(): int { return $this->usageCount; }

    public function isUsed(): bool
    {
        return $this->usageCount > 0;
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'is_active'   => $this->active,
            'usage_count' => $this->usageCount,
            'type'        => $this->getType()->value,
        ];
    }
}
