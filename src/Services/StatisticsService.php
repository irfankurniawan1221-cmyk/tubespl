<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DailyRecord;
use App\Models\User;
use App\Repositories\DailyRecordRepository;
use App\Repositories\InDetailRepository;
use App\Repositories\OutDetailRepository;
use DateTimeImmutable;

/**
 * Fitur statistik untuk dashboard (FR-02, FR-03):
 * ringkasan harian, data grafik, rata-rata periode, distribusi status, dan kategori teratas.
 */
final class StatisticsService
{
    public const PERIODS = [
        '7'   => '7 hari',
        '30'  => '30 hari',
        'all' => 'Semua',
    ];

    public function __construct(
        private DailyRecordRepository $records,
        private InDetailRepository $inDetails,
        private OutDetailRepository $outDetails
    ) {
    }

    /**
     * FR-02: ringkasan dari catatan terbaru + jumlah hari tercatat.
     * @return array{latest:?DailyRecord,total_records:int}
     */
    public function dailySummary(User $user): array
    {
        $userId = (int) $user->getId();
        return [
            'latest' => $this->records->latest($userId),
            'total_records' => $this->records->countByUser($userId),
        ];
    }

    /**
     * FR-03: data grafik 30 hari ke belakang dari catatan terbaru.
     * Tombol 5D/7D/1M di UI memotong data ini di sisi browser.
     * @return list<array{date:string,label:string,in:float,out:float,balance:float,status:string}>
     */
    public function chartSeries(User $user, int $days = 30): array
    {
        $latest = $this->records->latest((int) $user->getId());
        if ($latest === null) {
            return [];
        }
        $end = $latest->getDate();
        $start = $end->modify('-' . ($days - 1) . ' days');

        return array_map(static fn (DailyRecord $r) => [
            'date' => $r->getRecordDate(),
            'label' => $r->getDate()->format('M j'),
            'in' => $r->getTotalIn(),
            'out' => $r->getTotalOut(),
            'balance' => $r->getBalance(),
            'status' => $r->getStatus()->value,
        ], $this->records->between((int) $user->getId(), $start->format('Y-m-d'), $end->format('Y-m-d')));
    }

    /**
     * Statistik periode: rata-rata, distribusi status, kategori teratas, dan perbandingan dengan BMR.
     * Periode dihitung mundur dari catatan terbaru agar tetap bermakna walau pengguna absen beberapa hari.
     */
    public function periodStats(User $user, string $period): array
    {
        $period = array_key_exists($period, self::PERIODS) ? $period : '30';
        $userId = (int) $user->getId();
        $latest = $this->records->latest($userId);

        [$from, $to] = [null, null];
        if ($latest !== null && $period !== 'all') {
            $end = $latest->getDate();
            $from = $end->modify('-' . ((int) $period - 1) . ' days')->format('Y-m-d');
            $to = $end->format('Y-m-d');
        }

        $aggregate = $this->records->aggregate($userId, $from, $to);
        $bmr = $user->getBmr();

        return [
            'period' => $period,
            'period_label' => self::PERIODS[$period],
            'from' => $from,
            'to' => $to,
            'aggregate' => $aggregate,
            'status_share' => $this->shares($aggregate),
            'top_in' => array_slice($this->inDetails->totalsByCategory($userId, $from, $to), 0, 5),
            'top_out' => array_slice($this->outDetails->totalsByCategory($userId, $from, $to), 0, 5),
            'bmr' => $bmr,
            'avg_in_vs_bmr' => $bmr > 0 ? round($aggregate['avg_in'] - $bmr) : null,
        ];
    }

    /** @return array{surplus:float,deficit:float,balanced:float} persentase 0-100 */
    private function shares(array $aggregate): array
    {
        $days = max(1, $aggregate['days']);
        return [
            'surplus' => round($aggregate['surplus_days'] / $days * 100, 1),
            'deficit' => round($aggregate['deficit_days'] / $days * 100, 1),
            'balanced' => round($aggregate['balanced_days'] / $days * 100, 1),
        ];
    }
}
