<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryType;

/** Entity tabel `calorie_in_categories` (Breakfast, Lunch, Dinner, ...). */
final class CalorieInCategory extends Category
{
    public static function fromRow(array $row): static
    {
        return new self(
            isset($row['in_category_id']) ? (int) $row['in_category_id'] : null,
            (string) $row['category_name'],
            $row['description'] ?? null,
            (bool) ($row['is_active'] ?? true),
            (int) ($row['usage_count'] ?? 0)
        );
    }

    public function getType(): EntryType
    {
        return EntryType::IN;
    }
}
