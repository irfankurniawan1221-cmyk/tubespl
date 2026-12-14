<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CalorieOutCategory;
use App\Models\Category;

/** Akses data tabel `calorie_out_categories`. */
final class OutCategoryRepository extends CategoryRepository
{
    protected function table(): string { return 'calorie_out_categories'; }
    protected function primaryKey(): string { return 'out_category_id'; }
    protected function detailTable(): string { return 'calorie_out_details'; }

    protected function makeCategory(array $row): Category
    {
        return CalorieOutCategory::fromRow($row);
    }
}
