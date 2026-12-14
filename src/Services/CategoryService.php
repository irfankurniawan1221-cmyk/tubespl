<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Enums\EntryType;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Category;
use App\Repositories\CategoryRepository;
use App\Repositories\InCategoryRepository;
use App\Repositories\OutCategoryRepository;

/**
 * Logika bisnis kategori makanan dan aktivitas (BR-08, BR-09, BR-12).
 */
final class CategoryService
{
    public function __construct(
        private InCategoryRepository $inCategories,
        private OutCategoryRepository $outCategories
    ) {
    }

    public function repository(EntryType $type): CategoryRepository
    {
        return $type === EntryType::IN ? $this->inCategories : $this->outCategories;
    }

    /** @return list<Category> */
    public function all(EntryType $type): array
    {
        return $this->repository($type)->all();
    }

    public function get(EntryType $type, int $id): Category
    {
        return $this->repository($type)->find($id) ?? throw new NotFoundException('Kategori tidak ditemukan.');
    }

    public function create(EntryType $type, array $input): int
    {
        [$name, $description] = $this->validate($type, $input, null);
        return $this->guardDuplicate(fn () => $this->repository($type)->create($name, $description));
    }

    public function update(EntryType $type, int $id, array $input): void
    {
        $this->get($type, $id);
        [$name, $description] = $this->validate($type, $input, $id);
        $this->guardDuplicate(fn () => $this->repository($type)->update($id, $name, $description));
    }

    /** Mengaktifkan/menonaktifkan kategori. Minimal satu kategori aktif per jenis. */
    public function toggle(EntryType $type, int $id): Category
    {
        $category = $this->get($type, $id);
        $repo = $this->repository($type);
        if ($category->isActive() && $repo->countActive() <= 1) {
            throw new BusinessRuleException('Minimal harus ada satu kategori aktif agar form pencatatan tetap bisa digunakan.');
        }
        $repo->setActive($id, !$category->isActive());
        return $this->get($type, $id);
    }

    /** BR-12: kategori yang sudah dipakai tidak boleh dihapus permanen; nonaktifkan saja. */
    public function delete(EntryType $type, int $id): Category
    {
        $category = $this->get($type, $id);
        $repo = $this->repository($type);
        $usage = $repo->usageCount($id);
        if ($usage > 0) {
            throw new BusinessRuleException(sprintf(
                'Kategori "%s" sudah dipakai pada %d item sehingga tidak dapat dihapus permanen. Nonaktifkan kategori ini sebagai gantinya.',
                $category->getName(),
                $usage
            ));
        }
        if ($category->isActive() && $repo->countActive() <= 1) {
            throw new BusinessRuleException('Kategori aktif terakhir tidak dapat dihapus.');
        }
        try {
            $repo->delete($id);
        } catch (DatabaseException $e) {
            if ($e->isForeignKeyViolation()) {
                throw new BusinessRuleException('Kategori sudah dipakai sehingga tidak dapat dihapus. Nonaktifkan saja.');
            }
            throw $e;
        }
        return $category;
    }

    /** @return array{0:string,1:?string} */
    private function validate(EntryType $type, array $input, ?int $id): array
    {
        $name = preg_replace('/\s+/', ' ', trim((string) ($input['category_name'] ?? ''))) ?? '';
        $description = trim((string) ($input['description'] ?? ''));

        $v = new Validator();
        $v->required('category_name', $name, 'Nama kategori')
            ->minLength('category_name', $name, 2, 'Nama kategori')
            ->maxLength('category_name', $name, 60, 'Nama kategori')
            ->maxLength('description', $description, 255, 'Deskripsi');

        if (!$v->hasError('category_name') && $this->repository($type)->nameExists($name, $id)) {
            $v->addError('category_name', 'Nama kategori sudah digunakan.');
        }
        $v->throwIfFailed();

        return [$name, $description === '' ? null : $description];
    }

    private function guardDuplicate(callable $work): mixed
    {
        try {
            return $work();
        } catch (DatabaseException $e) {
            if ($e->isDuplicateKey()) {
                throw new ValidationException(['category_name' => 'Nama kategori sudah digunakan.']);
            }
            throw $e;
        }
    }
}
