<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\BalanceStatus;
use App\Models\DailyRecord;
use App\Repositories\DailyRecordRepository;
use App\Support\RecordFilter;
use DateTimeImmutable;
use Tests\DatabaseTestCase;

final class DailyRecordRepositoryTest extends DatabaseTestCase
{
    private DailyRecordRepository $records;

    public function setUp(): void
    {
        parent::setUp();
        $this->records = $this->container->get(DailyRecordRepository::class);
    }

    /** @testcase TC-I05 Total In/Out tidak berlipat saat record punya banyak detail (subquery, bukan JOIN langsung) */
    public function testAggregationAvoidsRowMultiplication(): void
    {
        $user = $this->makeUser();
        $id = $this->makeRecord($user, $this->daysAgo(0),
            [[1, 'Oatmeal', 300], [2, 'Nasi ayam', 600], [5, 'Kopi', 100]],
            [[1, 'Running', 300], [2, 'Gym', 250]]
        );

        $record = $this->records->find($id, (int) $user->getId());
        $this->assertEqualsFloat(1000, $record->getTotalIn());
        $this->assertEqualsFloat(550, $record->getTotalOut());
        $this->assertEqualsFloat(450, $record->getBalance());

        // Pembuktian: JOIN langsung kedua tabel detail menghasilkan 3 x 2 = 6 baris dan SUM yang salah.
        $naive = $this->db->connection()->query(
            'SELECT COUNT(*) AS rows_count, SUM(ci.calories) AS wrong_in FROM daily_records dr
             JOIN calorie_in_details ci ON ci.record_id = dr.record_id
             JOIN calorie_out_details co ON co.record_id = dr.record_id WHERE dr.record_id = ' . $id
        )->fetch_assoc();
        $this->assertSame(6, (int) $naive['rows_count']);
        $this->assertEqualsFloat(2000, (float) $naive['wrong_in']);
    }

    /** @testcase TC-I06 Paginasi 16 catatan: halaman 1 = 10, halaman 2 = 6, urut terbaru, halaman berlebih dikoreksi */
    public function testPagination(): void
    {
        $user = $this->seedDays(16);
        $page1 = $this->records->paginate((int) $user->getId(), new RecordFilter(), 1, 10);
        $this->assertSame(16, $page1->total);
        $this->assertCount(10, $page1->items);
        $this->assertSame($this->daysAgo(0), $page1->items[0]->getRecordDate());

        $page2 = $this->records->paginate((int) $user->getId(), new RecordFilter(), 2, 10);
        $this->assertCount(6, $page2->items);
        $this->assertSame($this->daysAgo(15), $page2->items[5]->getRecordDate());

        $beyond = $this->records->paginate((int) $user->getId(), new RecordFilter(), 9, 10);
        $this->assertSame(2, $beyond->page);
        $this->assertCount(6, $beyond->items);
    }

    /** @testcase TC-I07 Cari berdasarkan status: "surplus", "defisit", "seimbang" (FR-13) */
    public function testSearchByStatus(): void
    {
        $user = $this->seedDays(9); // pola balance: +, −, 0 berulang
        $uid = (int) $user->getId();
        $check = function (string $keyword, BalanceStatus $expected) use ($uid): void {
            $result = $this->records->paginate($uid, new RecordFilter($keyword), 1, 50);
            $this->assertSame(3, $result->total, "Kata kunci $keyword");
            foreach ($result->items as $record) {
                $this->assertSame($expected, $record->getStatus());
            }
        };
        $check('surplus', BalanceStatus::SURPLUS);
        $check('defisit', BalanceStatus::DEFICIT);
        $check('seimbang', BalanceStatus::BALANCED);
    }

