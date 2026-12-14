<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\DailyRecordRepository;
use App\Repositories\InCategoryRepository;
use App\Repositories\InDetailRepository;
use App\Repositories\OutCategoryRepository;
use App\Repositories\OutDetailRepository;
use App\Repositories\UserRepository;
use App\Services\CategoryService;
use App\Services\RecordService;
use App\Services\StatisticsService;
use App\Services\UserService;
use Closure;
use RuntimeException;

/**
 * Dependency container sederhana: membuat objek repository/service sekali (lazy)
 * lalu memakainya ulang. Controller meminta dependensi lewat get(NamaClass::class).
 */
final class Container
{
    /** @var array<string, Closure(Container): object> */
    private array $factories = [];

    /** @var array<string, object> */
    private array $instances = [];

    public function __construct(private Database $db, private array $config)
    {
        $this->registerDefaults();
    }

    public function config(string $section): array
    {
        return $this->config[$section] ?? [];
    }

    public function database(): Database
    {
        return $this->db;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (!isset($this->instances[$id])) {
            if (!isset($this->factories[$id])) {
                throw new RuntimeException('Service belum terdaftar: ' . $id);
            }
            $this->instances[$id] = ($this->factories[$id])($this);
        }
        return $this->instances[$id];
    }

    public function set(string $id, Closure $factory): void
    {
        $this->factories[$id] = $factory;
        unset($this->instances[$id]);
    }

    private function registerDefaults(): void
    {
        // Repository: satu kelas per tabel (atau pasangan tabel detail/kategori).
        $this->set(UserRepository::class, fn (Container $c) => new UserRepository($c->database()));
        $this->set(DailyRecordRepository::class, fn (Container $c) => new DailyRecordRepository($c->database()));
        $this->set(InDetailRepository::class, fn (Container $c) => new InDetailRepository($c->database()));
        $this->set(OutDetailRepository::class, fn (Container $c) => new OutDetailRepository($c->database()));
        $this->set(InCategoryRepository::class, fn (Container $c) => new InCategoryRepository($c->database()));
        $this->set(OutCategoryRepository::class, fn (Container $c) => new OutCategoryRepository($c->database()));

        // Service: logika bisnis yang memakai satu atau lebih repository.
        $this->set(UserService::class, fn (Container $c) => new UserService(
            $c->get(UserRepository::class),
            $c->config('app')['genders'] ?? ['Laki-laki', 'Perempuan']
        ));
        $this->set(RecordService::class, fn (Container $c) => new RecordService(
            $c->database(),
            $c->get(DailyRecordRepository::class),
            $c->get(InDetailRepository::class),
            $c->get(OutDetailRepository::class),
            $c->get(InCategoryRepository::class),
            $c->get(OutCategoryRepository::class),
            $c->config('limits')
        ));
        $this->set(CategoryService::class, fn (Container $c) => new CategoryService(
            $c->get(InCategoryRepository::class),
            $c->get(OutCategoryRepository::class)
        ));
        $this->set(StatisticsService::class, fn (Container $c) => new StatisticsService(
            $c->get(DailyRecordRepository::class),
            $c->get(InDetailRepository::class),
            $c->get(OutDetailRepository::class)
        ));
    }
}
