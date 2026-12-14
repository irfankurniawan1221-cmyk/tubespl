<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryType;

/** Entity tabel `calorie_out_categories` (Cardio, Strength Training, ...). */
final class CalorieOutCategory extends Category
{
    public static function fromRow(array $row): static
    {
        return new self(
            isset($row['out_category_id']) ? (int) $row['out_category_id'] : null,
            (string) $row['category_name'],
            $row['description'] ?? null,
            (bool) ($row['is_active'] ?? true),
            (int) ($row['usage_count'] ?? 0)
        );
    }

    public function getType(): EntryType
    {
        return EntryType::OUT;
    }
}
