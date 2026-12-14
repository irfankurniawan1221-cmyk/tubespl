<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

/**
 * Format angka dan tanggal untuk tampilan (gaya mengikuti UI referensi: 2,200 kcal).
 */
final class Formatter
{
    private const MONTHS_ID = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    private const DAYS_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /** 2200 -> "2,200" ; 150.5 -> "150.5" */
    public static function kcal(float|int|null $value): string
    {
        $value = (float) ($value ?? 0);
        $decimals = abs($value - round($value)) < 0.005 ? 0 : (abs($value * 10 - round($value * 10)) < 0.05 ? 1 : 2);
        return number_format($value, $decimals, '.', ',');
    }

    /** Angka untuk diisi ke input form: 1250.00 -> "1250", 150.50 -> "150.5" */
    public static function plainNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /** 200 -> "+200", -250 -> "−250", 0 -> "0" */
    public static function signed(float|int|null $value): string
    {
        $value = round((float) ($value ?? 0), 2);
        if ($value > 0) {
            return '+' . self::kcal($value);
        }
        if ($value < 0) {
            return '−' . self::kcal(abs($value));
        }
        return '0';
    }

    /** "2026-11-24" -> "24 November 2026" */
    public static function longDate(string $date): string
    {
        $d = new DateTimeImmutable($date);
        return $d->format('j') . ' ' . self::MONTHS_ID[(int) $d->format('n')] . ' ' . $d->format('Y');
    }

    /** "2026-11-24" -> "Selasa, 24 November 2026" */
    public static function fullDate(string $date): string
    {
        $d = new DateTimeImmutable($date);
        return self::DAYS_ID[(int) $d->format('w')] . ', ' . self::longDate($date);
    }

    /** "2026-11-24" -> "Nov 24" (seperti tabel referensi) */
    public static function shortDate(string $date): string
    {
        return (new DateTimeImmutable($date))->format('M j');
    }

    /** "2026-11" -> "November 2026" */
    public static function month(string $yearMonth): string
    {
        [$y, $m] = array_map('intval', explode('-', $yearMonth));
        return (self::MONTHS_ID[$m] ?? $yearMonth) . ' ' . $y;
    }

    public static function dayName(string $date): string
    {
        return self::DAYS_ID[(int) (new DateTimeImmutable($date))->format('w')];
    }

    /** Waktu relatif sederhana untuk "diperbarui ...". */
    public static function dateTime(?string $timestamp): string
    {
        if ($timestamp === null || $timestamp === '') {
            return '-';
        }
        $d = new DateTimeImmutable($timestamp);
        return self::longDate($d->format('Y-m-d')) . ', ' . $d->format('H:i');
    }
}
