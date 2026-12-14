<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\BalanceStatus;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Services\RecordService;
use Tests\DatabaseTestCase;

final class RecordServiceTest extends DatabaseTestCase
{
    private RecordService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = $this->container->get(RecordService::class);
    }

    /** @testcase TC-I14 Simpan record + detail; total, balance, dan status dihitung dari detail (FR-05, BR-14) */
    public function testCreateRecordWithDetails(): void
    {
        $user = $this->makeUser();
        $id = $this->makeRecord($user, $this->daysAgo(0),
            [[1, 'Oatmeal pisang', 300], [2, 'Nasi ayam', '600'], [5, 'Kopi susu', '150,5']],
            [[1, 'Running 5 km', 300], [2, 'Gym', 250]],
            'Morning gym'
        );
        $record = $this->service->getWithDetails($id, $user);
        $this->assertEqualsFloat(1050.5, $record->getTotalIn());
        $this->assertEqualsFloat(550, $record->getTotalOut());
        $this->assertEqualsFloat(500.5, $record->getBalance());
        $this->assertSame(BalanceStatus::SURPLUS, $record->getStatus());
        $this->assertCount(3, $record->getInDetails());
        $this->assertSame('Breakfast', $record->getInDetails()[0]->getCategoryName());
        $this->assertSame('Morning gym', $record->getNotes());
        $this->assertSame(3, $this->count('calorie_in_details'));
        $this->assertSame(2, $this->count('calorie_out_details'));
    }

    /** @testcase TC-I15 Satu user hanya satu record per tanggal; user lain boleh di tanggal yang sama (BR-04) */
    public function testOneRecordPerUserPerDate(): void
    {
        $ahmad = $this->makeUser();
        $siti = $this->makeUser('Siti Rahma', 'Perempuan', '2004-09-02');
        $date = $this->daysAgo(2);
        $this->makeRecord($ahmad, $date, [[1, 'Roti', 300]]);

        $e = $this->assertThrows(ValidationException::class, fn () => $this->makeRecord($ahmad, $date, [[2, 'Nasi', 500]]));
        $this->assertContains('sudah ada', $e->getErrors()['record_date']);

        $this->makeRecord($siti, $date, [[2, 'Nasi', 500]]);
        $this->assertSame(2, $this->count('daily_records'));
    }

    /** @testcase TC-I16 Kalori negatif, bukan angka, di atas batas, dan nama kosong ditolak (BR-10) */
    public function testInvalidCalories(): void
    {
        $user = $this->makeUser();
        $e = $this->assertThrows(ValidationException::class, fn () => $this->makeRecord($user, $this->daysAgo(0),
            [[1, 'Roti', -100], [2, 'Nasi', 'banyak'], [3, '', 300], [4, 'Kue', '']],
            [[1, 'Lari', 10001]]
        ));
        $errors = $e->getErrors();
        $this->assertSame('Kalori tidak boleh negatif.', $errors['in.0.calories']);
        $this->assertSame('Kalori harus berupa angka.', $errors['in.1.calories']);
        $this->assertSame('Nama makanan wajib diisi.', $errors['in.2.name']);
        $this->assertSame('Kalori wajib diisi.', $errors['in.3.calories']);
        $this->assertContains('maksimal', $errors['out.0.calories']);
        $this->assertSame(0, $this->count('daily_records'), 'Tidak ada data yang tersimpan saat validasi gagal');
    }

    /** @testcase TC-I17 Setiap detail wajib memiliki kategori yang valid (BR-08, BR-09) */
    public function testCategoryRequired(): void
    {
        $user = $this->makeUser();
        $e = $this->assertThrows(ValidationException::class, fn () => $this->makeRecord($user, $this->daysAgo(0),
            [[0, 'Roti', 300], [99, 'Nasi', 500]],
            [['x', 'Lari', 200]]
        ));
        $this->assertSame('Pilih kategori.', $e->getErrors()['in.0.category_id']);
        $this->assertContains('tidak tersedia', $e->getErrors()['in.1.category_id']);
        $this->assertSame('Pilih kategori.', $e->getErrors()['out.0.category_id']);
    }

    /** @testcase TC-I18 Record tanpa item ditolak; baris kosong di form diabaikan */
    public function testEmptyRecordAndBlankRows(): void
    {
        $user = $this->makeUser();
        $e = $this->assertThrows(ValidationException::class, fn () => $this->service->create($user, [
            'record_date' => $this->daysAgo(0),
            'in' => [['category_id' => '1', 'name' => '', 'calories' => '']],
            'out' => [],
        ]));
        $this->assertArrayHasKey('items', $e->getErrors());

        $id = $this->service->create($user, [
            'record_date' => $this->daysAgo(0),
            'in' => [['category_id' => '', 'name' => '', 'calories' => ''], ['category_id' => '1', 'name' => 'Roti', 'calories' => '250']],
            'out' => [['category_id' => '', 'name' => ' ', 'calories' => '']],
        ]);
        $this->assertSame(1, $this->service->getWithDetails($id, $user)->getInCount());
        $this->assertSame(0, $this->service->getWithDetails($id, $user)->getOutCount());
    }

    /** @testcase TC-I19 Tanggal wajib, valid, tidak di masa depan, dan tidak sebelum tanggal lahir; catatan maks. 500 karakter */
    public function testDateAndNotesValidation(): void
    {
        $user = $this->makeUser();
        $cases = [
            '' => 'Tanggal wajib diisi.',
            '2026-02-30' => 'Tanggal tidak valid (format YYYY-MM-DD).',
            $this->today()->modify('+1 day')->format('Y-m-d') => 'Tanggal tidak boleh melebihi hari ini.',
            '2000-01-01' => 'Tanggal tidak boleh sebelum tanggal lahir pengguna.',
        ];
        foreach ($cases as $date => $message) {
            $e = $this->assertThrows(ValidationException::class, fn () => $this->makeRecord($user, (string) $date, [[1, 'Roti', 200]]));
            $this->assertSame($message, $e->getErrors()['record_date'], "Tanggal \"$date\"");
        }
        $e = $this->assertThrows(ValidationException::class, fn () => $this->makeRecord($user, $this->daysAgo(0), [[1, 'Roti', 200]], [], str_repeat('a', 501)));
        $this->assertArrayHasKey('notes', $e->getErrors());
    }

    /** @testcase TC-I20 Edit record mengganti detail dan menghitung ulang balance & status (FR-08, FR-12) */
    public function testUpdateRecalculates(): void
    {
        $user = $this->makeUser();
        $id = $this->makeRecord($user, $this->daysAgo(1), [[1, 'Sarapan', 700], [2, 'Makan siang', 1500]], [[5, 'Aktivitas harian', 2000]]);
        $this->assertSame(BalanceStatus::SURPLUS, $this->service->getWithDetails($id, $user)->getStatus());

        $this->service->update($user, $id, $this->recordInput($this->daysAgo(1), [[1, 'Sarapan', 300], [2, 'Makan siang', 1500]], [[5, 'Aktivitas harian', 2000]], 'Dikoreksi'));
        $record = $this->service->getWithDetails($id, $user);
        $this->assertEqualsFloat(1800, $record->getTotalIn());
        $this->assertEqualsFloat(-200, $record->getBalance());
        $this->assertSame(BalanceStatus::DEFICIT, $record->getStatus());
        $this->assertSame('Dikoreksi', $record->getNotes());
        $this->assertSame(2, $this->count('calorie_in_details'), 'Detail lama diganti, bukan ditambah');

        // Pindah ke tanggal yang sudah dipakai record lain -> ditolak
        $this->makeRecord($user, $this->daysAgo(3), [[1, 'Roti', 300]]);
        $this->assertThrows(ValidationException::class, fn () => $this->service->update($user, $id, $this->recordInput($this->daysAgo(3), [[1, 'Roti', 300]])));
    }

    /** @testcase TC-I21 Hapus record hanya menghapus record terpilih beserta detailnya (FR-09, BR-13) */
    public function testDeleteCascades(): void
    {
        $user = $this->makeUser();
        $keep = $this->makeRecord($user, $this->daysAgo(1), [[1, 'Roti', 300]], [[1, 'Lari', 200]]);
        $drop = $this->makeRecord($user, $this->daysAgo(0), [[1, 'Oat', 300], [2, 'Nasi', 500]], [[2, 'Gym', 250]]);

        $deleted = $this->service->delete($user, $drop);
        $this->assertSame($this->daysAgo(0), $deleted->getRecordDate());
        $this->assertSame(1, $this->count('daily_records'));
        $this->assertSame(1, $this->count('calorie_in_details'));
        $this->assertSame(1, $this->count('calorie_out_details'));
        $this->assertNotNull($this->service->getWithDetails($keep, $user));
        $this->assertThrows(NotFoundException::class, fn () => $this->service->delete($user, $drop), 'Hapus dua kali');
    }

    /** @testcase TC-I22 Record milik profil lain tidak dapat dilihat, diubah, atau dihapus */
    public function testRecordsAreScopedToUser(): void
    {
        $ahmad = $this->makeUser();
        $siti = $this->makeUser('Siti Rahma', 'Perempuan', '2004-09-02');
        $id = $this->makeRecord($ahmad, $this->daysAgo(0), [[1, 'Roti', 300]]);

        $this->assertThrows(NotFoundException::class, fn () => $this->service->getWithDetails($id, $siti));
        $this->assertThrows(NotFoundException::class, fn () => $this->service->update($siti, $id, $this->recordInput($this->daysAgo(0), [[1, 'X', 1]])));
        $this->assertThrows(NotFoundException::class, fn () => $this->service->delete($siti, $id));
        $this->assertSame(1, $this->count('daily_records'));
    }

    /** @testcase TC-I23 Jumlah item per jenis dibatasi (maks. 30) */
    public function testMaxItems(): void
    {
        $user = $this->makeUser();
        $rows = array_map(static fn ($i) => [2, "Item $i", 10], range(1, 31));
        $e = $this->assertThrows(ValidationException::class, fn () => $this->makeRecord($user, $this->daysAgo(0), $rows));
        $this->assertContains('Maksimal 30 item', $e->getErrors()['items']);
    }
}
