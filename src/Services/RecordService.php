<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Validator;
use App\Enums\EntryType;
use App\Exceptions\DatabaseException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\CalorieEntry;
use App\Models\CalorieInDetail;
use App\Models\CalorieOutDetail;
use App\Models\DailyRecord;
use App\Models\User;
use App\Repositories\CategoryRepository;
use App\Repositories\DailyRecordRepository;
use App\Repositories\InCategoryRepository;
use App\Repositories\InDetailRepository;
use App\Repositories\OutCategoryRepository;
use App\Repositories\OutDetailRepository;
use DateTimeImmutable;

/**
 * Logika bisnis catatan harian: validasi, simpan record + detail dalam satu transaksi,
 * update (detail lama diganti), dan hapus (detail ikut terhapus / cascade).
 */
final class RecordService
{
    private int $maxItemCalories;
    private int $maxItems;
    private int $notesMax;

    public function __construct(
        private Database $db,
        private DailyRecordRepository $records,
        private InDetailRepository $inDetails,
        private OutDetailRepository $outDetails,
        private InCategoryRepository $inCategories,
        private OutCategoryRepository $outCategories,
        array $limits = []
    ) {
        $this->maxItemCalories = (int) ($limits['max_item_calories'] ?? 10000);
        $this->maxItems = (int) ($limits['max_items_per_type'] ?? 30);
        $this->notesMax = (int) ($limits['notes_max_length'] ?? 500);
    }

    /** FR-07: record lengkap dengan detail Calories In dan Out. */
    public function getWithDetails(int $recordId, User $user): DailyRecord
    {
        $record = $this->records->find($recordId, (int) $user->getId())
            ?? throw new NotFoundException('Catatan kalori tidak ditemukan.');

        /** @var list<CalorieInDetail> $in */
        $in = $this->inDetails->findByRecord($recordId);
        /** @var list<CalorieOutDetail> $out */
        $out = $this->outDetails->findByRecord($recordId);
        $record->setDetails($in, $out);
        return $record;
    }

    /** FR-05: membuat record baru beserta detailnya. Mengembalikan record_id. */
    public function create(User $user, array $input, ?DateTimeImmutable $today = null): int
    {
        $data = $this->validate($user, $input, null, $today);

        return $this->persist(function () use ($user, $data): int {
            $recordId = $this->records->create(new DailyRecord(null, (int) $user->getId(), $data['date'], $data['notes']));
            $this->saveDetails($recordId, $data['in'], $data['out']);
            return $recordId;
        });
    }

    /** FR-08 & FR-12: memperbarui record; total, balance, dan status otomatis dihitung ulang. */
    public function update(User $user, int $recordId, array $input, ?DateTimeImmutable $today = null): void
    {
        $existing = $this->getWithDetails($recordId, $user);
        $data = $this->validate($user, $input, $existing, $today);

        $this->persist(function () use ($user, $recordId, $data): void {
            $this->records->update(new DailyRecord($recordId, (int) $user->getId(), $data['date'], $data['notes']));
            $this->inDetails->deleteByRecord($recordId);
            $this->outDetails->deleteByRecord($recordId);
            $this->saveDetails($recordId, $data['in'], $data['out']);
        });
    }

    /** FR-09 & BR-13: menghapus record terpilih (detail ikut terhapus). */
    public function delete(User $user, int $recordId): DailyRecord
    {
        $record = $this->records->find($recordId, (int) $user->getId())
            ?? throw new NotFoundException('Catatan kalori tidak ditemukan atau sudah dihapus.');
        $this->records->delete($recordId, (int) $user->getId());
        return $record;
    }

    /**
     * Kategori untuk dropdown form: yang aktif, ditambah kategori nonaktif
     * yang sudah dipakai oleh record yang sedang diedit.
     * @return array{in: list<\App\Models\Category>, out: list<\App\Models\Category>}
     */
    public function categoryOptions(?DailyRecord $record = null): array
    {
        $usedIn = $record ? array_map(static fn (CalorieEntry $e) => $e->getCategoryId(), $record->getInDetails()) : [];
        $usedOut = $record ? array_map(static fn (CalorieEntry $e) => $e->getCategoryId(), $record->getOutDetails()) : [];

        $filter = static fn (array $cats, array $used) => array_values(array_filter(
            $cats,
            static fn ($c) => $c->isActive() || in_array($c->getId(), $used, true)
        ));

        return [
            'in' => $filter($this->inCategories->all(), $usedIn),
            'out' => $filter($this->outCategories->all(), $usedOut),
        ];
    }

