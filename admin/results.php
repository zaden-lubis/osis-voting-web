<?php
/** HALAMAN HASIL UNTUK ADMIN. Script fetch memperbarui angka setelah halaman tampil. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Hasil Voting';

$results = $pdo->query(
    'SELECT c.id, c.number, c.name, c.photo, COUNT(v.id) AS votes
     FROM candidates c
     LEFT JOIN votes v ON v.candidate_id = c.id
     GROUP BY c.id
     ORDER BY votes DESC, c.number ASC'
)->fetchAll();
$totalVotes = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <div>
        <p class="eyebrow">HASIL PEMILIHAN · <span class="live-dot">● LIVE</span></p>
        <h1>Perolehan Suara</h1>
        <p class="muted">Halaman ini diperbarui otomatis setiap 3 detik dari database.</p>
    </div>
    <div class="live-card">
        <strong id="totalVotes"><?= $totalVotes ?></strong>
        <span>Total suara</span>
    </div>
</section>

<div id="resultsGrid" class="results-grid" data-results-url="<?= base_url('api/results.php') ?>">
    <?php foreach ($results as $result): ?>
        <?php $percentage = $totalVotes ? round($result['votes'] / $totalVotes * 100, 1) : 0; ?>
        <article class="result-card" data-candidate-id="<?= (int) $result['id'] ?>">
            <div class="result-top">
                <span class="number-badge">NO. <?= e($result['number']) ?></span>
                <span class="result-percent" data-percent><?= $percentage ?>%</span>
            </div>
            <h2><?= e($result['name']) ?></h2>
            <div class="bar"><span style="width: <?= $percentage ?>%"></span></div>
            <div class="result-value">
                <strong data-votes><?= (int) $result['votes'] ?></strong>
                <span>suara</span>
            </div>
        </article>
    <?php endforeach; ?>

    <?php if (!$results): ?>
        <div class="empty">Belum ada kandidat.</div>
    <?php endif; ?>
</div>

<div class="poll-note">
    <span class="pulse"></span>
    Status pembaruan: otomatis setiap 3 detik · <span id="lastUpdated">memuat...</span>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
