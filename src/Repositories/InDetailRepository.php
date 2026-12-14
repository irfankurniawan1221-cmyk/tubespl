<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CalorieEntry;
use App\Models\CalorieInDetail;

/** Akses data tabel `calorie_in_details`. */
final class InDetailRepository extends CalorieDetailRepository
{
    protected function table(): string { return 'calorie_in_details'; }
    protected function primaryKey(): string { return 'in_detail_id'; }
    protected function nameColumn(): string { return 'item_name'; }
    protected function categoryKey(): string { return 'in_category_id'; }
    protected function categoryTable(): string { return 'calorie_in_categories'; }

    protected function makeEntry(array $row): CalorieEntry
    {
        return CalorieInDetail::fromRow($row);
    }
}
