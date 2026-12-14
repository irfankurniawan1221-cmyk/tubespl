<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\BalanceStatus;
use App\Enums\EntryType;
use App\Models\CalorieInDetail;
use App\Models\CalorieOutDetail;
use App\Models\DailyRecord;
use App\Services\CalorieCalculator;
use Tests\TestCase;

final class CalorieCalculatorTest extends TestCase
{
    /** @testcase TC-U01 Total kalori = jumlah seluruh detail (BR-14) */
    public function testSumOfEntries(): void
    {
        $entries = [
            new CalorieInDetail(null, null, 1, 'Oatmeal', 300),
            new CalorieInDetail(null, null, 2, 'Nasi ayam', 600),
            new CalorieInDetail(null, null, 5, 'Air putih', 0),
        ];
        $this->assertEqualsFloat(900.0, CalorieCalculator::sum($entries));
        $this->assertEqualsFloat(0.0, CalorieCalculator::sum([]));
    }

    /** @testcase TC-U02 Balance = Calories In − Calories Out (FR-10) */
    public function testBalance(): void
    {
        $this->assertEqualsFloat(200.0, CalorieCalculator::balance(2200, 2000));
        $this->assertEqualsFloat(-250.0, CalorieCalculator::balance(1850, 2100));
        $this->assertEqualsFloat(0.0, CalorieCalculator::balance(2000, 2000));
    }

    /** @testcase TC-U03 Status SURPLUS / DEFICIT / BALANCED sesuai balance (FR-11) */
    public function testStatus(): void
    {
        $this->assertSame(BalanceStatus::SURPLUS, CalorieCalculator::status(200));
        $this->assertSame(BalanceStatus::DEFICIT, CalorieCalculator::status(-250));
        $this->assertSame(BalanceStatus::BALANCED, CalorieCalculator::status(0));
        $this->assertSame(BalanceStatus::SURPLUS, CalorieCalculator::status(0.01));
    }

    /** @testcase TC-U04 Pembulatan desimal tidak menghasilkan status keliru */
    public function testFloatingPointRounding(): void
    {
        $balance = CalorieCalculator::balance(0.1 + 0.2, 0.3);
        $this->assertEqualsFloat(0.0, $balance);
        $this->assertSame(BalanceStatus::BALANCED, CalorieCalculator::status($balance));
        $this->assertSame(BalanceStatus::BALANCED, BalanceStatus::fromBalance(0.001));
    }

    /** @testcase TC-U05 Kata kunci status dikenali (Inggris & Indonesia) */
    public function testStatusKeywords(): void
    {
        $this->assertSame(BalanceStatus::SURPLUS, BalanceStatus::fromKeyword('Surplus'));
        $this->assertSame(BalanceStatus::DEFICIT, BalanceStatus::fromKeyword('defisit'));
        $this->assertSame(BalanceStatus::DEFICIT, BalanceStatus::fromKeyword('DEFICIT'));
        $this->assertSame(BalanceStatus::BALANCED, BalanceStatus::fromKeyword('seimbang'));
        $this->assertNull(BalanceStatus::fromKeyword('nov'));
        $this->assertSame('SURPLUS', BalanceStatus::SURPLUS->label());
        $this->assertSame('t.balance < 0', BalanceStatus::DEFICIT->sqlCondition('t.balance'));
    }

    /** @testcase TC-U06 Edit detail menghitung ulang total, balance, dan status (FR-12) */
    public function testRecordRecalculatesAfterDetailChange(): void
    {
        $record = new DailyRecord(1, 1, '2026-11-24');
        $record->setDetails(
            [new CalorieInDetail(null, 1, 1, 'Sarapan', 700), new CalorieInDetail(null, 1, 2, 'Makan siang', 1500)],
            [new CalorieOutDetail(null, 1, 5, 'Aktivitas harian', 2000)]
        );
        $this->assertEqualsFloat(2200, $record->getTotalIn());
        $this->assertEqualsFloat(200, $record->getBalance());
        $this->assertSame(BalanceStatus::SURPLUS, $record->getStatus());

        // Calories In diubah dari 2.200 menjadi 1.800
        $record->setDetails(
            [new CalorieInDetail(null, 1, 1, 'Sarapan', 300), new CalorieInDetail(null, 1, 2, 'Makan siang', 1500)],
            [new CalorieOutDetail(null, 1, 5, 'Aktivitas harian', 2000)]
        );
        $this->assertEqualsFloat(-200, $record->getBalance());
        $this->assertSame(BalanceStatus::DEFICIT, $record->getStatus());
    }

    /** @testcase TC-U07 Detail dikelompokkan per kategori untuk halaman detail (FR-07) */
    public function testGroupByCategory(): void
    {
        $record = new DailyRecord(1, 1, '2026-11-24');
        $record->setDetails([
            new CalorieInDetail(null, 1, 1, 'Roti', 200, 'Breakfast'),
            new CalorieInDetail(null, 1, 1, 'Telur', 150, 'Breakfast'),
            new CalorieInDetail(null, 1, 3, 'Soto', 450, 'Dinner'),
        ], []);
        $groups = $record->groupByCategory(EntryType::IN);
        $this->assertCount(2, $groups);
        $this->assertEqualsFloat(350, $groups['Breakfast']['total']);
        $this->assertCount(2, $groups['Breakfast']['items']);
        $this->assertSame([], $record->groupByCategory(EntryType::OUT));
    }
}