    /** @testcase TC-I08 Cari berdasarkan teks tanggal ("Nov 24", "2026-11-24", "24 Agustus") dan catatan (FR-13) */
    public function testSearchByDateText(): void
    {
        $user = $this->makeUser();
        $uid = (int) $user->getId();
        $this->makeRecord($user, '2026-11-24', [[1, 'Oatmeal', 500]], [], 'Morning gym');
        $this->makeRecord($user, '2026-11-02', [[1, 'Roti', 400]]);
        $this->makeRecord($user, '2026-08-24', [[1, 'Nasi', 600]]);

        $this->assertSame(1, $this->records->paginate($uid, new RecordFilter('Nov 24'), 1, 10)->total);
        $this->assertSame(1, $this->records->paginate($uid, new RecordFilter('2026-11-24'), 1, 10)->total);
        $this->assertSame(1, $this->records->paginate($uid, new RecordFilter('24 agustus'), 1, 10)->total);
        $this->assertSame(1, $this->records->paginate($uid, new RecordFilter('morning'), 1, 10)->total);
        $this->assertSame(2, $this->records->paginate($uid, new RecordFilter('november'), 1, 10)->total);
        $this->assertSame(0, $this->records->paginate($uid, new RecordFilter('Dec 25'), 1, 10)->total);
    }

    /** @testcase TC-I09 Filter bulan, rentang 7 hari, dan rentang tanggal kustom (FR-14) */
    public function testMonthAndRangeFilters(): void
    {
        $user = $this->makeUser();
        $uid = (int) $user->getId();
        foreach (['2026-10-30', '2026-11-01', '2026-11-15', '2026-11-20', '2026-11-24'] as $date) {
            $this->makeRecord($user, $date, [[2, 'Makan', 1000]]);
        }
        $today = new DateTimeImmutable('2026-11-24');
        $this->assertSame(4, $this->records->paginate($uid, new RecordFilter('', '2026-11'), 1, 10, $today)->total);
        $this->assertSame(2, $this->records->paginate($uid, new RecordFilter('', '', '7d'), 1, 10, $today)->total);
        $this->assertSame(3, $this->records->paginate($uid, new RecordFilter('', '', 'custom', '2026-10-30', '2026-11-15'), 1, 10, $today)->total);
        $this->assertSame(['2026-11', '2026-10'], $this->records->months($uid));
    }

    /** @testcase TC-I10 Input berbahaya (SQL injection, wildcard %) di kolom pencarian tidak mengubah query */
    public function testSearchIsInjectionSafe(): void
    {
        $user = $this->seedDays(3);
        $uid = (int) $user->getId();
        foreach (["' OR 1=1 --", "%", "_", "'; DROP TABLE users; --"] as $payload) {
            $this->assertSame(0, $this->records->paginate($uid, new RecordFilter($payload), 1, 10)->total, "Payload: $payload");
        }
        $this->assertSame(1, $this->count('users'));
        $this->assertSame(3, $this->count('daily_records'));
    }

    /** @testcase TC-I11 Statistik agregat: rata-rata, total, dan jumlah hari per status */
    public function testAggregate(): void
    {
        $user = $this->seedDays(6);
        $agg = $this->records->aggregate((int) $user->getId(), null, null);
        $this->assertSame(6, $agg['days']);
        $this->assertSame(2, $agg['surplus_days']);
        $this->assertSame(2, $agg['deficit_days']);
        $this->assertSame(2, $agg['balanced_days']);
        $this->assertEqualsFloat(2000, $agg['avg_out']);
        $this->assertEqualsFloat(2000, $agg['avg_in']); // (+200 −200 0) berpasangan
        $this->assertEqualsFloat(0, $agg['avg_balance']);
    }

    /** Membuat $n hari dengan pola balance +200, −200, 0 secara bergantian. */
    private function seedDays(int $n)
    {
        $user = $this->makeUser();
        for ($i = 0; $i < $n; $i++) {
            $in = [2200, 1800, 2000][$i % 3];
            $this->makeRecord($user, $this->daysAgo($i), [[2, 'Makan', $in]], [[5, 'Aktivitas harian', 2000]], "Hari ke-$i");
        }
        return $user;
    }
}
