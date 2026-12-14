<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Request;
use App\Core\Router;
use App\Enums\BalanceStatus;
use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;
use App\Services\HealthCalculator;
use App\Support\Formatter;
use App\Support\Paginator;
use App\Support\RecordFilter;
use DateTimeImmutable;
use Tests\TestCase;

final class SupportTest extends TestCase
{
    /** @testcase TC-U08 BMI dan kategorinya (WHO) */
    public function testBmi(): void
    {
        $this->assertEqualsFloat(23.2, HealthCalculator::bmi(68.5, 172));
        $this->assertSame('Normal', HealthCalculator::bmiCategory(23.2));
        $this->assertSame('Berat badan kurang', HealthCalculator::bmiCategory(18.4));
        $this->assertSame('Normal', HealthCalculator::bmiCategory(18.5));
        $this->assertSame('Berat badan berlebih', HealthCalculator::bmiCategory(25.0));
        $this->assertSame('Obesitas', HealthCalculator::bmiCategory(30.0));
        $this->assertEqualsFloat(0.0, HealthCalculator::bmi(60, 0), 0.001, 'Tinggi 0 tidak boleh error pembagian nol');
    }

    /** @testcase TC-U09 BMR Mifflin-St Jeor untuk laki-laki dan perempuan */
    public function testBmr(): void
    {
        // 10*70 + 6.25*175 - 5*25 + 5 = 1673.75
        $this->assertEqualsFloat(1674, HealthCalculator::bmr('Laki-laki', 70, 175, 25));
        // 10*55 + 6.25*160 - 5*30 - 161 = 1239
        $this->assertEqualsFloat(1239, HealthCalculator::bmr('Perempuan', 55, 160, 30));
    }

    /** @testcase TC-U10 Pencarian: kata status dipisah dari teks, nama bulan Indonesia diterjemahkan */
    public function testRecordFilterParsing(): void
    {
        $filter = new RecordFilter('surplus Nov');
        $this->assertSame(BalanceStatus::SURPLUS, $filter->status());
        $this->assertSame('Nov', $filter->textTerm());

        $filter = new RecordFilter('24 Agustus');
        $this->assertNull($filter->status());
        $this->assertSame('24 aug', $filter->textTerm());

        $this->assertSame(BalanceStatus::DEFICIT, (new RecordFilter('defisit'))->status());
    }

    /** @testcase TC-U11 Rentang waktu "Semua Waktu" dan rentang kustom yang terbalik (FR-14) */
    public function testRecordFilterBounds(): void
    {
        $today = new DateTimeImmutable('2026-11-24');
        $this->assertSame(['2026-11-18', '2026-11-24'], (new RecordFilter('', '', '7d'))->dateBounds($today));
        $this->assertSame(['2026-01-01', '2026-12-31'], (new RecordFilter('', '', 'year'))->dateBounds($today));
        $this->assertSame(['2026-11-01', '2026-11-20'], (new RecordFilter('', '', 'custom', '2026-11-20', '2026-11-01'))->dateBounds($today));
        $this->assertSame([null, null], (new RecordFilter())->dateBounds($today));
    }

    /** @testcase TC-U12 Parameter filter tidak valid diabaikan (bulan, rentang, tanggal) */
    public function testRecordFilterSanitizesRequest(): void
    {
        $request = new Request('GET', ['q' => '  nov 24 ', 'month' => '2026-13', 'range' => 'forever', 'from' => '2026-02-31']);
        $filter = RecordFilter::fromRequest($request);
        $this->assertSame('nov 24', $filter->search);
        $this->assertSame('', $filter->month);
        $this->assertSame('', $filter->range);
        $this->assertSame('', $filter->from);
        $this->assertSame(['q' => 'nov 24'], $filter->toQuery());
    }

    /** @testcase TC-U13 Paginasi: rentang data, batas halaman, dan penanda "…" (FR-06) */
    public function testPaginator(): void
    {
        $p = new Paginator(array_fill(0, 6, 'x'), 16, 2, 10);
        $this->assertSame(2, $p->totalPages);
        $this->assertSame(11, $p->from());
        $this->assertSame(16, $p->to());
        $this->assertTrue($p->hasPrevious());
        $this->assertFalse($p->hasNext());

        $clamped = new Paginator([], 16, 99, 10);
        $this->assertSame(2, $clamped->page);

        $many = new Paginator([], 200, 10, 10);
        $this->assertSame([1, null, 9, 10, 11, null, 20], $many->pageNumbers());

        $empty = new Paginator([], 0, 1, 10);
        $this->assertSame(0, $empty->from());
        $this->assertTrue($empty->isEmpty());
    }

    /** @testcase TC-U14 Format angka dan tanggal seperti UI referensi */
    public function testFormatter(): void
    {
        $this->assertSame('2,200', Formatter::kcal(2200));
        $this->assertSame('150.5', Formatter::kcal(150.5));
        $this->assertSame('+200', Formatter::signed(200));
        $this->assertSame('−250', Formatter::signed(-250));
        $this->assertSame('0', Formatter::signed(0));
        $this->assertSame('24 November 2026', Formatter::longDate('2026-11-24'));
        $this->assertSame('Nov 24', Formatter::shortDate('2026-11-24'));
        $this->assertSame('Selasa, 24 November 2026', Formatter::fullDate('2026-11-24'));
        $this->assertSame('1250', Formatter::plainNumber(1250.00));
        $this->assertSame('0', Formatter::plainNumber(0.0));
    }

    /** @testcase TC-U15 Router: route dikenal, route tidak ada (404), method salah (405) */
    public function testRouter(): void
    {
        $router = Router::fromArray(require BASE_PATH . '/config/routes.php');
        [$class, $action] = $router->resolve(new Request('GET', ['r' => 'records/create']));
        $this->assertSame('App\\Controllers\\RecordController', $class);
        $this->assertSame('create', $action);

        $this->assertSame('dashboard', (new Request('GET'))->route());
        $this->assertThrows(NotFoundException::class, fn () => $router->resolve(new Request('GET', ['r' => 'admin'])));
        $this->assertThrows(MethodNotAllowedException::class, fn () => $router->resolve(new Request('GET', ['r' => 'records/delete'])));
    }
}
