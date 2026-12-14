<?php
/**
 * Tabel Recent Records + paginasi.
 * Di layar kecil setiap baris tampil sebagai kartu (lihat CSS .records-table).
 * @var \App\Support\Paginator $records
 * @var \App\Support\RecordFilter $filter
 * @var int $perPage
 * @var list<int> $perPageOptions
 * @var string $period
 * @var string $csrfToken
 * @var bool $hasAnyRecord
 */

use App\Support\Formatter;

$baseQuery = $filter->toQuery() + ['per_page' => $perPage !== 10 ? $perPage : null, 'period' => $period !== '30' ? $period : null];
$returnQuery = http_build_query(array_filter($baseQuery + ['page' => $records->page > 1 ? $records->page : null]));
?>
<div class="card table-card">
    <?php if ($records->isEmpty()): ?>
        <div class="empty">
            <?= icon($hasAnyRecord ? 'search' : 'calendar', 'icon icon--xl') ?>
            <?php if ($hasAnyRecord): ?>
                <p class="empty__title">Tidak ada catatan yang cocok</p>
                <p class="muted">Coba kata kunci lain atau reset filter.</p>
                <a class="btn btn-ghost btn-sm" href="<?= e(url()) ?>#records"><?= icon('refresh', 'icon icon--sm') ?>Reset filter</a>
            <?php else: ?>
                <p class="empty__title">Belum ada catatan kalori</p>
                <p class="muted">Mulai dengan mencatat makanan dan aktivitas hari ini.</p>
                <a class="btn btn-dark btn-sm" href="<?= e(url('records/create')) ?>"><?= icon('plus', 'icon icon--sm icon--accent') ?>Log Record</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <table class="records-table">
            <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col" class="num">In</th>
                <th scope="col" class="num">Out</th>
                <th scope="col" class="num">Balance</th>
                <th scope="col" class="center">Status</th>
                <th scope="col" class="center">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($records->items as $record): /** @var \App\Models\DailyRecord $record */
                $status = $record->getStatus();
                $bal = $record->getBalance();
                ?>
                <tr>
                    <td class="cell-date" data-label="Date">
                        <a class="cell-date__main" href="<?= e(url('records/show', ['id' => $record->getId()])) ?>"><?= e(Formatter::shortDate($record->getRecordDate())) ?><span class="cell-date__year"> <?= e($record->getDate()->format('Y')) ?></span></a>
                        <span class="cell-date__note"><?= e($record->getNotes() ?: ($record->getInCount() . ' makanan · ' . $record->getOutCount() . ' aktivitas')) ?></span>
                    </td>
                    <td class="num mono" data-label="In"><?= e(kcal($record->getTotalIn())) ?></td>
                    <td class="num mono" data-label="Out"><?= e(kcal($record->getTotalOut())) ?></td>
                    <td class="num mono strong tone-<?= $bal > 0 ? 'pos' : ($bal < 0 ? 'neg' : 'zero') ?>" data-label="Balance"><?= e(signed_kcal($bal)) ?></td>
                    <td class="center cell-status" data-label="Status"><span class="badge badge--<?= e($status->value) ?>" title="<?= e($status->description()) ?>"><?= e($status->label()) ?></span></td>
                    <td class="cell-actions" data-label="Actions">
                        <a class="icon-btn" href="<?= e(url('records/show', ['id' => $record->getId()])) ?>" title="Lihat detail" aria-label="Lihat detail <?= e(Formatter::longDate($record->getRecordDate())) ?>"><?= icon('eye') ?></a>
                        <a class="icon-btn" href="<?= e(url('records/edit', ['id' => $record->getId()])) ?>" title="Edit" aria-label="Edit <?= e(Formatter::longDate($record->getRecordDate())) ?>"><?= icon('edit') ?></a>
                        <form method="post" action="<?= e(url('records/delete')) ?>" data-confirm="Hapus catatan <?= e(Formatter::longDate($record->getRecordDate())) ?>? Semua detail makanan dan aktivitas pada tanggal ini ikut terhapus.">
                            <?= csrf_field($csrfToken) ?>
                            <input type="hidden" name="id" value="<?= (int) $record->getId() ?>">
                            <input type="hidden" name="return" value="<?= e($returnQuery) ?>">
                            <button class="icon-btn icon-btn--danger" type="submit" title="Hapus" aria-label="Hapus <?= e(Formatter::longDate($record->getRecordDate())) ?>"><?= icon('trash') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="pagination">
            <div class="pagination__info">
                <span>Menampilkan <?= $records->from() ?>–<?= $records->to() ?> dari <?= $records->total ?> catatan</span>
                <form method="get" action="<?= e(url()) ?>#records" class="rows-select">
                    <input type="hidden" name="r" value="dashboard">
                    <?php foreach ($filter->toQuery() + ($period !== '30' ? ['period' => $period] : []) as $k => $v): ?>
                        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endforeach; ?>
                    <label for="per-page">Baris:</label>
                    <div class="select-field select-field--sm">
                        <select id="per-page" name="per_page" data-autosubmit-field>
                            <?php foreach ($perPageOptions as $opt): ?>
                                <option value="<?= (int) $opt ?>"<?= $opt === $perPage ? ' selected' : '' ?>><?= (int) $opt ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= icon('chevron-down', 'icon icon--sm select-field__chev') ?>
                    </div>
                    <noscript><button class="btn btn-sm" type="submit">OK</button></noscript>
                </form>
            </div>
            <nav class="pager" aria-label="Halaman">
                <?php if ($records->hasPrevious()): ?>
                    <a class="pager__btn" href="<?= e(url('dashboard', $baseQuery + ['page' => $records->page - 1])) ?>#records"><?= icon('chevron-left', 'icon icon--sm') ?><span>Prev</span></a>
                <?php else: ?>
                    <span class="pager__btn is-disabled" aria-disabled="true"><?= icon('chevron-left', 'icon icon--sm') ?><span>Prev</span></span>
                <?php endif; ?>
                <?php foreach ($records->pageNumbers() as $p): ?>
                    <?php if ($p === null): ?>
                        <span class="pager__gap">…</span>
                    <?php elseif ($p === $records->page): ?>
                        <span class="pager__num is-current" aria-current="page"><?= $p ?></span>
                    <?php else: ?>
                        <a class="pager__num" href="<?= e(url('dashboard', $baseQuery + ['page' => $p])) ?>#records"><?= $p ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($records->hasNext()): ?>
                    <a class="pager__btn" href="<?= e(url('dashboard', $baseQuery + ['page' => $records->page + 1])) ?>#records"><span>Next</span><?= icon('chevron-right', 'icon icon--sm') ?></a>
                <?php else: ?>
                    <span class="pager__btn is-disabled" aria-disabled="true"><span>Next</span><?= icon('chevron-right', 'icon icon--sm') ?></span>
                <?php endif; ?>
            </nav>
        </div>
    <?php endif; ?>
</div>
