<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use mysqli;

/**
 * Menyiapkan database khusus pengujian dari database/calorie_management.sql
 * agar data asli di database calorie_management tidak tersentuh.
 */
final class TestEnvironment
{
    private static array $config = [];
    private static string $categorySeed = '';

    public static function boot(array $config): void
    {
        $config['db']['name'] = getenv('TEST_DB_NAME') ?: 'calorie_management_test';
        $config['app']['debug'] = true;
        $config['app']['log_file'] = sys_get_temp_dir() . '/calorie-tracker-test.log';
        self::$config = $config;
    }

    public static function config(): array
    {
        return self::$config;
    }

    /** Membuat ulang database pengujian dan meng-import skema. */
    public static function createDatabase(): void
    {
        $db = self::$config['db'];
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli($db['host'], $db['user'], $db['pass'], '', (int) $db['port'], $db['socket'] ?: null);
        $name = $conn->real_escape_string($db['name']);
        $conn->query("DROP DATABASE IF EXISTS `$name`");
        $conn->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db($db['name']);

        $schema = (string) file_get_contents(BASE_PATH . '/database/calorie_management.sql');
        $conn->multi_query($schema);
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
        $conn->close();

        // Simpan INSERT kategori bawaan untuk mengisi ulang data sebelum setiap test.
        preg_match_all('/INSERT INTO `calorie_(in|out)_categories`.*?;/s', $schema, $m);
        self::$categorySeed = implode("\n", $m[0]);
    }

    public static function resetData(Database $database): void
    {
        $conn = $database->connection();
        $conn->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['calorie_in_details', 'calorie_out_details', 'daily_records', 'users', 'calorie_in_categories', 'calorie_out_categories'] as $table) {
            $conn->query("TRUNCATE TABLE `$table`");
        }
        $conn->query('SET FOREIGN_KEY_CHECKS = 1');
        $conn->multi_query(self::$categorySeed);
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
    }

    public static function dropDatabase(): void
    {
        Database::disconnect();
        $db = self::$config['db'];
        $conn = new mysqli($db['host'], $db['user'], $db['pass'], '', (int) $db['port'], $db['socket'] ?: null);
        $conn->query('DROP DATABASE IF EXISTS `' . $conn->real_escape_string($db['name']) . '`');
        $conn->close();
    }
}
