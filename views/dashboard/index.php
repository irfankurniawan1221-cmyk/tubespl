<?php
/**
 * FR-01 Dashboard "Overview".
 * @var \App\Models\User $user
 * @var array{latest:?\App\Models\DailyRecord,total_records:int} $summary
 * @var list<array> $chart
 * @var array $stats
 * @var array<string,string> $periods
 * @var \App\Support\Paginator $records
 * @var list<string> $months
 * @var \App\Support\RecordFilter $filter
 */

use App\Services\HealthCalculator;
use App\Support\Formatter;

$latest = $summary['latest'];
$headDate = $latest ? Formatter::longDate($latest->getRecordDate()) : Formatter::longDate(date('Y-m-d'));
$balance = $latest?->getBalance() ?? 0;
$balanceTone = $balance > 0 ? 'pos' : ($balance < 0 ? 'neg' : 'zero');
$agg = $stats['aggregate'];
$bmi = $user->getBmi();
?>
<section class="page-head">
    <div class="page-head__text">
        <p class="eyebrow">Calorie Tracker — Dashboard</p>
        <h1 class="page-title">Overview <span class="chip chip--soft"><?= e($user->getFirstName()) ?></span></h1>
        <p class="page-sub"><?= e($headDate) ?><?= $latest && $latest->getRecordDate() !== date('Y-m-d') ? ' · catatan terbaru' : '' ?></p>
    </div>
    <div class="page-head__actions">
        <span class="live-pill" title="Data dibaca langsung dari database"><span class="dot"></span>Live Sync</span>
        <a class="btn btn-dark btn-lg" href="<?= e(url('records/create')) ?>"><?= icon('plus', 'icon icon--accent') ?>Log Record</a>
    </div>
</section>

<!-- FR-02 Daily Summary -->
<section class="stat-grid" aria-label="Ringkasan kalori harian">
    <article class="stat-card">
        <header class="stat-card__head"><span class="stat-icon stat-icon--in"><?= icon('utensils') ?></span>Calories In</header>
        <p class="stat-card__value"><?= e(kcal($latest?->getTotalIn() ?? 0)) ?></p>
        <p class="stat-card__unit"><span class="unit unit--in">kcal</span><span class="muted">• intake</span></p>
    </article>
    <article class="stat-card">
        <header class="stat-card__head"><span class="stat-icon stat-icon--out"><?= icon('flame') ?></span>Calories Out</header>
        <p class="stat-card__value"><?= e(kcal($latest?->getTotalOut() ?? 0)) ?></p>
        <p class="stat-card__unit"><span class="unit unit--out">kcal</span><span class="muted">• output</span></p>
    </article>
    <article class="stat-card">
        <header class="stat-card__head"><span class="stat-icon stat-icon--bal"><?= icon('scale') ?></span>Balance</header>
        <p class="stat-card__value tone-<?= $balanceTone ?>"><?= e(signed_kcal($balance)) ?></p>
        <p class="stat-card__unit"><span class="unit unit--bal tone-<?= $balanceTone ?>">kcal</span><span class="muted">• <?= $latest ? e(strtolower($latest->getStatus()->labelId())) : 'net delta' ?></span></p>
    </article>
    <article class="stat-card">
        <header class="stat-card__head"><span class="stat-icon stat-icon--rec"><?= icon('calendar') ?></span>Total Records</header>
        <p class="stat-card__value"><?= (int) $summary['total_records'] ?></p>
        <p class="stat-card__unit"><span class="unit unit--muted">days tracked</span></p>
    </article>
</section>

