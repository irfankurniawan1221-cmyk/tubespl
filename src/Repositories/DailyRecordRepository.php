<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\DailyRecord;
use App\Support\Paginator;
use App\Support\RecordFilter;
use DateTimeImmutable;

/**
 * Akses data tabel `daily_records` beserta total kalori hasil agregasi detail.
 *
 * Total In dan Out dihitung lewat dua subquery terpisah lalu di-LEFT JOIN.
 * Jika kedua tabel detail di-JOIN langsung, baris akan berlipat
 * (3 detail In x 2 detail Out = 6 baris) sehingga SUM menjadi salah.
 */
final class DailyRecordRepository extends BaseRepository
{
    private const BASE_SELECT = <<<SQL
        SELECT dr.record_id, dr.user_id, dr.record_date, dr.notes, dr.created_at, dr.updated_at,
               COALESCE(ci.total_in, 0)  AS total_in,
               COALESCE(co.total_out, 0) AS total_out,
               COALESCE(ci.item_count, 0) AS in_count,
               COALESCE(co.item_count, 0) AS out_count,
               COALESCE(ci.total_in, 0) - COALESCE(co.total_out, 0) AS balance
        FROM daily_records dr
        LEFT JOIN (
            SELECT record_id, SUM(calories) AS total_in, COUNT(*) AS item_count
            FROM calorie_in_details GROUP BY record_id
        ) ci ON ci.record_id = dr.record_id
        LEFT JOIN (
            SELECT record_id, SUM(calories) AS total_out, COUNT(*) AS item_count
            FROM calorie_out_details GROUP BY record_id
        ) co ON co.record_id = dr.record_id
        SQL;

    public function find(int $recordId, int $userId): ?DailyRecord
    {
        $row = $this->fetchOne(self::BASE_SELECT . ' WHERE dr.record_id = ? AND dr.user_id = ?', [$recordId, $userId]);
        return $row ? DailyRecord::fromRow($row) : null;
    }

    public function findByDate(int $userId, string $date): ?DailyRecord
    {
        $row = $this->fetchOne(self::BASE_SELECT . ' WHERE dr.user_id = ? AND dr.record_date = ?', [$userId, $date]);
        return $row ? DailyRecord::fromRow($row) : null;
    }

    /** BR-04: satu user hanya boleh punya satu record per tanggal. */
    public function existsForDate(int $userId, string $date, ?int $exceptRecordId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM daily_records WHERE user_id = ? AND record_date = ?';
        $params = [$userId, $date];
        if ($exceptRecordId !== null) {
            $sql .= ' AND record_id <> ?';
            $params[] = $exceptRecordId;
        }
        return (int) $this->fetchValue($sql, $params) > 0;
    }

    public function latest(int $userId): ?DailyRecord
    {
        $row = $this->fetchOne(self::BASE_SELECT . ' WHERE dr.user_id = ? ORDER BY dr.record_date DESC LIMIT 1', [$userId]);
        return $row ? DailyRecord::fromRow($row) : null;
    }

