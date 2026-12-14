<?php
/**
 * Halaman error umum (404, 405, 409, 419, 500, 503).
 * @var int $status
 * @var string $title
 * @var string $message
 * @var ?string $detail
 */
$pageTitle = $title;
?>
<section class="error-page">
    <span class="error-page__code mono"><?= (int) $status ?></span>
    <h1 class="page-title"><?= e($title) ?></h1>
    <p class="error-page__msg"><?= e($message) ?></p>
    <?php if ($status === 503): ?>
        <ol class="error-page__steps">
            <li>Jalankan <strong>MAMP</strong> lalu klik <em>Start Servers</em> (Apache &amp; MySQL).</li>
            <li>Buka phpMyAdmin, buat database <code>calorie_management</code>, lalu import <code>database/calorie_management.sql</code>.</li>
            <li>Sesuaikan host, port, user, dan password di <code>config/config.php</code>.</li>
        </ol>
    <?php endif; ?>
    <div class="error-page__actions">
        <a class="btn btn-dark" href="<?= e(url()) ?>"><?= icon('dashboard', 'icon icon--sm icon--accent') ?>Ke Dashboard</a>
        <button class="btn btn-ghost" type="button" onclick="history.back()"><?= icon('arrow-left', 'icon icon--sm') ?>Kembali</button>
    </div>
    <?php if (!empty($detail)): ?>
        <details class="error-page__detail">
            <summary>Detail teknis (mode debug)</summary>
            <pre><?= e($detail) ?></pre>
        </details>
    <?php endif; ?>
</section>
