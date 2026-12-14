<?php
/**
 * FR-05 / FR-08: form "Log Calorie Record" & "Edit Calorie Record".
 * @var \App\Models\User $user
 * @var ?\App\Models\DailyRecord $record
 * @var array{record_date:string,notes:string,in:list<array>,out:list<array>} $values
 * @var array<string,string> $errors
 * @var ?string $formError
 * @var array{in:list<\App\Models\Category>,out:list<\App\Models\Category>} $categories
 * @var ?\App\Models\DailyRecord $existingForDate
 * @var array $limits
 */

use App\Core\Validator;
use App\Enums\EntryType;
use App\Support\Formatter;

$isEdit = $record !== null;
$sumRows = static fn (array $rows) => array_sum(array_map(static fn ($r) => (float) (Validator::toNumber($r['calories'] ?? '') ?? 0), $rows));
$totalIn = $sumRows($values['in']);
$totalOut = $sumRows($values['out']);
$balance = round($totalIn - $totalOut, 2);
$status = \App\Enums\BalanceStatus::fromBalance($balance);
$maxCal = (int) ($limits['max_item_calories'] ?? 10000);
$notesMax = (int) ($limits['notes_max_length'] ?? 500);

$sections = [
    ['type' => EntryType::IN, 'title' => 'Calories In', 'subtitle' => 'Makanan & minuman yang dikonsumsi', 'icon' => 'utensils', 'placeholder' => 'mis. Nasi ayam bakar', 'add' => 'Tambah makanan'],
    ['type' => EntryType::OUT, 'title' => 'Calories Out', 'subtitle' => 'Aktivitas fisik & estimasi kalori terbakar', 'icon' => 'flame', 'placeholder' => 'mis. Jogging 5 km', 'add' => 'Tambah aktivitas'],
];

/** Satu baris detail; $i = indeks, atau "__INDEX__" untuk template JavaScript. */
$renderRow = static function (EntryType $type, string|int $i, array $row, array $cats, array $errors, string $placeholder, int $maxCal): string {
    $p = $type->value;
    $key = "$p.$i";
    ob_start(); ?>
    <div class="entry-row<?= (isset($errors["$key.name"]) || isset($errors["$key.calories"]) || isset($errors["$key.category_id"])) ? ' has-error' : '' ?>" data-row>
        <div class="field field--cat">
            <label class="field__label" for="<?= $p ?>-<?= $i ?>-cat">Kategori</label>
            <div class="select-field">
                <select id="<?= $p ?>-<?= $i ?>-cat" name="<?= $p ?>[<?= $i ?>][category_id]" class="<?= has_error($errors, "$key.category_id") ?>" required>
                    <option value="">Pilih…</option>
                    <?php foreach ($cats as $cat): ?>
                        <option value="<?= (int) $cat->getId() ?>"<?= (string) $cat->getId() === (string) ($row['category_id'] ?? '') ? ' selected' : '' ?>><?= e($cat->getName()) ?><?= $cat->isActive() ? '' : ' (nonaktif)' ?></option>
                    <?php endforeach; ?>
                </select>
                <?= icon('chevron-down', 'icon icon--sm select-field__chev') ?>
            </div>
            <?= field_error($errors, "$key.category_id") ?>
        </div>
        <div class="field field--name">
            <label class="field__label" for="<?= $p ?>-<?= $i ?>-name"><?= e($type->itemLabel()) ?></label>
            <input id="<?= $p ?>-<?= $i ?>-name" type="text" name="<?= $p ?>[<?= $i ?>][name]" value="<?= e($row['name'] ?? '') ?>" maxlength="100" placeholder="<?= e($placeholder) ?>" class="<?= has_error($errors, "$key.name") ?>" autocomplete="off">
            <?= field_error($errors, "$key.name") ?>
        </div>
        <div class="field field--cal">
            <label class="field__label" for="<?= $p ?>-<?= $i ?>-cal">Kalori</label>
            <div class="input-suffix">
                <input id="<?= $p ?>-<?= $i ?>-cal" type="number" inputmode="decimal" step="0.01" min="0" max="<?= $maxCal ?>" name="<?= $p ?>[<?= $i ?>][calories]" value="<?= e($row['calories'] ?? '') ?>" placeholder="0" class="mono<?= has_error($errors, "$key.calories") ?>" data-cal="<?= $p ?>">
                <span>kcal</span>
            </div>
            <?= field_error($errors, "$key.calories") ?>
        </div>
        <button type="button" class="icon-btn icon-btn--danger entry-row__remove" data-remove-row title="Hapus baris" aria-label="Hapus baris"><?= icon('trash') ?></button>
    </div>
    <?php return (string) ob_get_clean();
};
?>
<section class="page-head page-head--form">
    <div class="page-head__text">
        <a class="back-link" href="<?= e($isEdit ? url('records/show', ['id' => $record->getId()]) : url()) ?>"><?= icon('arrow-left', 'icon icon--sm') ?><?= $isEdit ? 'Kembali ke detail' : 'Kembali ke dashboard' ?></a>
        <p class="eyebrow">Calorie Tracker — <?= $isEdit ? 'Update' : 'Create' ?></p>
        <h1 class="page-title"><?= $isEdit ? 'Edit Calorie Record' : 'Log Calorie Record' ?></h1>
        <p class="page-sub">Profil: <strong><?= e($user->getFullName()) ?></strong><?= $isEdit ? ' · ' . e(Formatter::fullDate($record->getRecordDate())) : '' ?></p>
    </div>
</section>

<?php if ($formError): ?>
    <div class="flash flash--error" role="alert"><?= icon('alert', 'icon flash__icon') ?><p><?= e($formError) ?><?= isset($errors['items']) ? ' ' . e($errors['items']) : '' ?></p></div>
