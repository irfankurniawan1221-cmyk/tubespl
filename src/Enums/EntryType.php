<?php

declare(strict_types=1);

namespace App\Enums;

use App\Exceptions\NotFoundException;

/**
 * Jenis entri kalori: IN (makanan/minuman) atau OUT (aktivitas fisik).
 * Dipakai untuk memilih repository dan label yang tepat tanpa if/else berulang.
 */
enum EntryType: string
{
    case IN = 'in';
    case OUT = 'out';

    public static function fromInput(mixed $value): self
    {
        return is_string($value) && ($type = self::tryFrom($value)) !== null
            ? $type
            : throw new NotFoundException('Jenis kategori tidak dikenal.');
    }

    public function label(): string
    {
        return $this === self::IN ? 'Calories In' : 'Calories Out';
    }

    public function categoryLabel(): string
    {
        return $this === self::IN ? 'Kategori Makanan & Minuman' : 'Kategori Aktivitas';
    }

    public function itemLabel(): string
    {
        return $this === self::IN ? 'Nama makanan/minuman' : 'Nama aktivitas';
    }
}
