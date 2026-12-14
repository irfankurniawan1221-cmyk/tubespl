<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BalanceStatus;
use App\Models\CalorieEntry;

/**
 * Logika bisnis inti perhitungan kalori (pure function, tanpa database):
 *   - BR-14 : total = jumlah kalori seluruh detail
 *   - FR-10 : balance = Calories In - Calories Out
 *   - FR-11 : status ditentukan dari balance
 */
final class CalorieCalculator
{
    private function __construct()
    {
    }

    /** @param iterable<CalorieEntry|int|float> $entries */
    public static function sum(iterable $entries): float
    {
        $total = 0.0;
        foreach ($entries as $entry) {
            $total += $entry instanceof CalorieEntry ? $entry->getCalories() : (float) $entry;
        }
        return round($total, 2);
    }

    public static function balance(float $caloriesIn, float $caloriesOut): float
    {
        return round($caloriesIn - $caloriesOut, 2);
    }

    public static function status(float $balance): BalanceStatus
    {
        return BalanceStatus::fromBalance($balance);
    }
}
