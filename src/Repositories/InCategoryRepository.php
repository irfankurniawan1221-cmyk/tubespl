<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CalorieInCategory;
use App\Models\Category;

/** Akses data tabel `calorie_in_categories`. */
final class InCategoryRepository extends CategoryRepository
{
    protected function table(): string { return 'calorie_in_categories'; }
    protected function primaryKey(): string { return 'in_category_id'; }
    protected function detailTable(): string { return 'calorie_in_details'; }

    protected function makeCategory(array $row): Category
    {
        return CalorieInCategory::fromRow($row);
    }
}
