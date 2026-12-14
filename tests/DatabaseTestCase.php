<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Container;
use App\Core\Database;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\RecordService;
use App\Services\UserService;
use DateTimeImmutable;

/**
 * Induk test yang memakai database pengujian (calorie_management_test).
 * Sebelum setiap test, seluruh tabel dikosongkan dan kategori bawaan diisi ulang
 * sehingga setiap test berjalan dari kondisi yang sama.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected Database $db;
    protected Container $container;

    public function setUp(): void
    {
        $this->db = Database::connect(TestEnvironment::config()['db']);
        TestEnvironment::resetData($this->db);
        $this->container = new Container($this->db, TestEnvironment::config());
    }

    protected function makeUser(string $name = 'Ahmad Fauzi', string $gender = 'Laki-laki', string $dob = '2003-05-14'): User
    {
        /** @var UserService $service */
        $service = $this->container->get(UserService::class);
        return $service->create([
            'full_name' => $name,
            'gender' => $gender,
            'date_of_birth' => $dob,
            'height_cm' => '172',
            'weight_kg' => '68.5',
        ]);
    }

    /**
     * Membuat record lewat RecordService (melewati validasi seperti input form).
     * @param list<array{0:int,1:string,2:float|int|string}> $in  [kategori, nama, kalori]
     * @param list<array{0:int,1:string,2:float|int|string}> $out
     */
    protected function makeRecord(User $user, string $date, array $in, array $out = [], ?string $notes = null): int
    {
        /** @var RecordService $service */
        $service = $this->container->get(RecordService::class);
        return $service->create($user, $this->recordInput($date, $in, $out, $notes));
    }

    protected function recordInput(string $date, array $in, array $out = [], ?string $notes = null): array
    {
        $map = static fn (array $rows) => array_map(static fn (array $r) => [
            'category_id' => (string) $r[0],
            'name' => $r[1],
            'calories' => (string) $r[2],
        ], $rows);
        return ['record_date' => $date, 'notes' => $notes ?? '', 'in' => $map($in), 'out' => $map($out)];
    }

    protected function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today');
    }

    protected function daysAgo(int $days): string
    {
        return $this->today()->modify("-$days days")->format('Y-m-d');
    }

    protected function users(): UserRepository
    {
        return $this->container->get(UserRepository::class);
    }

    protected function count(string $table): int
    {
        $result = $this->db->connection()->query('SELECT COUNT(*) AS n FROM `' . $table . '`');
        return (int) $result->fetch_assoc()['n'];
    }
}
