<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BalanceStatus;
use App\Enums\EntryType;
use App\Services\CalorieCalculator;
use DateTimeImmutable;

/**
 * Entity tabel `daily_records`: catatan kalori satu user pada satu tanggal.
 *
 * Total Calories In/Out tidak disimpan di tabel, melainkan dihitung dari detail (BR-14).
 * Balance dan status selalu diturunkan dari total tersebut (FR-10, FR-11),
 * sehingga perubahan detail otomatis menghitung ulang hasilnya (FR-12).
 */
final class DailyRecord extends Model
{
    /** @var list<CalorieInDetail> */
    private array $inDetails = [];

    /** @var list<CalorieOutDetail> */
    private array $outDetails = [];

    private bool $detailsLoaded = false;

    public function __construct(
        private ?int $id,
        private int $userId,
        private string $recordDate,
        private ?string $notes = null,
        private float $totalIn = 0.0,
        private float $totalOut = 0.0,
        private int $inCount = 0,
        private int $outCount = 0,
        private ?string $createdAt = null,
        private ?string $updatedAt = null
    ) {
    }

    /** Baris hasil query agregat DailyRecordRepository (dengan total_in/total_out). */
    public static function fromRow(array $row): static
    {
        return new self(
            isset($row['record_id']) ? (int) $row['record_id'] : null,
            (int) $row['user_id'],
            (string) $row['record_date'],
            $row['notes'] ?? null,
            (float) ($row['total_in'] ?? 0),
            (float) ($row['total_out'] ?? 0),
            (int) ($row['in_count'] ?? 0),
            (int) ($row['out_count'] ?? 0),
            $row['created_at'] ?? null,
            $row['updated_at'] ?? null
        );
    }

    /**
     * Memasang detail dan menghitung ulang total dari detail tersebut (BR-14).
     * @param list<CalorieInDetail> $inDetails
     * @param list<CalorieOutDetail> $outDetails
     */
    public function setDetails(array $inDetails, array $outDetails): void
    {
        $this->inDetails = array_values($inDetails);
        $this->outDetails = array_values($outDetails);
        $this->totalIn = CalorieCalculator::sum($this->inDetails);
        $this->totalOut = CalorieCalculator::sum($this->outDetails);
        $this->inCount = count($this->inDetails);
        $this->outCount = count($this->outDetails);
        $this->detailsLoaded = true;
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getRecordDate(): string { return $this->recordDate; }
    public function getNotes(): ?string { return $this->notes; }
    public function getTotalIn(): float { return $this->totalIn; }
    public function getTotalOut(): float { return $this->totalOut; }
    public function getInCount(): int { return $this->inCount; }
    public function getOutCount(): int { return $this->outCount; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function hasDetailsLoaded(): bool { return $this->detailsLoaded; }

    /** @return list<CalorieInDetail> */
    public function getInDetails(): array { return $this->inDetails; }

    /** @return list<CalorieOutDetail> */
    public function getOutDetails(): array { return $this->outDetails; }

    public function getDate(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->recordDate);
    }

    /** FR-10: Calorie Balance = Calories In - Calories Out */
    public function getBalance(): float
    {
        return CalorieCalculator::balance($this->totalIn, $this->totalOut);
    }

    /** FR-11: SURPLUS / DEFICIT / BALANCED */
    public function getStatus(): BalanceStatus
    {
        return CalorieCalculator::status($this->getBalance());
    }

    /**
     * Detail dikelompokkan per kategori untuk halaman detail.
     * @return array<string, array{items: list<CalorieEntry>, total: float}>
     */
    public function groupByCategory(EntryType $type): array
    {
        $groups = [];
        foreach ($type === EntryType::IN ? $this->inDetails : $this->outDetails as $entry) {
            $key = $entry->getCategoryName() ?? 'Lainnya';
            $groups[$key]['items'][] = $entry;
            $groups[$key]['total'] = ($groups[$key]['total'] ?? 0) + $entry->getCalories();
        }
        return $groups;
    }

    public function toArray(): array
    {
        return [
            'record_id'   => $this->id,
            'user_id'     => $this->userId,
            'record_date' => $this->recordDate,
            'notes'       => $this->notes,
            'total_in'    => $this->totalIn,
            'total_out'   => $this->totalOut,
            'balance'     => $this->getBalance(),
            'status'      => $this->getStatus()->value,
        ];
    }
}
