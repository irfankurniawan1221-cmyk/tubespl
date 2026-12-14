<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Perhitungan informasi tubuh dari data profil (tinggi & berat badan).
 * Hasilnya hanya informasi umum, bukan diagnosis medis (di luar scope MVP).
 */
final class HealthCalculator
{
    private function __construct()
    {
    }

    /** Body Mass Index = berat (kg) / tinggi (m)^2 */
    public static function bmi(float $weightKg, float $heightCm): float
    {
        if ($weightKg <= 0 || $heightCm <= 0) {
            return 0.0;
        }
        $heightM = $heightCm / 100;
        return round($weightKg / ($heightM * $heightM), 1);
    }

    /** Kategori BMI menurut WHO (dewasa). */
    public static function bmiCategory(float $bmi): string
    {
        return match (true) {
            $bmi <= 0 => '-',
            $bmi < 18.5 => 'Berat badan kurang',
            $bmi < 25.0 => 'Normal',
            $bmi < 30.0 => 'Berat badan berlebih',
            default => 'Obesitas',
        };
    }

    /** Kunci warna untuk badge BMI di UI. */
    public static function bmiTone(float $bmi): string
    {
        return match (true) {
            $bmi <= 0 => 'neutral',
            $bmi < 18.5 => 'warning',
            $bmi < 25.0 => 'good',
            $bmi < 30.0 => 'warning',
            default => 'critical',
        };
    }

    /**
     * Basal Metabolic Rate (Mifflin-St Jeor), dalam kcal/hari:
     *   laki-laki : 10W + 6.25H - 5A + 5
     *   perempuan : 10W + 6.25H - 5A - 161
     */
    public static function bmr(string $gender, float $weightKg, float $heightCm, int $age): float
    {
        if ($weightKg <= 0 || $heightCm <= 0) {
            return 0.0;
        }
        $base = 10 * $weightKg + 6.25 * $heightCm - 5 * $age;
        $isFemale = in_array(mb_strtolower($gender), ['perempuan', 'female', 'wanita', 'p', 'f'], true);
        return round($base + ($isFemale ? -161 : 5));
    }
}
