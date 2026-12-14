<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Exceptions\DatabaseException;
use mysqli_sql_exception;
use mysqli_stmt;

/**
 * Induk semua repository. Seluruh query dijalankan lewat prepared statement
 * (bind_param), sehingga input pengguna tidak pernah digabung langsung ke SQL.
 */
abstract class BaseRepository
{
    public function __construct(protected Database $db)
    {
    }

    /** @return list<array<string, mixed>> */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->run($sql, $params);
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    /** @return array<string, mixed>|null */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    protected function fetchValue(string $sql, array $params = []): mixed
    {
        $row = $this->fetchOne($sql, $params);
        return $row === null ? null : reset($row);
    }

    /** INSERT, mengembalikan ID baru. */
    protected function insert(string $sql, array $params): int
    {
        $stmt = $this->run($sql, $params);
        $id = (int) $stmt->insert_id;
        $stmt->close();
        return $id;
    }

    /** UPDATE/DELETE, mengembalikan jumlah baris yang terpengaruh. */
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->run($sql, $params);
        $affected = (int) $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }

    private function run(string $sql, array $params): mysqli_stmt
    {
        try {
            $stmt = $this->db->connection()->prepare($sql);
            if ($params !== []) {
                $types = '';
                $values = [];
                foreach ($params as $param) {
                    if (is_bool($param)) {
                        $param = (int) $param;
                    }
                    $types .= match (true) {
                        is_int($param) => 'i',
                        is_float($param) => 'd',
                        default => 's',
                    };
                    $values[] = $param;
                }
                $stmt->bind_param($types, ...$values);
            }
            $stmt->execute();
            return $stmt;
        } catch (mysqli_sql_exception $e) {
            throw new DatabaseException(
                'Operasi database gagal dijalankan.',
                (int) $e->getCode(),
                $e
            );
        }
    }
}