<!-- FR-03 Daily Statistics -->
<section class="card chart-card" aria-labelledby="chart-title">
    <div class="chart-card__head">
        <div>
            <h2 class="card-title" id="chart-title"><span class="dot dot--live"></span>Daily Calorie Comparison <span class="chip chip--mono">Multi Bar Analytics</span></h2>
            <p class="card-desc">Perbandingan Calories In, Calories Out, dan Net Balance pada hari-hari pencatatan terakhir.</p>
        </div>
        <div class="chart-card__controls">
            <ul class="legend">
                <li><span class="swatch swatch--in"></span>Calories In</li>
                <li><span class="swatch swatch--out"></span>Calories Out</li>
                <li><span class="swatch swatch--net"></span>Net Balance</li>
            </ul>
            <div class="segmented" role="group" aria-label="Rentang grafik">
                <button type="button" class="segmented__btn" data-range="5">5D</button>
                <button type="button" class="segmented__btn is-active" data-range="7" aria-pressed="true">7D</button>
                <button type="button" class="segmented__btn" data-range="30">1M</button>
            </div>
        </div>
    </div>

    <?php if ($chart === []): ?>
        <div class="empty empty--chart">
            <?= icon('activity', 'icon icon--xl') ?>
            <p>Grafik akan muncul setelah ada catatan kalori.</p>
        </div>
    <?php else: ?>
        <div class="chart" id="calorie-chart" data-series="<?= e(json_encode($chart, JSON_THROW_ON_ERROR)) ?>" role="img" aria-label="Grafik batang Calories In, Calories Out, dan Net Balance per tanggal">
            <noscript><p class="muted">Aktifkan JavaScript untuk melihat grafik.</p></noscript>
        </div>
        <div class="chart-tooltip" id="chart-tooltip" hidden></div>
    <?php endif; ?>

    <div class="chart-card__foot">
        <span>Arahkan kursor atau ketuk batang untuk melihat angka In, Out, dan Net Balance.</span>
        <span class="mono" id="chart-scale">Scale: 0 – 3,000 kcal baseline</span>
    </div>
</section>

<!-- Statistik tambahan -->
<section class="insight-head">
    <div>
        <h2 class="section-title">Statistik</h2>
        <p class="section-desc">
            <?php if ($stats['from']): ?>
                <?= e(Formatter::longDate($stats['from'])) ?> – <?= e(Formatter::longDate($stats['to'])) ?> · <?= (int) $agg['days'] ?> hari tercatat
            <?php else: ?>
                Seluruh riwayat · <?= (int) $agg['days'] ?> hari tercatat
            <?php endif; ?>
        </p>
    </div>
    <nav class="segmented" aria-label="Periode statistik">
        <?php foreach ($periods as $key => $label): ?>
            <a class="segmented__btn<?= $stats['period'] === (string) $key ? ' is-active' : '' ?>" href="<?= e(url('dashboard', ['period' => $key] + $filter->toQuery())) ?>#statistik"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</section>

