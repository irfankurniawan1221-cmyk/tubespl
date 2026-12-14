<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use App\Exceptions\ValidationException;
use DateTimeImmutable;
use Tests\TestCase;

final class ValidatorTest extends TestCase
{
    /** @testcase TC-U16 Field wajib menolak nilai kosong / spasi saja */
    public function testRequired(): void
    {
        $v = new Validator();
        $v->required('a', '', 'A')->required('b', '   ', 'B')->required('c', null, 'C')->required('d', '0', 'D');
        $this->assertArrayHasKey('a', $v->errors());
        $this->assertArrayHasKey('b', $v->errors());
        $this->assertArrayHasKey('c', $v->errors());
        $this->assertFalse($v->hasError('d'), '"0" adalah nilai yang sah');
    }

    /** @testcase TC-U17 Format tanggal divalidasi termasuk tanggal yang tidak ada di kalender */
    public function testDate(): void
    {
        $v = new Validator();
        $v->date('a', '2026-02-30', 'A')->date('b', 'kemarin', 'B')->date('c', '2024-02-29', 'C')->date('d', '24/11/2026', 'D');
        $this->assertTrue($v->hasError('a'));
        $this->assertTrue($v->hasError('b'));
        $this->assertFalse($v->hasError('c'), 'Tahun kabisat valid');
        $this->assertTrue($v->hasError('d'));
    }

    /** @testcase TC-U18 Tanggal di masa depan ditolak */
    public function testNotFuture(): void
    {
        $today = new DateTimeImmutable('2026-11-24');
        $v = new Validator();
        $v->notFuture('a', '2026-11-25', 'A', $today)->notFuture('b', '2026-11-24', 'B', $today);
        $this->assertTrue($v->hasError('a'));
        $this->assertFalse($v->hasError('b'));
    }

    /** @testcase TC-U19 Angka: negatif, di atas batas, dan bukan angka ditolak (BR-10) */
    public function testNumberBetween(): void
    {
        $v = new Validator();
        $v->numberBetween('neg', '-5', 0, 10000, 'Kalori')
            ->numberBetween('big', '10001', 0, 10000, 'Kalori')
            ->numberBetween('txt', 'dua ratus', 0, 10000, 'Kalori')
            ->numberBetween('exp', '1e3', 0, 10000, 'Kalori')
            ->numberBetween('ok', '250.5', 0, 10000, 'Kalori')
            ->numberBetween('zero', '0', 0, 10000, 'Kalori');
        $this->assertSame('Kalori tidak boleh negatif.', $v->errors()['neg']);
        $this->assertContains('maksimal', $v->errors()['big']);
        $this->assertSame('Kalori harus berupa angka.', $v->errors()['txt']);
        $this->assertTrue($v->hasError('exp'));
        $this->assertFalse($v->hasError('ok'));
        $this->assertFalse($v->hasError('zero'));
    }

    /** @testcase TC-U20 Konversi angka mendukung koma desimal ("250,5") */
    public function testToNumber(): void
    {
        $this->assertEqualsFloat(250.5, Validator::toNumber('250,5'));
        $this->assertEqualsFloat(1250.5, Validator::toNumber('1.250,5'));
        $this->assertEqualsFloat(300.0, Validator::toNumber(' 300 '));
        $this->assertNull(Validator::toNumber('abc'));
        $this->assertNull(Validator::toNumber(''));
        $this->assertNull(Validator::toNumber(['1']));
    }

    /** @testcase TC-U21 Panjang teks dihitung per karakter (multibyte) dan error pertama dipertahankan */
    public function testMaxLengthAndFirstErrorWins(): void
    {
        $v = new Validator();
        $v->maxLength('a', str_repeat('é', 10), 10, 'A')->maxLength('b', str_repeat('x', 11), 10, 'B');
        $this->assertFalse($v->hasError('a'));
        $this->assertTrue($v->hasError('b'));

        $v->required('c', '', 'C')->maxLength('c', '', 10, 'C')->addError('c', 'pesan lain');
        $this->assertSame('C wajib diisi.', $v->errors()['c']);
    }

    /** @testcase TC-U22 throwIfFailed melempar ValidationException berisi daftar error */
    public function testThrowIfFailed(): void
    {
        $v = new Validator();
        $v->required('name', '', 'Nama');
        $e = $this->assertThrows(ValidationException::class, fn () => $v->throwIfFailed());
        $this->assertSame(['name' => 'Nama wajib diisi.'], $e->getErrors());
        $this->assertSame(422, $e->getStatusCode());

        (new Validator())->throwIfFailed(); // tanpa error: tidak melempar
        $this->assertTrue(true);
    }
}
