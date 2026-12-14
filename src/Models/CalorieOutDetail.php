<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EntryType;

/** Entity tabel `calorie_out_details`: satu aktivitas fisik beserta estimasi kalorinya. */
final class CalorieOutDetail extends CalorieEntry
{
    public static function fromRow(array $row): static
    {
        return new self(
            isset($row['out_detail_id']) ? (int) $row['out_detail_id'] : null,
            isset($row['record_id']) ? (int) $row['record_id'] : null,
            (int) $row['out_category_id'],
            (string) $row['activity_name'],
            (float) $row['calories'],
            $row['category_name'] ?? null
        );
    }

    public function getType(): EntryType
    {
        return EntryType::OUT;
    }
}
