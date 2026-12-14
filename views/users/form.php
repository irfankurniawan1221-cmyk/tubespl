<?php
/**
 * Form profil pengguna (create / edit).
 * @var ?\App\Models\User $editing
 * @var array $values
 * @var array<string,string> $errors
 * @var list<string> $genders
 * @var bool $isFirstUser
 */
$isEdit = $editing !== null;
$val = static fn (string $key) => is_scalar($values[$key] ?? null) ? (string) $values[$key] : '';
?>
<section class="page-head page-head--form">
    <div class="page-head__text">
        <?php if (!$isFirstUser): ?>
            <a class="back-link" href="<?= e(url('users')) ?>"><?= icon('arrow-left', 'icon icon--sm') ?>Kembali ke daftar profil</a>
        <?php endif; ?>
        <p class="eyebrow">Calorie Tracker — <?= $isEdit ? 'Edit Profil' : 'Profil Baru' ?></p>
        <h1 class="page-title"><?= $isEdit ? 'Edit ' . e($editing->getFullName()) : ($isFirstUser ? 'Selamat datang' : 'Profil Baru') ?></h1>
        <p class="page-sub"><?= $isFirstUser ? 'Buat profil pertama untuk mulai mencatat kalori harian.' : 'Tinggi dan berat badan dipakai untuk menghitung BMI dan estimasi BMR.' ?></p>
    </div>
</section>

<?php if ($errors !== []): ?>
    <div class="flash flash--error" role="alert"><?= icon('alert', 'icon flash__icon') ?><p>Periksa kembali data yang ditandai.</p></div>
<?php endif; ?>

<form class="card form-card narrow-form" method="post" action="<?= e($isEdit ? url('users/update') : url('users/store')) ?>" novalidate data-user-form>
    <?= csrf_field($csrfToken) ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $editing->getId() ?>"><?php endif; ?>

    <div class="form-grid form-grid--2">
        <div class="field field--wide">
            <label class="field__label is-visible" for="full_name">Nama lengkap <span class="req">*</span></label>
            <input id="full_name" name="full_name" type="text" maxlength="100" value="<?= e($val('full_name')) ?>" placeholder="mis. Ahmad Fauzi" autocomplete="name" required class="<?= has_error($errors, 'full_name') ?>">
            <?= field_error($errors, 'full_name') ?>
        </div>
        <fieldset class="field field--wide">
            <legend class="field__label is-visible">Jenis kelamin <span class="req">*</span></legend>
            <div class="radio-group">
                <?php foreach ($genders as $g): ?>
                    <label class="radio-pill"><input type="radio" name="gender" value="<?= e($g) ?>"<?= $val('gender') === $g ? ' checked' : '' ?> required><span><?= e($g) ?></span></label>
                <?php endforeach; ?>
            </div>
            <?= field_error($errors, 'gender') ?>
        </fieldset>
        <div class="field">
            <label class="field__label is-visible" for="date_of_birth">Tanggal lahir <span class="req">*</span></label>
            <input id="date_of_birth" name="date_of_birth" type="date" value="<?= e($val('date_of_birth')) ?>" max="<?= date('Y-m-d') ?>" required class="<?= has_error($errors, 'date_of_birth') ?>">
            <?= field_error($errors, 'date_of_birth') ?>
        </div>
        <div class="field">
            <label class="field__label is-visible" for="height_cm">Tinggi badan <span class="req">*</span></label>
            <div class="input-suffix"><input id="height_cm" name="height_cm" type="number" inputmode="decimal" step="0.1" min="50" max="250" value="<?= e($val('height_cm')) ?>" placeholder="170" required class="mono<?= has_error($errors, 'height_cm') ?>" data-bmi="height"><span>cm</span></div>
            <?= field_error($errors, 'height_cm') ?>
        </div>
        <div class="field">
            <label class="field__label is-visible" for="weight_kg">Berat badan <span class="req">*</span></label>
            <div class="input-suffix"><input id="weight_kg" name="weight_kg" type="number" inputmode="decimal" step="0.1" min="10" max="300" value="<?= e($val('weight_kg')) ?>" placeholder="65" required class="mono<?= has_error($errors, 'weight_kg') ?>" data-bmi="weight"><span>kg</span></div>
            <?= field_error($errors, 'weight_kg') ?>
        </div>
        <div class="field bmi-preview" aria-live="polite">
            <span class="field__label is-visible">Perkiraan BMI</span>
            <p><strong class="mono" data-bmi-value>–</strong> <span class="muted small" data-bmi-label></span></p>
        </div>
    </div>

    <div class="form-actions">
        <?php if (!$isFirstUser): ?><a class="btn btn-ghost" href="<?= e(url('users')) ?>">Batal</a><?php endif; ?>
        <button class="btn btn-dark" type="submit"><?= icon('check', 'icon icon--accent') ?><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Profil' ?></button>
    </div>
</form>
