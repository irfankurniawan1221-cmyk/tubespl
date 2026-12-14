<?php
/**
 * FR-07 View Detail.
 * @var \App\Models\DailyRecord $record
 * @var \App\Models\User $user
 */

use App\Enums\EntryType;
use App\Support\Formatter;

$balance = $record->getBalance();
$tone = $balance > 0 ? 'pos' : ($balance < 0 ? 'neg' : 'zero');
$status = $record->getStatus();
$lists = [
    ['type' => EntryType::IN, 'title' => 'Makanan & minuman', 'icon' => 'utensils', 'total' => $record->getTotalIn(), 'empty' => 'Tidak ada makanan/minuman yang dicatat.'],
    ['type' => EntryType::OUT, 'title' => 'Aktivitas fisik', 'icon' => 'flame', 'total' => $record->getTotalOut(), 'empty' => 'Tidak ada aktivitas yang dicatat.'],
];
?>
<section class="page-head">
    <div class="page-head__text">
        <a class="back-link" href="<?= e(url()) ?>#records"><?= icon('arrow-left', 'icon icon--sm') ?>Kembali ke dashboard</a>
        <p class="eyebrow">Calorie Record — Detail</p>
        <h1 class="page-title"><?= e(Formatter::longDate($record->getRecordDate())) ?> <span class="badge badge--<?= e($status->value) ?> badge--lg"><?= e($status->label()) ?></span></h1>
        <p class="page-sub"><?= e(Formatter::dayName($record->getRecordDate())) ?> · <?= e($user->getFullName()) ?></p>
    </div>
    <div class="page-head__actions page-head__actions--row">
        <a class="btn btn-ghost" href="<?= e(url('records/edit', ['id' => $record->getId()])) ?>"><?= icon('edit', 'icon icon--sm') ?>Edit</a>
        <form method="post" action="<?= e(url('records/delete')) ?>" data-confirm="Hapus catatan <?= e(Formatter::longDate($record->getRecordDate())) ?>? Semua detail makanan dan aktivitas ikut terhapus.">
            <?= csrf_field($csrfToken) ?>
            <input type="hidden" name="id" value="<?= (int) $record->getId() ?>">
            <button class="btn btn-danger-ghost" type="submit"><?= icon('trash', 'icon icon--sm') ?>Hapus</button>
        </form>
    </div>
</section>

<?php if ($record->getNotes()): ?>
    <p class="note-banner"><?= icon('info', 'icon icon--sm') ?><?= e($record->getNotes()) ?></p>
<?php endif; ?>

<section class="stat-grid stat-grid--3">
    <article class="stat-card">
        <header class="stat-card__head"><span class="stat-icon stat-icon--in"><?= icon('utensils') ?></span>Calories In</header>
        <p class="stat-card__value"><?= e(kcal($record->getTotalIn())) ?></p>
        <p class="stat-card__unit"><span class="unit unit--in">kcal</span><span class="muted">• <?= $record->getInCount() ?> item</span></p>
    </article>
    <article class="stat-card">
        <header class="stat-card__head"><span class="stat-icon stat-icon--out"><?= icon('flame') ?></span>Calories Out</header>
        <p class="stat-card__value"><?= e(kcal($record->getTotalOut())) ?></p>
        <p class="stat-card__unit"><span class="unit unit--out">kcal</span><span class="muted">• <?= $record->getOutCount() ?> aktivitas</span></p>
    </article>
    <article class="stat-card">
        <header class="stat-card__head"><span class="stat-icon stat-icon--bal"><?= icon('scale') ?></span>Balance</header>
        <p class="stat-card__value tone-<?= $tone ?>"><?= e(signed_kcal($balance)) ?></p>
        <p class="stat-card__unit"><span class="unit unit--bal tone-<?= $tone ?>">kcal</span><span class="muted">• <?= e($status->description()) ?></span></p>
    </article>
</section>

<section class="detail-grid">
    <?php foreach ($lists as $list):
        $groups = $record->groupByCategory($list['type']);
        $p = $list['type']->value;
        ?>
        <article class="card detail-card">
            <header class="detail-card__head">
                <h2 class="form-card__title"><span class="stat-icon stat-icon--<?= $p ?>"><?= icon($list['icon']) ?></span><?= e($list['title']) ?></h2>
                <span class="mono strong"><?= e(kcal($list['total'])) ?> <small class="muted">kcal</small></span>
            </header>
            <?php if ($groups === []): ?>
                <p class="muted small"><?= e($list['empty']) ?></p>
            <?php endif; ?>
            <?php foreach ($groups as $category => $group): ?>
                <div class="detail-group">
                    <p class="detail-group__title"><span class="chip chip--<?= $p ?>"><?= e($category) ?></span><span class="mono muted small"><?= e(kcal($group['total'])) ?> kcal</span></p>
                    <ul class="detail-list">
                        <?php foreach ($group['items'] as $item): ?>
                            <li><span><?= e($item->getName()) ?></span><span class="mono"><?= e(kcal($item->getCalories())) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </article>
    <?php endforeach; ?>
</section>

<p class="tiny muted meta-line">Dibuat <?= e(Formatter::dateTime($record->getCreatedAt())) ?> · Terakhir diperbarui <?= e(Formatter::dateTime($record->getUpdatedAt())) ?> · record_id #<?= (int) $record->getId() ?></p>
