<?php

declare(strict_types=1);

namespace Tests;

use Throwable;

/**
 * Kerangka pengujian minimal (tanpa Composer/PHPUnit) agar bisa langsung dijalankan di MAMP.
 * Setiap method public berawalan "test" adalah satu test case.
 * Docblock "@testcase KODE Deskripsi" dipakai sebagai nama test case di laporan.
 */
abstract class TestCase
{
    public int $assertions = 0;

    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }

    protected function assertTrue(mixed $value, string $message = 'Nilai seharusnya true'): void
    {
        $this->assertions++;
        if ($value !== true) {
            throw new AssertionFailed($message . ' (didapat: ' . self::export($value) . ')');
        }
    }

    protected function assertFalse(mixed $value, string $message = 'Nilai seharusnya false'): void
    {
        $this->assertions++;
        if ($value !== false) {
            throw new AssertionFailed($message . ' (didapat: ' . self::export($value) . ')');
        }
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($expected !== $actual) {
            throw new AssertionFailed(trim($message . ' Diharapkan ' . self::export($expected) . ', didapat ' . self::export($actual)));
        }
    }

    protected function assertEqualsFloat(float $expected, float $actual, float $delta = 0.001, string $message = ''): void
    {
        $this->assertions++;
        if (abs($expected - $actual) > $delta) {
            throw new AssertionFailed(trim("$message Diharapkan $expected, didapat $actual"));
        }
    }

    protected function assertCount(int $expected, array $items, string $message = ''): void
    {
        $this->assertSame($expected, count($items), $message ?: 'Jumlah elemen tidak sesuai.');
    }

    protected function assertNull(mixed $value, string $message = 'Nilai seharusnya null'): void
    {
        $this->assertSame(null, $value, $message);
    }

    protected function assertNotNull(mixed $value, string $message = 'Nilai tidak boleh null'): void
    {
        $this->assertions++;
        if ($value === null) {
            throw new AssertionFailed($message);
        }
    }

    protected function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertions++;
        if (!str_contains($haystack, $needle)) {
            throw new AssertionFailed(trim($message . ' Teks "' . $needle . '" tidak ditemukan.'));
        }
    }

    protected function assertNotContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertions++;
        if (str_contains($haystack, $needle)) {
            throw new AssertionFailed(trim($message . ' Teks "' . $needle . '" seharusnya tidak ada.'));
        }
    }

    protected function assertArrayHasKey(string|int $key, array $array, string $message = ''): void
    {
        $this->assertions++;
        if (!array_key_exists($key, $array)) {
            throw new AssertionFailed(trim($message . ' Key "' . $key . '" tidak ada. Key tersedia: ' . implode(', ', array_keys($array))));
        }
    }

    /**
     * Memastikan callback melempar exception dengan class tertentu.
     * @template T of Throwable
     * @param class-string<T> $class
     * @return T
     */
    protected function assertThrows(string $class, callable $callback, string $message = ''): Throwable
    {
        $this->assertions++;
        try {
            $callback();
        } catch (Throwable $e) {
            if ($e instanceof $class) {
                return $e;
            }
            throw new AssertionFailed(trim("$message Diharapkan $class, didapat " . get_class($e) . ': ' . $e->getMessage()));
        }
        throw new AssertionFailed(trim("$message Diharapkan exception $class, tetapi tidak ada exception."));
    }

    private static function export(mixed $value): string
    {
        if (is_object($value)) {
            return $value instanceof \UnitEnum ? get_class($value) . '::' . $value->name : get_class($value);
        }
        return var_export($value, true);
    }
}
