<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Status keseimbangan kalori (FR-11).
 *   SURPLUS  : balance > 0
 *   DEFICIT  : balance < 0
 *   BALANCED : balance = 0
 */
enum BalanceStatus: string
{
    case SURPLUS = 'surplus';
    case DEFICIT = 'deficit';
    case BALANCED = 'balanced';

    public static function fromBalance(float $balance): self
    {
        $balance = round($balance, 2);
        return match (true) {
            $balance > 0 => self::SURPLUS,
            $balance < 0 => self::DEFICIT,
            default => self::BALANCED,
        };
    }

    /** Mengenali kata kunci pencarian dalam bahasa Inggris maupun Indonesia. */
    public static function fromKeyword(string $keyword): ?self
    {
        return match (mb_strtolower(trim($keyword))) {
            'surplus', 'lebih', 'kelebihan' => self::SURPLUS,
            'deficit', 'defisit', 'deficits', 'kurang', 'kekurangan' => self::DEFICIT,
            'balanced', 'balance', 'seimbang', 'pas' => self::BALANCED,
            default => null,
        };
    }

    /** Label seperti pada UI referensi: SURPLUS / DEFICIT / BALANCED. */
    public function label(): string
    {
        return strtoupper($this->value);
    }

    public function labelId(): string
    {
        return match ($this) {
            self::SURPLUS => 'Surplus',
            self::DEFICIT => 'Defisit',
            self::BALANCED => 'Seimbang',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SURPLUS => 'Kalori masuk lebih besar dari kalori keluar.',
            self::DEFICIT => 'Kalori keluar lebih besar dari kalori masuk.',
            self::BALANCED => 'Kalori masuk sama dengan kalori keluar.',
        };
    }

    /** Kondisi SQL untuk kolom balance (dipakai filter pencarian status). */
    public function sqlCondition(string $column): string
    {
        return match ($this) {
            self::SURPLUS => "$column > 0",
            self::DEFICIT => "$column < 0",
            self::BALANCED => "$column = 0",
        };
    }
}
