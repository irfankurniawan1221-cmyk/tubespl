<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\HealthCalculator;
use DateTimeImmutable;

/**
 * Entity tabel `users`: profil individu beserta data tubuh terbaru.
 */
final class User extends Model
{
    public function __construct(
        private ?int $id,
        private string $fullName,
        private string $gender,
        private string $dateOfBirth,
        private float $heightCm,
        private float $weightKg,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
        private int $recordCount = 0
    ) {
    }

    public static function fromRow(array $row): static
    {
        return new self(
            isset($row['user_id']) ? (int) $row['user_id'] : null,
            (string) $row['full_name'],
            (string) $row['gender'],
            (string) $row['date_of_birth'],
            (float) $row['height_cm'],
            (float) $row['weight_kg'],
            $row['created_at'] ?? null,
            $row['updated_at'] ?? null,
            (int) ($row['record_count'] ?? 0)
        );
    }

    public function getId(): ?int { return $this->id; }
    public function getFullName(): string { return $this->fullName; }
    public function getGender(): string { return $this->gender; }
    public function getDateOfBirth(): string { return $this->dateOfBirth; }
    public function getHeightCm(): float { return $this->heightCm; }
    public function getWeightKg(): float { return $this->weightKg; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function getRecordCount(): int { return $this->recordCount; }

    public function withId(int $id): self
    {
        $clone = clone $this;
        $clone->id = $id;
        return $clone;
    }

    public function getFirstName(): string
    {
        return explode(' ', trim($this->fullName))[0] ?: $this->fullName;
    }

    public function getInitials(): string
    {
        $parts = preg_split('/\s+/', trim($this->fullName)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $initials ?: '?';
    }

    public function getAge(?DateTimeImmutable $today = null): int
    {
        $today ??= new DateTimeImmutable('today');
        return (new DateTimeImmutable($this->dateOfBirth))->diff($today)->y;
    }

    public function getBmi(): float
    {
        return HealthCalculator::bmi($this->weightKg, $this->heightCm);
    }

    public function getBmr(): float
    {
        return HealthCalculator::bmr($this->gender, $this->weightKg, $this->heightCm, $this->getAge());
    }

    public function toArray(): array
    {
        return [
            'user_id'       => $this->id,
            'full_name'     => $this->fullName,
            'gender'        => $this->gender,
            'date_of_birth' => $this->dateOfBirth,
            'height_cm'     => $this->heightCm,
            'weight_kg'     => $this->weightKg,
        ];
    }
}
