<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Validator;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\CalorieEntry;
use App\Models\DailyRecord;
use App\Models\User;
use App\Repositories\DailyRecordRepository;
use App\Services\RecordService;
use App\Support\Formatter;
use App\Support\RecordFilter;

/**
 * CRUD catatan kalori harian (FR-05 s.d. FR-09) dan export CSV.
 */
final class RecordController extends Controller
{
    /** Kunci query yang boleh dibawa kembali ke dashboard setelah hapus. */
    private const RETURN_KEYS = ['q', 'month', 'range', 'from', 'to', 'page', 'per_page', 'period'];

    /** FR-05: form "Log Calorie Record". */
    public function create(): Response
    {
        $user = $this->requireUser();
        $service = $this->service();

        $date = $this->request->string('date');
        $date = Validator::parseDate($date) ? $date : date('Y-m-d');

        // Jika tanggal tersebut sudah punya catatan, langsung arahkan ke form edit.
        $existing = $this->container->get(DailyRecordRepository::class)->findByDate((int) $user->getId(), $date);
        if ($existing !== null && $this->request->query('date') !== null) {
            return $this->redirectWith('info', 'Tanggal ' . Formatter::longDate($date) . ' sudah memiliki catatan. Silakan perbarui di sini.', 'records/edit', ['id' => $existing->getId()]);
        }

        return $this->form($user, null, [
            'record_date' => $date,
            'notes' => '',
            'in' => [['category_id' => '', 'name' => '', 'calories' => '']],
            'out' => [['category_id' => '', 'name' => '', 'calories' => '']],
        ], [], $service->categoryOptions(), $existing);
    }

    public function store(): Response
    {
        $this->verifyCsrf();
        $user = $this->requireUser();
        $service = $this->service();

        try {
            $id = $service->create($user, $this->request->all());
        } catch (ValidationException $e) {
            return $this->form($user, null, $this->oldInput(), $e->getErrors(), $service->categoryOptions(), null, $e->getMessage(), 422);
        }

        $record = $service->getWithDetails($id, $user);
        return $this->redirectWith('success', sprintf(
            'Catatan %s tersimpan. Balance %s kcal (%s).',
            Formatter::longDate($record->getRecordDate()),
            Formatter::signed($record->getBalance()),
            $record->getStatus()->labelId()
        ));
    }

    /** FR-07: detail lengkap satu catatan. */
    public function show(): Response
    {
        $user = $this->requireUser();
        $record = $this->service()->getWithDetails($this->requireId(), $user);

        return $this->render('records/show', [
            'pageTitle' => 'Detail ' . Formatter::longDate($record->getRecordDate()),
            'activeNav' => 'dashboard',
            'record' => $record,
            'user' => $user,
        ]);
    }

    /** FR-08: form "Edit Calorie Record" berisi data lama. */
    public function edit(): Response
    {
        $user = $this->requireUser();
        $service = $this->service();
        $record = $service->getWithDetails($this->requireId(), $user);

        $toRows = static fn (array $entries) => array_map(static fn (CalorieEntry $e) => [
            'category_id' => (string) $e->getCategoryId(),
            'name' => $e->getName(),
            'calories' => Formatter::plainNumber($e->getCalories()),
        ], $entries);

        $in = $toRows($record->getInDetails());
        $out = $toRows($record->getOutDetails());

        return $this->form($user, $record, [
            'record_date' => $record->getRecordDate(),
            'notes' => (string) $record->getNotes(),
            'in' => $in ?: [['category_id' => '', 'name' => '', 'calories' => '']],
            'out' => $out ?: [['category_id' => '', 'name' => '', 'calories' => '']],
        ], [], $service->categoryOptions($record));
    }

    public function update(): Response
    {
        $this->verifyCsrf();
        $user = $this->requireUser();
        $service = $this->service();
        $id = $this->requireId();

        try {
            $service->update($user, $id, $this->request->all());
        } catch (ValidationException $e) {
            $record = $service->getWithDetails($id, $user);
            return $this->form($user, $record, $this->oldInput(), $e->getErrors(), $service->categoryOptions($record), null, $e->getMessage(), 422);
        }

        $record = $service->getWithDetails($id, $user);
        return $this->redirectWith('success', sprintf(
            'Catatan %s diperbarui. Balance dihitung ulang: %s kcal (%s).',
            Formatter::longDate($record->getRecordDate()),
            Formatter::signed($record->getBalance()),
            $record->getStatus()->labelId()
        ), 'records/show', ['id' => $id]);
    }

    /** FR-09: hapus catatan terpilih saja. */
    public function destroy(): Response
    {
        $this->verifyCsrf();
        $user = $this->requireUser();
        $record = $this->service()->delete($user, $this->requireId());

        return $this->redirectWith(
            'success',
            'Catatan ' . Formatter::longDate($record->getRecordDate()) . ' beserta seluruh detailnya telah dihapus.',
            'dashboard',
            $this->returnQuery()
        );
    }

    /** Nice to have: export statistik/record sesuai filter aktif ke CSV. */
    public function export(): Response
    {
        $user = $this->requireUser();
        $filter = RecordFilter::fromRequest($this->request);
        $records = $this->container->get(DailyRecordRepository::class)->allFiltered((int) $user->getId(), $filter);

        $rows = array_map(static fn (DailyRecord $r) => [
            $r->getRecordDate(),
            Formatter::dayName($r->getRecordDate()),
            $r->getTotalIn(),
            $r->getTotalOut(),
            $r->getBalance(),
            $r->getStatus()->label(),
            $r->getInCount(),
            $r->getOutCount(),
            (string) $r->getNotes(),
        ], $records);

        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($user->getFullName())) ?: 'user';
        return Response::csv(
            'calorie-records-' . trim($slug, '-') . '-' . date('Ymd') . '.csv',
            ['Tanggal', 'Hari', 'Calories In (kcal)', 'Calories Out (kcal)', 'Balance (kcal)', 'Status', 'Item In', 'Item Out', 'Catatan'],
            $rows
        );
    }

    private function form(
        User $user,
        ?DailyRecord $record,
        array $values,
        array $errors,
        array $categories,
        ?DailyRecord $existingForDate = null,
        ?string $formError = null,
        int $status = 200
    ): Response {
        return $this->render('records/form', [
            'pageTitle' => $record ? 'Edit Calorie Record' : 'Log Calorie Record',
            'activeNav' => 'create',
            'user' => $user,
            'record' => $record,
            'values' => $values,
            'errors' => $errors,
            'formError' => $formError,
            'categories' => $categories,
            'existingForDate' => $existingForDate,
            'limits' => $this->container->config('limits'),
        ], $status);
    }

    /** Input lama untuk ditampilkan ulang saat validasi gagal. */
    private function oldInput(): array
    {
        $in = RecordService::nonEmptyRows($this->request->input('in', []));
        $out = RecordService::nonEmptyRows($this->request->input('out', []));
        $blank = [['category_id' => '', 'name' => '', 'calories' => '']];
        return [
            'record_date' => $this->request->string('record_date'),
            'notes' => $this->request->string('notes'),
            'in' => $in ?: $blank,
            'out' => $out ?: $blank,
        ];
    }

    private function returnQuery(): array
    {
        parse_str($this->request->string('return'), $query);
        return array_intersect_key(
            array_filter($query, static fn ($v) => is_string($v) && $v !== ''),
            array_flip(self::RETURN_KEYS)
        );
    }

    private function requireId(): int
    {
        return $this->request->id() ?? throw new NotFoundException('Catatan kalori tidak ditemukan.');
    }

    private function service(): RecordService
    {
        return $this->container->get(RecordService::class);
    }
}
