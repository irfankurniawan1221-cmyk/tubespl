<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\DatabaseException;
use mysqli;
use mysqli_sql_exception;
use Throwable;

/**
 * Koneksi database (MySQLi Object-Oriented) dengan pola Singleton:
 * satu request hanya membuka satu koneksi yang dipakai bersama oleh semua repository.
 */
final class Database
{
    private static ?Database $instance = null;

    private mysqli $connection;

    /** @param array{host:string,port:int,name:string,user:string,pass:string,socket:?string} $config */
    private function __construct(private array $config)
    {
        // Semua error MySQLi dilempar sebagai exception sehingga bisa ditangani terpusat.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->connection = new mysqli(
                $config['host'],
                $config['user'],
                $config['pass'],
                $config['name'],
                (int) $config['port'],
                $config['socket'] ?: null
            );
            $this->connection->set_charset('utf8mb4');
            // Samakan zona waktu MySQL dengan PHP agar created_at/updated_at konsisten.
            $this->connection->query("SET time_zone = '" . (new \DateTimeImmutable())->format('P') . "'");
        } catch (mysqli_sql_exception $e) {
            throw new DatabaseException(
                sprintf(
                    'Tidak dapat terhubung ke database "%s" di %s:%d. Pastikan MySQL di MAMP aktif, database sudah di-import, dan pengaturan di config/config.php sudah benar.',
                    $config['name'],
                    $config['host'],
                    (int) $config['port']
                ),
                (int) $e->getCode(),
                $e,
                true
            );
        }
    }

    public static function connect(array $config): self
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    /** Menutup dan melupakan koneksi (dipakai oleh pengujian). */
    public static function disconnect(): void
    {
        if (self::$instance !== null) {
            self::$instance->connection->close();
            self::$instance = null;
        }
    }

    public function connection(): mysqli
    {
        return $this->connection;
    }

    public function databaseName(): string
    {
        return $this->config['name'];
    }

    /**
     * Menjalankan callback di dalam satu transaksi.
     * Commit jika berhasil, rollback jika terjadi exception apa pun.
     *
     * @template T
     * @param callable(Database): T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $callback($this);
            $this->connection->commit();
            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();
            throw $e;
        }
    }

    public function isConnected(): bool
    {
        try {
            return (bool) $this->connection->query('SELECT 1');
        } catch (Throwable) {
            return false;
        }
    }
}
