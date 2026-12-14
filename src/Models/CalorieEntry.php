<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryType;

/**
 * Induk abstrak untuk detail kalori. CalorieInDetail (makanan/minuman)
 * dan CalorieOutDetail (aktivitas) memiliki struktur yang sama:
 * kategori, nama, dan jumlah kalori (BR-06 s.d. BR-09).
 */
abstract class CalorieEntry extends Model
{
    public function __construct(
        protected ?int $id,
        protected ?int $recordId,
        protected int $categoryId,
        protected string $name,
        protected float $calories,
        protected ?string $categoryName = null
    ) {
    }

    abstract public function getType(): EntryType;

    public function getId(): ?int { return $this->id; }
    public function getRecordId(): ?int { return $this->recordId; }
    public function getCategoryId(): int { return $this->categoryId; }
    public function getCategoryName(): ?string { return $this->categoryName; }
    public function getName(): string { return $this->name; }
    public function getCalories(): float { return $this->calories; }

    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'record_id'     => $this->recordId,
            'category_id'   => $this->categoryId,
            'category_name' => $this->categoryName,
            'name'          => $this->name,
            'calories'      => $this->calories,
            'type'          => $this->getType()->value,
        ];
    }
}
