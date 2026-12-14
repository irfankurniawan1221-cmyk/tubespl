<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CalorieEntry;
use App\Models\CalorieOutDetail;

/** Akses data tabel `calorie_out_details`. */
final class OutDetailRepository extends CalorieDetailRepository
{
    protected function table(): string { return 'calorie_out_details'; }
    protected function primaryKey(): string { return 'out_detail_id'; }
    protected function nameColumn(): string { return 'activity_name'; }
    protected function categoryKey(): string { return 'out_category_id'; }
    protected function categoryTable(): string { return 'calorie_out_categories'; }

    protected function makeEntry(array $row): CalorieEntry
    {
        return CalorieOutDetail::fromRow($row);
    }
}
