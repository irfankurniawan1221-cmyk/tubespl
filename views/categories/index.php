<?php
/**
 * Kelola kategori Calories In dan Calories Out (BR-12).
 * @var list<array{type:\App\Enums\EntryType,items:list<\App\Models\Category>}> $groups
 * @var string $formKey  mis. "create-in", "edit-out-3"
 * @var array<string,string> $errors
 * @var array $values
 */
$val = static fn (string $key, string $default = '') => is_scalar($values[$key] ?? null) ? (string) $values[$key] : $default;
?>
<section class="page-head">
    <div class="page-head__text">
        <p class="eyebrow">Calorie Tracker — Master Data</p>
        <h1 class="page-title">Kategori</h1>
        <p class="page-sub">Kategori yang sudah dipakai tidak dapat dihapus permanen, tetapi dapat dinonaktifkan agar tidak muncul di form.</p>
    </div>
</section>

<section class="category-grid">
    <?php foreach ($groups as $group):
        $type = $group['type'];
        $p = $type->value;
        $createKey = 'create-' . $p;
        $isCreate = $formKey === $createKey;
        ?>
        <article class="card category-card">
            <header class="category-card__head">
                <h2 class="form-card__title"><span class="stat-icon stat-icon--<?= $p ?>"><?= icon($p === 'in' ? 'utensils' : 'flame') ?></span><?= e($type->categoryLabel()) ?></h2>
                <span class="chip chip--mono"><?= $p === 'in' ? 'calorie_in_categories' : 'calorie_out_categories' ?></span>
            </header>

            <form class="category-form" method="post" action="<?= e(url('categories/store')) ?>" novalidate>
                <?= csrf_field($csrfToken) ?>
                <input type="hidden" name="type" value="<?= $p ?>">
                <div class="field">
                    <label class="sr-only" for="new-<?= $p ?>-name">Nama kategori</label>
                    <input type="text" id="new-<?= $p ?>-name" name="category_name" maxlength="60" placeholder="Nama kategori baru" value="<?= $isCreate ? e($val('category_name')) : '' ?>" class="<?= $isCreate ? has_error($errors, 'category_name') : '' ?>">
                    <?= $isCreate ? field_error($errors, 'category_name') : '' ?>
                </div>
                <div class="field">
                    <label class="sr-only" for="new-<?= $p ?>-desc">Deskripsi</label>
                    <input type="text" id="new-<?= $p ?>-desc" name="description" maxlength="255" placeholder="Deskripsi (opsional)" value="<?= $isCreate ? e($val('description')) : '' ?>" class="<?= $isCreate ? has_error($errors, 'description') : '' ?>">
                    <?= $isCreate ? field_error($errors, 'description') : '' ?>
                </div>
                <button class="btn btn-dark btn-sm" type="submit"><?= icon('plus', 'icon icon--sm icon--accent') ?>Tambah</button>
            </form>

            <ul class="category-list">
                <?php foreach ($group['items'] as $cat):
                    $editKey = 'edit-' . $p . '-' . $cat->getId();
                    $isEditing = $formKey === $editKey;
                    ?>
                    <li class="category-item<?= $cat->isActive() ? '' : ' is-inactive' ?>">
                        <?php if ($isEditing): ?>
                            <form class="category-form category-form--inline" method="post" action="<?= e(url('categories/update')) ?>" novalidate>
                                <?= csrf_field($csrfToken) ?>
                                <input type="hidden" name="type" value="<?= $p ?>">
                                <input type="hidden" name="id" value="<?= (int) $cat->getId() ?>">
                                <div class="field">
                                    <label class="sr-only" for="<?= $editKey ?>-name">Nama kategori</label>
                                    <input type="text" id="<?= $editKey ?>-name" name="category_name" maxlength="60" value="<?= e($errors ? $val('category_name') : $cat->getName()) ?>" class="<?= has_error($errors, 'category_name') ?>" autofocus>
                                    <?= field_error($errors, 'category_name') ?>
                                </div>
                                <div class="field">
                                    <label class="sr-only" for="<?= $editKey ?>-desc">Deskripsi</label>
                                    <input type="text" id="<?= $editKey ?>-desc" name="description" maxlength="255" value="<?= e($errors ? $val('description') : (string) $cat->getDescription()) ?>" placeholder="Deskripsi (opsional)" class="<?= has_error($errors, 'description') ?>">
                                    <?= field_error($errors, 'description') ?>
                                </div>
                                <div class="category-form__actions">
                                    <a class="btn btn-ghost btn-sm" href="<?= e(url('categories')) ?>">Batal</a>
                                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="category-item__text">
                                <p class="category-item__name"><?= e($cat->getName()) ?>
                                    <?php if (!$cat->isActive()): ?><span class="badge badge--balanced">Nonaktif</span><?php endif; ?>
                                </p>
                                <p class="muted small"><?= e($cat->getDescription() ?: 'Tanpa deskripsi') ?> · <span class="mono"><?= $cat->getUsageCount() ?></span> item</p>
                            </div>
                            <div class="category-item__actions">
                                <a class="icon-btn" href="<?= e(url('categories', ['edit' => $editKey])) ?>" title="Edit" aria-label="Edit <?= e($cat->getName()) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= e(url('categories/toggle')) ?>">
                                    <?= csrf_field($csrfToken) ?>
                                    <input type="hidden" name="type" value="<?= $p ?>">
                                    <input type="hidden" name="id" value="<?= (int) $cat->getId() ?>">
                                    <button class="icon-btn<?= $cat->isActive() ? '' : ' icon-btn--good' ?>" type="submit" title="<?= $cat->isActive() ? 'Nonaktifkan' : 'Aktifkan' ?>" aria-label="<?= $cat->isActive() ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($cat->getName()) ?>"><?= icon('power') ?></button>
                                </form>
                                <?php if (!$cat->isUsed()): ?>
                                    <form method="post" action="<?= e(url('categories/delete')) ?>" data-confirm="Hapus kategori <?= e($cat->getName()) ?>?">
                                        <?= csrf_field($csrfToken) ?>
                                        <input type="hidden" name="type" value="<?= $p ?>">
                                        <input type="hidden" name="id" value="<?= (int) $cat->getId() ?>">
                                        <button class="icon-btn icon-btn--danger" type="submit" title="Hapus" aria-label="Hapus <?= e($cat->getName()) ?>"><?= icon('trash') ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="icon-btn is-disabled" title="Sudah dipakai: nonaktifkan saja (Business Rule 12)"><?= icon('trash') ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </article>
    <?php endforeach; ?>
</section>