    /**
     * Validasi seluruh input form record.
     * @return array{date:string,notes:?string,in:list<CalorieInDetail>,out:list<CalorieOutDetail>}
     */
    public function validate(User $user, array $input, ?DailyRecord $existing = null, ?DateTimeImmutable $today = null): array
    {
        $v = new Validator();
        $date = is_string($input['record_date'] ?? null) ? trim($input['record_date']) : '';
        $notes = is_string($input['notes'] ?? null) ? trim($input['notes']) : '';

        $v->required('record_date', $date, 'Tanggal')
            ->date('record_date', $date, 'Tanggal')
            ->notFuture('record_date', $date, 'Tanggal', $today)
            ->notBefore(
                'record_date',
                $date,
                new DateTimeImmutable($user->getDateOfBirth()),
                'Tanggal tidak boleh sebelum tanggal lahir pengguna.'
            )
            ->maxLength('notes', $notes, $this->notesMax, 'Catatan');

        // BR-04: satu user hanya satu record per tanggal
        if (!$v->hasError('record_date') && $this->records->existsForDate((int) $user->getId(), $date, $existing?->getId())) {
            $v->addError('record_date', 'Catatan untuk tanggal ini sudah ada. Silakan edit catatan tersebut.');
        }

        $in = $this->validateEntries(EntryType::IN, $input['in'] ?? [], $v, $existing);
        $out = $this->validateEntries(EntryType::OUT, $input['out'] ?? [], $v, $existing);

        if ($in === [] && $out === [] && !$v->hasError('items')) {
            $v->addError('items', 'Tambahkan minimal satu makanan/minuman atau satu aktivitas.');
        }

        $v->throwIfFailed();

        return ['date' => $date, 'notes' => $notes === '' ? null : $notes, 'in' => $in, 'out' => $out];
    }

    /**
     * Validasi baris detail. Baris kosong (nama & kalori kosong) diabaikan.
     * Kunci error berbentuk "in.0.name", "out.2.calories", dst.
     * @return list<CalorieEntry>
     */
    private function validateEntries(EntryType $type, mixed $rows, Validator $v, ?DailyRecord $existing): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $repository = $this->categoryRepository($type);
        $allowedCategories = $repository->activeIds();
        if ($existing !== null) {
            $used = $type === EntryType::IN ? $existing->getInDetails() : $existing->getOutDetails();
            foreach ($used as $entry) {
                $allowedCategories[] = $entry->getCategoryId();
            }
        }

        $entries = [];
        $prefix = $type->value;
        $index = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
            $caloriesRaw = is_scalar($row['calories'] ?? null) ? trim((string) $row['calories']) : '';
            $categoryRaw = is_scalar($row['category_id'] ?? null) ? (string) $row['category_id'] : '';

            if ($name === '' && $caloriesRaw === '') {
                continue; // baris kosong
            }

            $key = "$prefix.$index";
            $label = $type === EntryType::IN ? 'Nama makanan' : 'Nama aktivitas';

            $v->required("$key.name", $name, $label)
                ->maxLength("$key.name", $name, 100, $label)
                ->required("$key.calories", $caloriesRaw, 'Kalori')
                ->numberBetween("$key.calories", $caloriesRaw, 0, $this->maxItemCalories, 'Kalori', 'kcal'); // BR-10

            $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : 0;
            if ($categoryId === 0) {
                $v->addError("$key.category_id", 'Pilih kategori.'); // BR-08 / BR-09
            } elseif (!in_array($categoryId, $allowedCategories, true)) {
                $v->addError("$key.category_id", 'Kategori tidak tersedia atau sudah dinonaktifkan.');
            }

            $calories = Validator::toNumber($caloriesRaw);
            if (!$v->hasError("$key.name") && !$v->hasError("$key.calories") && !$v->hasError("$key.category_id") && $calories !== null) {
                $calories = round($calories, 2);
                $entries[] = $type === EntryType::IN
                    ? new CalorieInDetail(null, null, $categoryId, $name, $calories)
                    : new CalorieOutDetail(null, null, $categoryId, $name, $calories);
            }
            $index++;
        }

        if ($index > $this->maxItems) {
            $v->addError('items', sprintf('Maksimal %d item per jenis dalam satu catatan.', $this->maxItems));
        }

        return $entries;
    }

    /** @param list<CalorieEntry> $in @param list<CalorieEntry> $out */
    private function saveDetails(int $recordId, array $in, array $out): void
    {
        foreach ($in as $entry) {
            $this->inDetails->insertForRecord($recordId, $entry);
        }
        foreach ($out as $entry) {
            $this->outDetails->insertForRecord($recordId, $entry);
        }
    }

    /** Menjalankan penyimpanan dalam transaksi; duplikasi tanggal (race condition) jadi error validasi. */
    private function persist(callable $work): mixed
    {
        try {
            return $this->db->transaction($work);
        } catch (DatabaseException $e) {
            if ($e->isDuplicateKey()) {
                throw new ValidationException(['record_date' => 'Catatan untuk tanggal ini sudah ada.']);
            }
            throw $e;
        }
    }

    private function categoryRepository(EntryType $type): CategoryRepository
    {
        return $type === EntryType::IN ? $this->inCategories : $this->outCategories;
    }

    /**
     * Baris detail dari input form yang tidak kosong, berurutan mulai 0.
     * Dipakai untuk menampilkan ulang form saat validasi gagal; urutannya sama
     * dengan kunci error ("in.0.name", ...).
     * @return list<array{category_id:string,name:string,calories:string}>
     */
    public static function nonEmptyRows(mixed $rows): array
    {
        $result = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
            $calories = is_scalar($row['calories'] ?? null) ? trim((string) $row['calories']) : '';
            if ($name === '' && $calories === '') {
                continue;
            }
            $result[] = [
                'category_id' => is_scalar($row['category_id'] ?? null) ? (string) $row['category_id'] : '',
                'name' => $name,
                'calories' => $calories,
            ];
        }
        return $result;
    }
}
