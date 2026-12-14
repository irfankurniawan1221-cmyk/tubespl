<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;

/**
 * Repository abstrak untuk tabel kategori (Template Method Pattern):
 * query ditulis sekali di sini, nama tabel/kolom disediakan subclass
 * (InCategoryRepository dan OutCategoryRepository).
 * Nama tabel berasal dari konstanta kelas, bukan dari input pengguna.
 */
abstract class CategoryRepository extends BaseRepository
{
    abstract protected function table(): string;

    abstract protected function primaryKey(): string;

    abstract protected function detailTable(): string;

    abstract protected function makeCategory(array $row): Category;

    /** @return list<Category> */
    public function all(bool $onlyActive = false): array
    {
        $sql = $this->selectSql()
            . ($onlyActive ? ' WHERE c.is_active = 1' : '')
            . ' ORDER BY c.is_active DESC, c.' . $this->primaryKey() . ' ASC';
        return array_map(fn (array $row) => $this->makeCategory($row), $this->fetchAll($sql));
    }

    /** @return list<Category> */
    public function active(): array
    {
        return $this->all(true);
    }

    public function find(int $id): ?Category
    {
        $row = $this->fetchOne($this->selectSql() . ' WHERE c.' . $this->primaryKey() . ' = ?', [$id]);
        return $row ? $this->makeCategory($row) : null;
    }

    /** Nama kategori unik (UNIQUE KEY category_name, collation case-insensitive). */
    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM ' . $this->table() . ' WHERE category_name = ?';
        $params = [$name];
        if ($exceptId !== null) {
            $sql .= ' AND ' . $this->primaryKey() . ' <> ?';
            $params[] = $exceptId;
        }
        return (int) $this->fetchValue($sql, $params) > 0;
    }

    public function create(string $name, ?string $description): int
    {
        return $this->insert(
            'INSERT INTO ' . $this->table() . ' (category_name, description, is_active) VALUES (?, ?, 1)',
            [$name, $description]
        );
    }

    public function update(int $id, string $name, ?string $description): void
    {
        $this->execute(
            'UPDATE ' . $this->table() . ' SET category_name = ?, description = ? WHERE ' . $this->primaryKey() . ' = ?',
            [$name, $description, $id]
        );
    }

    public function setActive(int $id, bool $active): void
    {
        $this->execute(
            'UPDATE ' . $this->table() . ' SET is_active = ? WHERE ' . $this->primaryKey() . ' = ?',
            [$active ? 1 : 0, $id]
        );
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM ' . $this->table() . ' WHERE ' . $this->primaryKey() . ' = ?', [$id]) > 0;
    }

    public function countActive(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM ' . $this->table() . ' WHERE is_active = 1');
    }

    /** BR-12: jumlah detail yang memakai kategori ini. */
    public function usageCount(int $id): int
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM ' . $this->detailTable() . ' WHERE ' . $this->primaryKey() . ' = ?',
            [$id]
        );
    }

    /** @return list<int> */
    public function activeIds(): array
    {
        $rows = $this->fetchAll('SELECT ' . $this->primaryKey() . ' AS id FROM ' . $this->table() . ' WHERE is_active = 1');
        return array_map(static fn (array $r) => (int) $r['id'], $rows);
    }

    private function selectSql(): string
    {
        $pk = $this->primaryKey();
        return 'SELECT c.*, (SELECT COUNT(*) FROM ' . $this->detailTable() . ' d WHERE d.' . $pk . ' = c.' . $pk . ') AS usage_count FROM '
            . $this->table() . ' c';
    }
}