<?php endif; ?>
<?php if (!$isEdit && $existingForDate !== null): ?>
    <div class="flash flash--info"><?= icon('info', 'icon flash__icon') ?><p>Hari ini sudah memiliki catatan. <a href="<?= e(url('records/edit', ['id' => $existingForDate->getId()])) ?>">Edit catatan hari ini</a> atau pilih tanggal lain di bawah.</p></div>
<?php endif; ?>

<form class="record-form" method="post" action="<?= e($isEdit ? url('records/update') : url('records/store')) ?>" novalidate data-record-form>
    <?= csrf_field($csrfToken) ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $record->getId() ?>"><?php endif; ?>

    <div class="record-form__main">
        <section class="card form-card">
            <h2 class="form-card__title"><span class="stat-icon stat-icon--rec"><?= icon('calendar') ?></span>Informasi harian</h2>
            <div class="form-grid">
                <div class="field">
                    <label class="field__label is-visible" for="record_date">Tanggal <span class="req">*</span></label>
                    <input id="record_date" type="date" name="record_date" value="<?= e($values['record_date']) ?>" max="<?= date('Y-m-d') ?>" min="<?= e($user->getDateOfBirth()) ?>" required class="<?= has_error($errors, 'record_date') ?>">
                    <?= field_error($errors, 'record_date') ?>
                    <p class="hint">Satu tanggal hanya boleh memiliki satu catatan.</p>
                </div>
                <div class="field field--wide">
                    <label class="field__label is-visible" for="notes">Catatan <span class="muted">(opsional)</span></label>
                    <textarea id="notes" name="notes" rows="2" maxlength="<?= $notesMax ?>" placeholder="mis. Morning gym & protein shake" class="<?= has_error($errors, 'notes') ?>" data-counter="notes-count"><?= e($values['notes']) ?></textarea>
                    <?= field_error($errors, 'notes') ?>
                    <p class="hint"><span id="notes-count"><?= mb_strlen($values['notes']) ?></span>/<?= $notesMax ?> karakter</p>
                </div>
            </div>
        </section>

        <?php if (isset($errors['items']) && !$formError): ?>
            <div class="flash flash--error" role="alert"><?= icon('alert', 'icon flash__icon') ?><p><?= e($errors['items']) ?></p></div>
        <?php endif; ?>

        <?php foreach ($sections as $section):
            $type = $section['type'];
            $p = $type->value;
            $rows = $values[$p];
            $cats = $categories[$p];
            ?>
            <section class="card form-card entries" data-entries="<?= $p ?>">
                <div class="entries__head">
                    <h2 class="form-card__title"><span class="stat-icon stat-icon--<?= $p ?>"><?= icon($section['icon']) ?></span><?= e($section['title']) ?></h2>
                    <p class="entries__subtotal">Subtotal <strong class="mono" data-subtotal="<?= $p ?>"><?= e(kcal($p === 'in' ? $totalIn : $totalOut)) ?></strong> kcal</p>
                </div>
                <p class="card-desc"><?= e($section['subtitle']) ?></p>

                <div class="entry-head" aria-hidden="true">
                    <span>Kategori</span><span><?= e($type->itemLabel()) ?></span><span>Kalori</span><span></span>
                </div>
                <div class="entry-list" data-list="<?= $p ?>">
                    <?php foreach ($rows as $i => $row): ?>
                        <?= $renderRow($type, $i, $row, $cats, $errors, $section['placeholder'], $maxCal) ?>
                    <?php endforeach; ?>
                </div>
                <template data-template="<?= $p ?>"><?= $renderRow($type, '__INDEX__', [], $cats, [], $section['placeholder'], $maxCal) ?></template>
                <button type="button" class="btn btn-ghost btn-sm entries__add" data-add-row="<?= $p ?>"><?= icon('plus', 'icon icon--sm') ?><?= e($section['add']) ?></button>
            </section>
        <?php endforeach; ?>
    </div>

    <aside class="record-form__aside">
        <section class="card balance-panel" aria-live="polite">
            <h2 class="balance-panel__title"><span class="dot dot--live"></span>Real-time Balance</h2>
            <dl class="balance-panel__rows">
                <div><dt><span class="swatch swatch--in"></span>Calories In</dt><dd class="mono" data-total="in"><?= e(kcal($totalIn)) ?></dd></div>
                <div><dt><span class="swatch swatch--out"></span>Calories Out</dt><dd class="mono" data-total="out"><?= e(kcal($totalOut)) ?></dd></div>
            </dl>
            <div class="balance-panel__result">
                <p class="balance-panel__label">Balance (In − Out)</p>
                <p class="balance-panel__value mono tone-<?= $balance > 0 ? 'pos' : ($balance < 0 ? 'neg' : 'zero') ?>" data-balance><?= e(signed_kcal($balance)) ?></p>
                <span class="badge badge--<?= e($status->value) ?>" data-status><?= e($status->label()) ?></span>
            </div>
            <div class="balance-meter" aria-hidden="true">
                <span class="balance-meter__in" data-meter="in"></span>
                <span class="balance-meter__out" data-meter="out"></span>
            </div>
            <p class="tiny muted">Total dihitung dari seluruh item. Status: Surplus jika &gt; 0, Deficit jika &lt; 0, Balanced jika = 0.</p>
            <div class="balance-panel__actions">
                <a class="btn btn-ghost" href="<?= e($isEdit ? url('records/show', ['id' => $record->getId()]) : url()) ?>">Cancel</a>
                <button class="btn btn-dark" type="submit"><?= icon('check', 'icon icon--accent') ?>Save Record</button>
            </div>
        </section>
    </aside>
</form>