<section class="insight-grid" id="statistik">
    <article class="card insight">
        <h3 class="insight__title">Rata-rata harian</h3>
        <dl class="metric-list">
            <div><dt><span class="swatch swatch--in"></span>Calories In</dt><dd class="mono"><?= e(kcal($agg['avg_in'])) ?> <small>kcal</small></dd></div>
            <div><dt><span class="swatch swatch--out"></span>Calories Out</dt><dd class="mono"><?= e(kcal($agg['avg_out'])) ?> <small>kcal</small></dd></div>
            <div><dt><span class="swatch swatch--net"></span>Net Balance</dt><dd class="mono tone-<?= $agg['avg_balance'] > 0 ? 'pos' : ($agg['avg_balance'] < 0 ? 'neg' : 'zero') ?>"><?= e(signed_kcal($agg['avg_balance'])) ?> <small>kcal</small></dd></div>
        </dl>
        <div class="status-bar" aria-label="Distribusi status">
            <span class="status-bar__seg status-bar__seg--surplus" style="width: <?= (float) $stats['status_share']['surplus'] ?>%"></span>
            <span class="status-bar__seg status-bar__seg--balanced" style="width: <?= (float) $stats['status_share']['balanced'] ?>%"></span>
            <span class="status-bar__seg status-bar__seg--deficit" style="width: <?= (float) $stats['status_share']['deficit'] ?>%"></span>
        </div>
        <ul class="status-legend">
            <li><span class="badge badge--surplus">Surplus</span><?= (int) $agg['surplus_days'] ?> hari</li>
            <li><span class="badge badge--balanced">Balanced</span><?= (int) $agg['balanced_days'] ?> hari</li>
            <li><span class="badge badge--deficit">Deficit</span><?= (int) $agg['deficit_days'] ?> hari</li>
        </ul>
    </article>

    <article class="card insight">
        <h3 class="insight__title">Kategori teratas</h3>
        <?php
        $maxIn = max([1, ...array_column($stats['top_in'], 'total')]);
        $maxOut = max([1, ...array_column($stats['top_out'], 'total')]);
        ?>
        <p class="insight__label"><?= icon('utensils', 'icon icon--sm') ?>Calories In</p>
        <?php if ($stats['top_in'] === []): ?><p class="muted small">Belum ada data.</p><?php endif; ?>
        <ul class="bar-list">
            <?php foreach (array_slice($stats['top_in'], 0, 3) as $row): ?>
                <li><span class="bar-list__name"><?= e($row['category_name']) ?></span><span class="bar-list__val mono"><?= e(kcal($row['total'])) ?></span>
                    <span class="bar-list__track"><span class="bar-list__fill bar-list__fill--in" style="width: <?= round($row['total'] / $maxIn * 100, 1) ?>%"></span></span></li>
            <?php endforeach; ?>
        </ul>
        <p class="insight__label"><?= icon('flame', 'icon icon--sm') ?>Calories Out</p>
        <?php if ($stats['top_out'] === []): ?><p class="muted small">Belum ada data.</p><?php endif; ?>
        <ul class="bar-list">
            <?php foreach (array_slice($stats['top_out'], 0, 3) as $row): ?>
                <li><span class="bar-list__name"><?= e($row['category_name']) ?></span><span class="bar-list__val mono"><?= e(kcal($row['total'])) ?></span>
                    <span class="bar-list__track"><span class="bar-list__fill bar-list__fill--out" style="width: <?= round($row['total'] / $maxOut * 100, 1) ?>%"></span></span></li>
            <?php endforeach; ?>
        </ul>
    </article>

    <article class="card insight">
        <h3 class="insight__title">Profil tubuh <a class="link-sm" href="<?= e(url('users/edit', ['id' => $user->getId()])) ?>">Ubah</a></h3>
        <div class="body-stats">
            <div><span class="body-stats__label"><?= icon('ruler', 'icon icon--sm') ?>Tinggi</span><span class="body-stats__value mono"><?= e(kcal($user->getHeightCm())) ?><small> cm</small></span></div>
            <div><span class="body-stats__label"><?= icon('scale', 'icon icon--sm') ?>Berat</span><span class="body-stats__value mono"><?= e(kcal($user->getWeightKg())) ?><small> kg</small></span></div>
            <div><span class="body-stats__label"><?= icon('user', 'icon icon--sm') ?>Usia</span><span class="body-stats__value mono"><?= $user->getAge() ?><small> th</small></span></div>
        </div>
        <div class="bmi">
            <div>
                <p class="bmi__label">BMI</p>
                <p class="bmi__value mono"><?= e(number_format($bmi, 1)) ?></p>
            </div>
            <span class="badge badge--<?= e(HealthCalculator::bmiTone($bmi)) ?>"><?= e(HealthCalculator::bmiCategory($bmi)) ?></span>
        </div>
        <p class="small muted">
            Estimasi BMR <strong class="mono"><?= e(kcal($stats['bmr'])) ?> kcal/hari</strong>
            <?php if ($stats['avg_in_vs_bmr'] !== null && $agg['days'] > 0): ?>
                · rata-rata asupan <?= $stats['avg_in_vs_bmr'] >= 0 ? 'di atas' : 'di bawah' ?> BMR sebesar <span class="mono"><?= e(kcal(abs($stats['avg_in_vs_bmr']))) ?></span> kcal.
            <?php endif; ?>
        </p>
        <p class="tiny muted">Informasi umum (BMI WHO, BMR Mifflin-St Jeor), bukan diagnosis medis.</p>
    </article>
