<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryType;

/** Entity tabel `calorie_in_details`: satu makanan/minuman yang dikonsumsi. */
final class CalorieInDetail extends CalorieEntry
{
    public static function fromRow(array $row): static
    {
        return new self(
            isset($row['in_detail_id']) ? (int) $row['in_detail_id'] : null,
            isset($row['record_id']) ? (int) $row['record_id'] : null,
            (int) $row['in_category_id'],
            (string) $row['item_name'],
            (float) $row['calories'],
            $row['category_name'] ?? null
        );
    }

    public function getType(): EntryType
    {
        return EntryType::IN;
    }
}
