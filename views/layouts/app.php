<?php
/**
 * Layout utama.
 * @var string $content
 * @var string $appName
 * @var ?\App\Models\User $activeUser
 * @var list<\App\Models\User> $allUsers
 * @var list<array{type:string,message:string}> $flashes
 * @var string $csrfToken
 */
$pageTitle = $pageTitle ?? $appName;
$activeNav = $activeNav ?? '';
$navItems = [
    'dashboard'  => ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard'],
    'users'      => ['label' => 'Profil', 'icon' => 'users', 'route' => 'users'],
    'categories' => ['label' => 'Kategori', 'icon' => 'tag', 'route' => 'categories'],
];
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f7f9">
    <title><?= e($pageTitle) ?> · <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='6' fill='%230f172a'/><path d='M12 4.5c2.8 2.4 4.8 5.1 4.8 8a4.8 4.8 0 0 1-9.6 0c0-1.7.8-3.2 1.9-4.5.3 1.4 1 2.3 2.1 2.7-.3-2.2 0-4.3.8-6.2Z' fill='%2310b981'/></svg>">
</head>
<body class="page-<?= e(str_replace('/', '-', $activeNav ?: 'default')) ?>">
<a class="skip-link" href="#main">Lewati ke konten</a>

<header class="topbar">
    <div class="container topbar__inner">
        <a class="brand" href="<?= e(url()) ?>">
            <span class="brand__mark"><?= icon('logo', 'icon icon--brand') ?></span>
            <span class="brand__text"><?= e($appName) ?></span>
        </a>

        <nav class="topnav" aria-label="Navigasi utama">
            <?php foreach ($navItems as $key => $item): ?>
                <a class="topnav__link<?= $activeNav === $key ? ' is-active' : '' ?>" href="<?= e(url($item['route'])) ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>>
                    <?= icon($item['icon']) ?><span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($activeUser !== null): ?>
            <form class="profile-switch" method="post" action="<?= e(url('users/switch')) ?>" data-autosubmit>
                <?= csrf_field($csrfToken) ?>
                <input type="hidden" name="back" value="<?= e(in_array($activeNav, ['users', 'categories'], true) ? $activeNav : 'dashboard') ?>">
                <span class="avatar" aria-hidden="true"><?= e($activeUser->getInitials()) ?></span>
                <label class="sr-only" for="profile-select">Profil aktif</label>
                <select id="profile-select" name="id" class="profile-switch__select">
                    <?php foreach ($allUsers as $u): ?>
                        <option value="<?= (int) $u->getId() ?>"<?= $u->getId() === $activeUser->getId() ? ' selected' : '' ?>><?= e($u->getFullName()) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= icon('chevron-down', 'icon icon--sm profile-switch__chev') ?>
                <noscript><button class="btn btn-sm" type="submit">Ganti</button></noscript>
            </form>
        <?php endif; ?>
    </div>
</header>

<main id="main" class="container page">
    <?php if ($flashes !== []): ?>
        <div class="flash-stack" aria-live="polite">
            <?php foreach ($flashes as $flash): ?>
                <div class="flash flash--<?= e($flash['type']) ?>" role="status">
                    <?= icon($flash['type'] === 'error' ? 'alert' : ($flash['type'] === 'success' ? 'check' : 'info'), 'icon flash__icon') ?>
                    <p><?= e($flash['message']) ?></p>
                    <button class="flash__close" type="button" data-dismiss aria-label="Tutup pesan"><?= icon('x', 'icon icon--sm') ?></button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="footer">
    <div class="container footer__inner">
        <span class="footer__status<?= $dbConnected ? '' : ' is-down' ?>">
            <span class="dot" aria-hidden="true"></span>
            <?= $dbConnected ? 'System Connected' : 'Database Offline' ?>
            <?php if ($dbConnected && isset($dbName)): ?><span class="footer__db mono">· <?= e($dbName) ?></span><?php endif; ?>
        </span>
        <span class="footer__brand">Calorie Records • <?= date('Y') ?> Tubes PL</span>
    </div>
</footer>

<nav class="bottomnav" aria-label="Navigasi bawah">
    <a class="bottomnav__item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>" href="<?= e(url()) ?>"><?= icon('dashboard') ?><span>Dashboard</span></a>
    <a class="bottomnav__item<?= $activeNav === 'users' ? ' is-active' : '' ?>" href="<?= e(url('users')) ?>"><?= icon('users') ?><span>Profil</span></a>
    <a class="bottomnav__fab<?= $activeNav === 'create' ? ' is-active' : '' ?>" href="<?= e(url('records/create')) ?>" aria-label="Log Record"><?= icon('plus') ?></a>
    <a class="bottomnav__item<?= $activeNav === 'categories' ? ' is-active' : '' ?>" href="<?= e(url('categories')) ?>"><?= icon('tag') ?><span>Kategori</span></a>
    <a class="bottomnav__item" href="<?= e(url('records/export')) ?>"><?= icon('download') ?><span>Export</span></a>
</nav>

<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title" hidden>
    <div class="modal__backdrop" data-close></div>
    <div class="modal__panel">
        <span class="modal__icon"><?= icon('trash') ?></span>
        <h2 id="confirm-title" class="modal__title">Hapus data?</h2>
        <p class="modal__text" id="confirm-text">Data yang dihapus tidak dapat dikembalikan.</p>
        <div class="modal__actions">
            <button type="button" class="btn btn-ghost" data-close>Batal</button>
            <button type="button" class="btn btn-danger" id="confirm-ok">Ya, hapus</button>
        </div>
    </div>
</div>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
