<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ValidationException;
use DateTimeImmutable;

/**
 * Validator input generik. Setiap aturan mencatat error per field;
 * field yang sudah memiliki error tidak diperiksa ulang oleh aturan berikutnya.
 *
 * Contoh:
 *   $v = new Validator();
 *   $v->required('record_date', $date, 'Tanggal')->date('record_date', $date, 'Tanggal');
 *   $v->throwIfFailed();
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if (!$this->hasError($field) && ($value === null || (is_string($value) && trim($value) === '') || $value === [])) {
            $this->errors[$field] = "$label wajib diisi.";
        }
        return $this;
    }

    public function maxLength(string $field, ?string $value, int $max, string $label): self
    {
        if (!$this->hasError($field) && $value !== null && mb_strlen($value) > $max) {
            $this->errors[$field] = "$label maksimal $max karakter.";
        }
        return $this;
    }

    public function minLength(string $field, ?string $value, int $min, string $label): self
    {
        if (!$this->hasError($field) && $value !== null && $value !== '' && mb_strlen($value) < $min) {
            $this->errors[$field] = "$label minimal $min karakter.";
        }
        return $this;
    }

    /** Angka (boleh desimal dengan titik atau koma) dalam rentang [min, max]. */
    public function numberBetween(string $field, mixed $value, float $min, float $max, string $label, string $unit = ''): self
    {
        if ($this->hasError($field) || $value === null || $value === '') {
            return $this;
        }
        $number = self::toNumber($value);
        $suffix = $unit !== '' ? " $unit" : '';
        if ($number === null) {
            $this->errors[$field] = "$label harus berupa angka.";
        } elseif ($number < $min) {
            $this->errors[$field] = $min == 0
                ? "$label tidak boleh negatif."
                : "$label minimal " . self::trimNumber($min) . "$suffix.";
        } elseif ($number > $max) {
            $this->errors[$field] = "$label maksimal " . self::trimNumber($max) . "$suffix.";
        }
        return $this;
    }

    /** Tanggal dengan format Y-m-d yang benar-benar ada di kalender. */
    public function date(string $field, mixed $value, string $label): self
    {
        if (!$this->hasError($field) && $value !== null && $value !== '' && self::parseDate($value) === null) {
            $this->errors[$field] = "$label tidak valid (format YYYY-MM-DD).";
        }
        return $this;
    }

    public function notFuture(string $field, mixed $value, string $label, ?DateTimeImmutable $today = null): self
    {
        $date = self::parseDate($value);
        $today = ($today ?? new DateTimeImmutable('today'))->setTime(0, 0);
        if (!$this->hasError($field) && $date !== null && $date > $today) {
            $this->errors[$field] = "$label tidak boleh melebihi hari ini.";
        }
        return $this;
    }

    public function notBefore(string $field, mixed $value, DateTimeImmutable $limit, string $message): self
    {
        $date = self::parseDate($value);
        if (!$this->hasError($field) && $date !== null && $date < $limit->setTime(0, 0)) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    /** @param list<string|int> $allowed */
    public function in(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!$this->hasError($field) && $value !== null && $value !== '' && !in_array($value, $allowed, false)) {
            $this->errors[$field] = "$label tidak valid.";
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        if (!$this->hasError($field)) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function throwIfFailed(string $message = 'Periksa kembali data yang ditandai.'): void
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors, $message);
        }
    }

    /** "1.250,5" / "1250.5" / 1250.5 -> 1250.5 ; selain angka -> null */
    public static function toNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }
        if (!is_string($value)) {
            return null;
        }
        $value = str_replace(' ', '', trim($value));
        if ($value === '') {
            return null;
        }
        // Format Indonesia "1.250,5" -> "1250.5"; koma tunggal sebagai desimal "250,5" -> "250.5"
        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }
        if (!preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            return null;
        }
        return (float) $value;
    }

    public static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value) ? $date : null;
    }

    private static function trimNumber(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
    }
}
