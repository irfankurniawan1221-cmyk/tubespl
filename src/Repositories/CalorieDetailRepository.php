<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CalorieEntry;

/**
 * Repository abstrak untuk tabel detail kalori (Template Method Pattern).
 * Subclass: InDetailRepository (calorie_in_details) dan OutDetailRepository (calorie_out_details).
 */
abstract class CalorieDetailRepository extends BaseRepository
{
    abstract protected function table(): string;

    abstract protected function primaryKey(): string;

    abstract protected function nameColumn(): string;

    abstract protected function categoryKey(): string;

    abstract protected function categoryTable(): string;

    abstract protected function makeEntry(array $row): CalorieEntry;

    /** @return list<CalorieEntry> */
    public function findByRecord(int $recordId): array
    {
        $sql = 'SELECT d.*, c.category_name FROM ' . $this->table() . ' d'
            . ' JOIN ' . $this->categoryTable() . ' c ON c.' . $this->categoryKey() . ' = d.' . $this->categoryKey()
            . ' WHERE d.record_id = ? ORDER BY c.' . $this->categoryKey() . ' ASC, d.' . $this->primaryKey() . ' ASC';
        return array_map(fn (array $row) => $this->makeEntry($row), $this->fetchAll($sql, [$recordId]));
    }

    public function insertForRecord(int $recordId, CalorieEntry $entry): int
    {
        return $this->insert(
            'INSERT INTO ' . $this->table() . ' (record_id, ' . $this->categoryKey() . ', ' . $this->nameColumn() . ', calories) VALUES (?, ?, ?, ?)',
            [$recordId, $entry->getCategoryId(), $entry->getName(), $entry->getCalories()]
        );
    }

    public function deleteByRecord(int $recordId): int
    {
        return $this->execute('DELETE FROM ' . $this->table() . ' WHERE record_id = ?', [$recordId]);
    }

    public function countByRecord(int $recordId): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM ' . $this->table() . ' WHERE record_id = ?', [$recordId]);
    }

    /**
     * Total kalori per kategori milik satu user pada rentang tanggal (statistik).
     * @return list<array{category_name:string,total:float,items:int}>
     */
    public function totalsByCategory(int $userId, ?string $from, ?string $to): array
    {
        $sql = 'SELECT c.category_name, SUM(d.calories) AS total, COUNT(*) AS items'
            . ' FROM ' . $this->table() . ' d'
            . ' JOIN daily_records dr ON dr.record_id = d.record_id'
            . ' JOIN ' . $this->categoryTable() . ' c ON c.' . $this->categoryKey() . ' = d.' . $this->categoryKey()
            . ' WHERE dr.user_id = ?';
        $params = [$userId];
        if ($from !== null) {
            $sql .= ' AND dr.record_date >= ?';
            $params[] = $from;
        }
        if ($to !== null) {
            $sql .= ' AND dr.record_date <= ?';
            $params[] = $to;
        }
        $sql .= ' GROUP BY c.' . $this->categoryKey() . ', c.category_name ORDER BY total DESC';

        return array_map(static fn (array $r) => [
            'category_name' => (string) $r['category_name'],
            'total' => (float) $r['total'],
            'items' => (int) $r['items'],
        ], $this->fetchAll($sql, $params));
    }
}