</section>

<!-- FR-04, FR-06, FR-13, FR-14 Recent Records -->
<section class="records" id="records" aria-labelledby="records-title">
    <div class="records__head">
        <div>
            <h2 class="section-title" id="records-title">Recent Records</h2>
            <p class="section-desc">Daftar riwayat kalori dengan opsi pencarian dan filter tanggal</p>
        </div>
        <div class="records__meta">
            <span class="chip chip--mono">daily_records</span>
            <span class="chip">Menampilkan <?= $records->from() ?>–<?= $records->to() ?> dari <?= $records->total ?> catatan</span>
        </div>
    </div>

    <form class="card filter-bar" method="get" action="<?= e(url()) ?>#records" role="search">
        <input type="hidden" name="r" value="dashboard">
        <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
        <?php if ($stats['period'] !== '30'): ?><input type="hidden" name="period" value="<?= e($stats['period']) ?>"><?php endif; ?>
        <label class="search-field">
            <?= icon('search', 'icon search-field__icon') ?>
            <span class="sr-only">Cari tanggal atau status</span>
            <input type="search" name="q" value="<?= e($filter->search) ?>" placeholder="Cari tanggal atau status (misal: Nov 24, surplus, defisit)" maxlength="60" autocomplete="off">
        </label>
        <div class="select-field">
            <label class="sr-only" for="f-month">Bulan</label>
            <select id="f-month" name="month" data-autosubmit-field>
                <option value="">Semua Tanggal</option>
                <?php foreach ($months as $m): ?>
                    <option value="<?= e($m) ?>"<?= $filter->month === $m ? ' selected' : '' ?>><?= e(Formatter::month($m)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= icon('chevron-down', 'icon icon--sm select-field__chev') ?>
        </div>
        <div class="select-field">
            <label class="sr-only" for="f-range">Rentang waktu</label>
            <select id="f-range" name="range" data-range-select>
                <?php foreach (\App\Support\RecordFilter::RANGES as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $filter->range === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= icon('chevron-down', 'icon icon--sm select-field__chev') ?>
        </div>
        <div class="date-range<?= $filter->range === 'custom' ? ' is-open' : '' ?>" data-date-range>
            <label><span>Dari</span><input type="date" name="from" value="<?= e($filter->from) ?>" max="<?= date('Y-m-d') ?>"></label>
            <label><span>Sampai</span><input type="date" name="to" value="<?= e($filter->to) ?>" max="<?= date('Y-m-d') ?>"></label>
        </div>
        <div class="filter-bar__actions">
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('search', 'icon icon--sm') ?>Cari</button>
            <a class="btn btn-ghost btn-sm<?= $filter->isActive() ? '' : ' is-disabled' ?>" href="<?= e(url('dashboard', ['per_page' => $perPage !== 10 ? $perPage : null])) ?>#records"><?= icon('refresh', 'icon icon--sm') ?>Reset</a>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('records/export', $filter->toQuery())) ?>" title="Unduh CSV sesuai filter"><?= icon('download', 'icon icon--sm') ?><span class="hide-sm">Export</span></a>
        </div>
    </form>

    <?= $view->partial('records_table', [
        'records' => $records,
        'filter' => $filter,
        'perPage' => $perPage,
        'perPageOptions' => $perPageOptions,
        'period' => $stats['period'],
        'csrfToken' => $csrfToken,
        'hasAnyRecord' => $summary['total_records'] > 0,
    ]) ?>
</section>
