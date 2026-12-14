<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Exceptions\DatabaseException;
use RuntimeException;
use Tests\DatabaseTestCase;
use Tests\TestEnvironment;

final class DatabaseTest extends DatabaseTestCase
{
    /** @testcase TC-I12 Koneksi MySQLi aktif; transaksi di-rollback jika terjadi error */
    public function testConnectionAndTransactionRollback(): void
    {
        $this->assertTrue($this->db->isConnected());
        $user = $this->makeUser();

        $this->assertThrows(RuntimeException::class, function () use ($user): void {
            $this->db->transaction(function (Database $db) use ($user): void {
                $db->connection()->query("INSERT INTO daily_records (user_id, record_date) VALUES ({$user->getId()}, '2026-11-24')");
                throw new RuntimeException('Simulasi kegagalan saat menyimpan detail');
            });
        });
        $this->assertSame(0, $this->count('daily_records'), 'Record tidak boleh tersimpan setengah jalan');
    }

    /** @testcase TC-I13 Kredensial/port salah menghasilkan DatabaseException (503) dengan pesan yang jelas */
    public function testConnectionFailure(): void
    {
        Database::disconnect();
        $config = TestEnvironment::config()['db'];
        $config['pass'] = 'password-salah';
        try {
            $e = $this->assertThrows(DatabaseException::class, fn () => Database::connect($config));
            $this->assertTrue($e->isConnectionError());
            $this->assertSame(503, $e->getStatusCode());
            $this->assertContains('config/config.php', $e->getMessage());
            $this->assertNotContains('password-salah', $e->getMessage(), 'Password tidak boleh ikut tampil');
        } finally {
            Database::disconnect();
            Database::connect(TestEnvironment::config()['db']);
        }
    }
}
