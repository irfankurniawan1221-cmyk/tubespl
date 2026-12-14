<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\StatisticsService;
use Tests\DatabaseTestCase;

final class StatisticsServiceTest extends DatabaseTestCase
{
    /** @testcase TC-I24 Ringkasan harian memakai catatan terbaru; data grafik 30 hari ke belakang dari catatan terbaru (FR-02, FR-03) */
    public function testSummaryAndChart(): void
    {
        /** @var StatisticsService $stats */
        $stats = $this->container->get(StatisticsService::class);
        $user = $this->makeUser();

        $empty = $stats->dailySummary($user);
        $this->assertNull($empty['latest']);
        $this->assertSame([], $stats->chartSeries($user));

        foreach ([2, 3, 10, 40] as $ago) {
            $this->makeRecord($user, $this->daysAgo($ago), [[2, 'Makan', 2200]], [[5, 'Aktivitas', 2000]]);
        }
        $summary = $stats->dailySummary($user);
        $this->assertSame($this->daysAgo(2), $summary['latest']->getRecordDate());
        $this->assertSame(4, $summary['total_records']);

        $chart = $stats->chartSeries($user, 30);
        $this->assertCount(3, $chart, 'Catatan 40 hari lalu di luar jendela 30 hari');
        $this->assertSame($this->daysAgo(10), $chart[0]['date'], 'Urut dari yang terlama');
        $this->assertEqualsFloat(200, $chart[2]['balance']);
        $this->assertSame('surplus', $chart[2]['status']);
    }

    /** @testcase TC-I25 Statistik periode: rata-rata, distribusi status, kategori teratas, dan perbandingan dengan BMR */
    public function testPeriodStats(): void
    {
        /** @var StatisticsService $stats */
        $stats = $this->container->get(StatisticsService::class);
        $user = $this->makeUser();
        $this->makeRecord($user, $this->daysAgo(0), [[2, 'Nasi', 1500], [1, 'Roti', 500]], [[1, 'Lari', 400], [5, 'Harian', 1700]]);
        $this->makeRecord($user, $this->daysAgo(1), [[2, 'Nasi', 1500], [3, 'Soto', 700]], [[5, 'Harian', 2000]]);
        $this->makeRecord($user, $this->daysAgo(20), [[2, 'Nasi', 1000]], [[5, 'Harian', 2000]]);

        $week = $stats->periodStats($user, '7');
        $this->assertSame(2, $week['aggregate']['days']);
        $this->assertEqualsFloat(2100, $week['aggregate']['avg_in']);
        $this->assertSame(1, $week['aggregate']['surplus_days']);
        $this->assertSame(1, $week['aggregate']['deficit_days']);
        $this->assertEqualsFloat(50.0, $week['status_share']['surplus']);
        $this->assertSame('Lunch', $week['top_in'][0]['category_name']);
        $this->assertEqualsFloat(3000, $week['top_in'][0]['total']);
        $this->assertEqualsFloat($user->getBmr(), $week['bmr']);
        $this->assertEqualsFloat(round(2100 - $user->getBmr()), (float) $week['avg_in_vs_bmr']);

        $all = $stats->periodStats($user, 'all');
        $this->assertSame(3, $all['aggregate']['days']);
        $this->assertNull($all['from']);

        $fallback = $stats->periodStats($user, 'tidak-valid');
        $this->assertSame('30', $fallback['period']);
    }
}
