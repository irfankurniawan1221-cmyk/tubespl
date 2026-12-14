<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\EntryType;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\ValidationException;
use App\Services\CategoryService;
use App\Services\RecordService;
use Tests\DatabaseTestCase;

final class CategoryServiceTest extends DatabaseTestCase
{
    private CategoryService $categories;

    public function setUp(): void
    {
        parent::setUp();
        $this->categories = $this->container->get(CategoryService::class);
    }

    /** @testcase TC-I01 Tambah kategori; nama duplikat (beda huruf besar/kecil) dan nama kosong ditolak */
    public function testCreateAndUniqueName(): void
    {
        $id = $this->categories->create(EntryType::IN, ['category_name' => 'Supper', 'description' => 'Late night meal']);
        $this->assertSame('Supper', $this->categories->get(EntryType::IN, $id)->getName());

        $e = $this->assertThrows(ValidationException::class, fn () => $this->categories->create(EntryType::IN, ['category_name' => 'breakfast']));
        $this->assertSame('Nama kategori sudah digunakan.', $e->getErrors()['category_name']);

        $e = $this->assertThrows(ValidationException::class, fn () => $this->categories->create(EntryType::OUT, ['category_name' => '  ']));
        $this->assertArrayHasKey('category_name', $e->getErrors());

        $e = $this->assertThrows(ValidationException::class, fn () => $this->categories->create(EntryType::OUT, ['category_name' => str_repeat('a', 61)]));
        $this->assertContains('maksimal 60', $e->getErrors()['category_name']);

        // Nama yang sama boleh dipakai di jenis lain (tabel berbeda)
        $this->categories->create(EntryType::OUT, ['category_name' => 'Supper']);
        $this->assertTrue(true);
    }

    /** @testcase TC-I02 Kategori yang sudah dipakai tidak bisa dihapus permanen (BR-12) */
    public function testUsedCategoryCannotBeDeleted(): void
    {
        $user = $this->makeUser();
        $this->makeRecord($user, $this->daysAgo(0), [[1, 'Oatmeal', 300]]);

        $e = $this->assertThrows(BusinessRuleException::class, fn () => $this->categories->delete(EntryType::IN, 1));
        $this->assertContains('Nonaktifkan', $e->getMessage());
        $this->assertSame(5, $this->count('calorie_in_categories'));

        $deleted = $this->categories->delete(EntryType::IN, 4); // Snacks belum dipakai
        $this->assertSame('Snacks', $deleted->getName());
        $this->assertSame(4, $this->count('calorie_in_categories'));
    }

    /** @testcase TC-I03 Kategori dapat dinonaktifkan/diaktifkan; kategori aktif terakhir dilindungi */
    public function testToggleAndLastActiveGuard(): void
    {
        $category = $this->categories->toggle(EntryType::OUT, 3);
        $this->assertFalse($category->isActive());
        $this->assertTrue($this->categories->toggle(EntryType::OUT, 3)->isActive());

        foreach ([1, 2, 3, 4] as $id) {
            $this->categories->toggle(EntryType::OUT, $id);
        }
        $this->assertThrows(BusinessRuleException::class, fn () => $this->categories->toggle(EntryType::OUT, 5));
        $this->assertTrue($this->categories->get(EntryType::OUT, 5)->isActive());
    }

    /** @testcase TC-I04 Kategori nonaktif hilang dari form baru, tetapi tetap sah untuk record lama yang memakainya */
    public function testInactiveCategoryInForms(): void
    {
        /** @var RecordService $records */
        $records = $this->container->get(RecordService::class);
        $user = $this->makeUser();
        $id = $this->makeRecord($user, $this->daysAgo(1), [[4, 'Keripik', 250]]);
        $this->categories->toggle(EntryType::IN, 4); // nonaktifkan Snacks

        $names = array_map(fn ($c) => $c->getName(), $records->categoryOptions()['in']);
        $this->assertFalse(in_array('Snacks', $names, true), 'Snacks tidak boleh muncul di form baru');

        $e = $this->assertThrows(ValidationException::class, fn () => $records->create($user, $this->recordInput($this->daysAgo(0), [[4, 'Kacang', 100]])));
        $this->assertSame('Kategori tidak tersedia atau sudah dinonaktifkan.', $e->getErrors()['in.0.category_id']);

        $existing = $records->getWithDetails($id, $user);
        $names = array_map(fn ($c) => $c->getName(), $records->categoryOptions($existing)['in']);
        $this->assertTrue(in_array('Snacks', $names, true), 'Record lama tetap bisa diedit');
        $records->update($user, $id, $this->recordInput($this->daysAgo(1), [[4, 'Keripik', 200]]));
        $this->assertEqualsFloat(200, $records->getWithDetails($id, $user)->getTotalIn());
    }
}
