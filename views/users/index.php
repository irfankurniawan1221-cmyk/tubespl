<?php
/**
 * Daftar profil pengguna.
 * @var list<\App\Models\User> $users
 * @var ?\App\Models\User $active
 */

use App\Services\HealthCalculator;
use App\Support\Formatter;
?>
<section class="page-head">
    <div class="page-head__text">
        <p class="eyebrow">Calorie Tracker — Users</p>
        <h1 class="page-title">Profil Pengguna <span class="chip chip--soft"><?= count($users) ?> profil</span></h1>
        <p class="page-sub">Data pribadi untuk menghitung BMI dan estimasi BMR. Pilih profil untuk melihat catatannya.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn-dark btn-lg" href="<?= e(url('users/create')) ?>"><?= icon('plus', 'icon icon--accent') ?>Profil Baru</a>
    </div>
</section>

<section class="profile-grid">
    <?php foreach ($users as $u):
        $isActive = $active !== null && $u->getId() === $active->getId();
        $bmi = $u->getBmi();
        ?>
        <article class="card profile-card<?= $isActive ? ' is-active' : '' ?>">
            <header class="profile-card__head">
                <span class="avatar avatar--lg" aria-hidden="true"><?= e($u->getInitials()) ?></span>
                <div>
                    <h2 class="profile-card__name"><?= e($u->getFullName()) ?></h2>
                    <p class="muted small"><?= e($u->getGender()) ?> · <?= $u->getAge() ?> tahun · lahir <?= e(Formatter::longDate($u->getDateOfBirth())) ?></p>
                </div>
                <?php if ($isActive): ?><span class="badge badge--surplus">Aktif</span><?php endif; ?>
            </header>
            <dl class="profile-card__stats">
                <div><dt>Tinggi</dt><dd class="mono"><?= e(kcal($u->getHeightCm())) ?> <small>cm</small></dd></div>
                <div><dt>Berat</dt><dd class="mono"><?= e(kcal($u->getWeightKg())) ?> <small>kg</small></dd></div>
                <div><dt>BMI</dt><dd class="mono"><?= e(number_format($bmi, 1)) ?></dd></div>
                <div><dt>BMR</dt><dd class="mono"><?= e(kcal($u->getBmr())) ?> <small>kcal</small></dd></div>
            </dl>
            <p class="profile-card__meta">
                <span class="badge badge--<?= e(HealthCalculator::bmiTone($bmi)) ?>"><?= e(HealthCalculator::bmiCategory($bmi)) ?></span>
                <span class="muted small"><?= $u->getRecordCount() ?> catatan harian</span>
            </p>
            <footer class="profile-card__actions">
                <?php if (!$isActive): ?>
                    <form method="post" action="<?= e(url('users/switch')) ?>">
                        <?= csrf_field($csrfToken) ?>
                        <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                        <button class="btn btn-primary btn-sm" type="submit"><?= icon('check', 'icon icon--sm') ?>Gunakan</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm" href="<?= e(url()) ?>"><?= icon('dashboard', 'icon icon--sm') ?>Dashboard</a>
                <?php endif; ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('users/edit', ['id' => $u->getId()])) ?>"><?= icon('edit', 'icon icon--sm') ?>Edit</a>
                <?php if ($u->getRecordCount() === 0): ?>
                    <form method="post" action="<?= e(url('users/delete')) ?>" data-confirm="Hapus profil <?= e($u->getFullName()) ?>?">
                        <?= csrf_field($csrfToken) ?>
                        <input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
                        <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash', 'icon icon--sm') ?>Hapus</button>
                    </form>
                <?php else: ?>
                    <span class="btn btn-ghost btn-sm is-disabled" title="Profil yang masih memiliki catatan tidak dapat dihapus (Business Rule 11)"><?= icon('trash', 'icon icon--sm') ?>Hapus</span>
                <?php endif; ?>
            </footer>
        </article>
    <?php endforeach; ?>

    <a class="card profile-card profile-card--new" href="<?= e(url('users/create')) ?>">
        <span class="stat-icon stat-icon--rec"><?= icon('plus') ?></span>
        <span>Tambah profil baru</span>
    </a>
</section>
