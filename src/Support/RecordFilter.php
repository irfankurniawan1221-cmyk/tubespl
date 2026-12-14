<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Request;
use App\Core\Validator;
use App\Enums\BalanceStatus;
use DateTimeImmutable;

/**
 * Value object berisi kriteria pencarian & filter tabel record:
 *   - q      : teks bebas; kata "surplus/defisit/seimbang" dibaca sebagai filter status (FR-13)
 *   - month  : bulan tertentu, format YYYY-MM ("Semua Tanggal")
 *   - range  : 7d / 30d / 90d / year / custom ("Semua Waktu") (FR-14)
 *   - from,to: rentang tanggal kustom
 */
final class RecordFilter
{
    public const RANGES = [
        ''       => 'Semua Waktu',
        '7d'     => '7 hari terakhir',
        '30d'    => '30 hari terakhir',
        '90d'    => '90 hari terakhir',
        'year'   => 'Tahun ini',
        'custom' => 'Rentang tanggal…',
    ];

    /** Nama bulan Indonesia -> singkatan Inggris (format DATE_FORMAT MySQL). */
    private const MONTH_ALIASES = [
        'januari' => 'jan', 'februari' => 'feb', 'pebruari' => 'feb', 'maret' => 'mar',
        'april' => 'apr', 'mei' => 'may', 'juni' => 'jun', 'juli' => 'jul',
        'agustus' => 'aug', 'agu' => 'aug', 'agt' => 'aug', 'september' => 'sep',
        'oktober' => 'oct', 'okt' => 'oct', 'november' => 'nov', 'nop' => 'nov',
        'desember' => 'dec', 'des' => 'dec',
    ];

    public function __construct(
        public readonly string $search = '',
        public readonly string $month = '',
        public readonly string $range = '',
        public readonly string $from = '',
        public readonly string $to = ''
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $search = mb_substr($request->string('q'), 0, 60);
        $month = $request->string('month');
        $range = $request->string('range');
        $from = $request->string('from');
        $to = $request->string('to');

        return new self(
            $search,
            preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : '',
            array_key_exists($range, self::RANGES) ? $range : '',
            Validator::parseDate($from) ? $from : '',
            Validator::parseDate($to) ? $to : ''
        );
    }

    public function isActive(): bool
    {
        return $this->search !== '' || $this->month !== '' || $this->range !== '';
    }

    /** Status yang diminta lewat kata kunci di kolom pencarian. */
    public function status(): ?BalanceStatus
    {
        foreach ($this->tokens() as $token) {
            if (($status = BalanceStatus::fromKeyword($token)) !== null) {
                return $status;
            }
        }
        return null;
    }

    /** Sisa teks pencarian setelah kata kunci status dibuang, bulan Indonesia diterjemahkan. */
    public function textTerm(): string
    {
        $words = [];
        foreach ($this->tokens() as $token) {
            if (BalanceStatus::fromKeyword($token) !== null) {
                continue;
            }
            $lower = mb_strtolower($token);
            $words[] = self::MONTH_ALIASES[$lower] ?? $token;
        }
        return implode(' ', $words);
    }

    /**
     * Rentang tanggal efektif [from, to] berdasarkan pilihan "Semua Waktu".
     * @return array{0:?string,1:?string}
     */
    public function dateBounds(?DateTimeImmutable $today = null): array
    {
        $today ??= new DateTimeImmutable('today');
        return match ($this->range) {
            '7d'   => [$today->modify('-6 days')->format('Y-m-d'), $today->format('Y-m-d')],
            '30d'  => [$today->modify('-29 days')->format('Y-m-d'), $today->format('Y-m-d')],
            '90d'  => [$today->modify('-89 days')->format('Y-m-d'), $today->format('Y-m-d')],
            'year' => [$today->format('Y') . '-01-01', $today->format('Y') . '-12-31'],
            'custom' => $this->customBounds(),
            default => [null, null],
        };
    }

    /** Parameter query string untuk mempertahankan filter di paginasi/export. */
    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->search,
            'month' => $this->month,
            'range' => $this->range,
            'from' => $this->range === 'custom' ? $this->from : '',
            'to' => $this->range === 'custom' ? $this->to : '',
        ], static fn ($v) => $v !== '');
    }

    /** @return array{0:?string,1:?string} */
    private function customBounds(): array
    {
        $from = $this->from !== '' ? $this->from : null;
        $to = $this->to !== '' ? $this->to : null;
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from]; // tukar jika terbalik
        }
        return [$from, $to];
    }

    /** @return list<string> */
    private function tokens(): array
    {
        return array_values(array_filter(preg_split('/\s+/', trim($this->search)) ?: [], 'strlen'));
    }
}
