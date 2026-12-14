<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\DatabaseException;
use App\Exceptions\ValidationException;
use App\Services\UserService;
use Tests\DatabaseTestCase;

final class UserServiceTest extends DatabaseTestCase
{
    private UserService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = $this->container->get(UserService::class);
    }

    /** @testcase TC-I26 Profil baru tersimpan dengan ID unik dan data tubuh (BR-01, BR-02) */
    public function testCreateUser(): void
    {
        $a = $this->service->create(['full_name' => '  Ahmad   Fauzi ', 'gender' => 'Laki-laki', 'date_of_birth' => '2003-05-14', 'height_cm' => '172', 'weight_kg' => '68,5']);
        $b = $this->service->create(['full_name' => "Siti Nur'aini", 'gender' => 'Perempuan', 'date_of_birth' => '2004-09-02', 'height_cm' => '158.5', 'weight_kg' => '52']);
        $this->assertTrue($a->getId() !== $b->getId());

        $stored = $this->users()->find((int) $a->getId());
        $this->assertSame('Ahmad Fauzi', $stored->getFullName(), 'Spasi berlebih dirapikan');
        $this->assertEqualsFloat(68.5, $stored->getWeightKg());
        $this->assertEqualsFloat(172, $stored->getHeightCm());
        $this->assertSame('2003-05-14', $stored->getDateOfBirth());
    }

    /** @testcase TC-I27 Validasi profil: nama, gender, tanggal lahir, tinggi, dan berat badan */
    public function testUserValidation(): void
    {
        $e = $this->assertThrows(ValidationException::class, fn () => $this->service->create([
            'full_name' => '<b>A</b>',
            'gender' => 'Lainnya',
            'date_of_birth' => $this->today()->modify('+1 day')->format('Y-m-d'),
            'height_cm' => '20',
            'weight_kg' => '-5',
        ]));
        $errors = $e->getErrors();
        $this->assertContains('hanya boleh berisi huruf', $errors['full_name']);
        $this->assertSame('Jenis kelamin tidak valid.', $errors['gender']);
        $this->assertSame('Tanggal lahir tidak boleh melebihi hari ini.', $errors['date_of_birth']);
        $this->assertSame('Tinggi badan minimal 50 cm.', $errors['height_cm']);
        $this->assertSame('Berat badan minimal 10 kg.', $errors['weight_kg']);

        $e = $this->assertThrows(ValidationException::class, fn () => $this->service->create([]));
        $this->assertCount(5, $e->getErrors(), 'Semua field wajib');
        $this->assertSame(0, $this->count('users'));
    }

    /** @testcase TC-I28 Edit profil memperbarui data dan BMI */
    public function testUpdateUser(): void
    {
        $user = $this->makeUser();
        $updated = $this->service->update((int) $user->getId(), ['full_name' => 'Ahmad F.', 'gender' => 'Laki-laki', 'date_of_birth' => '2003-05-14', 'height_cm' => '172', 'weight_kg' => '72']);
        $this->assertSame('Ahmad F.', $this->users()->find((int) $user->getId())->getFullName());
        $this->assertEqualsFloat(24.3, $updated->getBmi());
    }

    /** @testcase TC-I29 Profil yang masih punya catatan tidak bisa dihapus (BR-11), di level aplikasi dan database */
    public function testDeleteRules(): void
    {
        $withRecords = $this->makeUser();
        $this->makeRecord($withRecords, $this->daysAgo(0), [[1, 'Roti', 300]]);
        $e = $this->assertThrows(BusinessRuleException::class, fn () => $this->service->delete((int) $withRecords->getId()));
        $this->assertContains('1 catatan harian', $e->getMessage());

        // Foreign key fk_daily_user juga menolak penghapusan langsung
        $dbError = $this->assertThrows(DatabaseException::class, fn () => $this->users()->delete((int) $withRecords->getId()));
        $this->assertTrue($dbError->isForeignKeyViolation());

        $empty = $this->makeUser('Siti Rahma', 'Perempuan', '2004-09-02');
        $this->service->delete((int) $empty->getId());
        $this->assertSame(1, $this->count('users'));
    }
}