    public function countByUser(int $userId): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM daily_records WHERE user_id = ?', [$userId]);
    }

    /** FR-06, FR-13, FR-14: daftar record dengan pencarian, filter, dan paginasi. */
    public function paginate(int $userId, RecordFilter $filter, int $page, int $perPage, ?DateTimeImmutable $today = null): Paginator
    {
        [$where, $params] = $this->filterConditions($filter, $today);
        $inner = self::BASE_SELECT . ' WHERE dr.user_id = ?';
        array_unshift($params, $userId);

        $total = (int) $this->fetchValue("SELECT COUNT(*) FROM ($inner) t WHERE $where", $params);

        $page = min(max(1, $page), max(1, (int) ceil($total / max(1, $perPage))));
        $rows = $this->fetchAll(
            "SELECT * FROM ($inner) t WHERE $where ORDER BY t.record_date DESC LIMIT ? OFFSET ?",
            [...$params, $perPage, Paginator::offsetFor($page, $perPage)]
        );

        return new Paginator(
            array_map(static fn (array $row) => DailyRecord::fromRow($row), $rows),
            $total,
            $page,
            $perPage
        );
    }

    /**
     * Semua record yang cocok dengan filter (tanpa paginasi), untuk export CSV.
     * @return list<DailyRecord>
     */
    public function allFiltered(int $userId, RecordFilter $filter, ?DateTimeImmutable $today = null): array
    {
        [$where, $params] = $this->filterConditions($filter, $today);
        $rows = $this->fetchAll(
            'SELECT * FROM (' . self::BASE_SELECT . ' WHERE dr.user_id = ?) t WHERE ' . $where . ' ORDER BY t.record_date DESC',
            [$userId, ...$params]
        );
        return array_map(static fn (array $row) => DailyRecord::fromRow($row), $rows);
    }

    /**
     * Record dalam rentang tanggal, urut naik (untuk grafik).
     * @return list<DailyRecord>
     */
    public function between(int $userId, string $from, string $to): array
    {
        $rows = $this->fetchAll(
            self::BASE_SELECT . ' WHERE dr.user_id = ? AND dr.record_date BETWEEN ? AND ? ORDER BY dr.record_date ASC',
            [$userId, $from, $to]
        );
        return array_map(static fn (array $row) => DailyRecord::fromRow($row), $rows);
    }

    /**
     * Statistik agregat (rata-rata, jumlah hari per status) pada rentang tanggal.
     * @return array{days:int,avg_in:float,avg_out:float,avg_balance:float,sum_in:float,sum_out:float,surplus_days:int,deficit_days:int,balanced_days:int,max_in:float,max_out:float}
     */
    public function aggregate(int $userId, ?string $from, ?string $to): array
    {
        $sql = 'SELECT COUNT(*) AS days, AVG(t.total_in) AS avg_in, AVG(t.total_out) AS avg_out, AVG(t.balance) AS avg_balance,'
            . ' SUM(t.total_in) AS sum_in, SUM(t.total_out) AS sum_out,'
            . ' SUM(CASE WHEN t.balance > 0 THEN 1 ELSE 0 END) AS surplus_days,'
            . ' SUM(CASE WHEN t.balance < 0 THEN 1 ELSE 0 END) AS deficit_days,'
            . ' SUM(CASE WHEN t.balance = 0 THEN 1 ELSE 0 END) AS balanced_days,'
            . ' MAX(t.total_in) AS max_in, MAX(t.total_out) AS max_out'
            . ' FROM (' . self::BASE_SELECT . ' WHERE dr.user_id = ?) t WHERE 1 = 1';
        $params = [$userId];
        if ($from !== null) {
            $sql .= ' AND t.record_date >= ?';
            $params[] = $from;
        }
        if ($to !== null) {
            $sql .= ' AND t.record_date <= ?';
            $params[] = $to;
        }
        $row = $this->fetchOne($sql, $params) ?? [];

        return [
            'days' => (int) ($row['days'] ?? 0),
            'avg_in' => round((float) ($row['avg_in'] ?? 0), 1),
            'avg_out' => round((float) ($row['avg_out'] ?? 0), 1),
            'avg_balance' => round((float) ($row['avg_balance'] ?? 0), 1),
            'sum_in' => (float) ($row['sum_in'] ?? 0),
            'sum_out' => (float) ($row['sum_out'] ?? 0),
            'surplus_days' => (int) ($row['surplus_days'] ?? 0),
            'deficit_days' => (int) ($row['deficit_days'] ?? 0),
            'balanced_days' => (int) ($row['balanced_days'] ?? 0),
            'max_in' => (float) ($row['max_in'] ?? 0),
            'max_out' => (float) ($row['max_out'] ?? 0),
        ];
    }

    /**
     * Daftar bulan yang memiliki record (opsi dropdown "Semua Tanggal").
     * @return list<string> format YYYY-MM, terbaru dulu
     */
    public function months(int $userId): array
    {
        $rows = $this->fetchAll(
            "SELECT DISTINCT DATE_FORMAT(record_date, '%Y-%m') AS ym FROM daily_records WHERE user_id = ? ORDER BY ym DESC",
            [$userId]
        );
        return array_map(static fn (array $r) => (string) $r['ym'], $rows);
    }

    public function create(DailyRecord $record): int
    {
        return $this->insert(
            'INSERT INTO daily_records (user_id, record_date, notes) VALUES (?, ?, ?)',
            [$record->getUserId(), $record->getRecordDate(), $record->getNotes()]
        );
    }

    public function update(DailyRecord $record): void
    {
        $this->execute(
            'UPDATE daily_records SET record_date = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE record_id = ? AND user_id = ?',
            [$record->getRecordDate(), $record->getNotes(), (int) $record->getId(), $record->getUserId()]
        );
    }

    /** BR-13: detail ikut terhapus lewat ON DELETE CASCADE pada foreign key. */
    public function delete(int $recordId, int $userId): bool
    {
        return $this->execute('DELETE FROM daily_records WHERE record_id = ? AND user_id = ?', [$recordId, $userId]) > 0;
    }

    /**
     * Menyusun klausa WHERE (untuk tabel turunan t) dari RecordFilter.
     * @return array{0:string,1:list<mixed>}
     */
    private function filterConditions(RecordFilter $filter, ?DateTimeImmutable $today): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if (($status = $filter->status()) !== null) {
            $conditions[] = $status->sqlCondition('t.balance');
        }

        $term = $filter->textTerm();
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $conditions[] = "(DATE_FORMAT(t.record_date, '%b %e') LIKE ?"
                . " OR DATE_FORMAT(t.record_date, '%e %b') LIKE ?"
                . " OR DATE_FORMAT(t.record_date, '%Y-%m-%d') LIKE ?"
                . " OR DATE_FORMAT(t.record_date, '%d/%m/%Y') LIKE ?"
                . " OR DATE_FORMAT(t.record_date, '%M %Y') LIKE ?"
                . ' OR t.notes LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }

        if ($filter->month !== '') {
            $conditions[] = "DATE_FORMAT(t.record_date, '%Y-%m') = ?";
            $params[] = $filter->month;
        }

        [$from, $to] = $filter->dateBounds($today);
        if ($from !== null) {
            $conditions[] = 't.record_date >= ?';
            $params[] = $from;
        }
        if ($to !== null) {
            $conditions[] = 't.record_date <= ?';
            $params[] = $to;
        }

        return [implode(' AND ', $conditions), $params];
    }
}
