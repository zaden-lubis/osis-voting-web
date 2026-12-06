<?php
/** DASHBOARD ADMIN: rangkuman kegiatan voting. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Dashboard Admin';

// Angka ringkasan yang tampil di bagian atas dashboard.
$studentCount = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$votedCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM students WHERE voting_status = 'Sudah Memilih'"
)->fetchColumn();
$candidateCount = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
$voteCount = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();

// Ambil delapan aktivitas suara terbaru untuk tabel aktivitas.
$recentVotes = $pdo->query(
    'SELECT v.voted_at, s.nis, s.full_name AS student_name,
            c.number, c.name AS candidate_name
     FROM votes v
     JOIN students s ON s.id = v.student_id
     JOIN candidates c ON c.id = v.candidate_id
     ORDER BY v.voted_at DESC
     LIMIT 8'
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<section class="hero admin-hero">
    <div>
        <p class="eyebrow">PANEL PANITIA</p>
        <h1>Dashboard <span>OSISVote</span></h1>
        <p class="muted">Pantau data pemilih, kandidat, dan perkembangan suara dalam satu halaman.</p>
    </div>
    <a class="btn btn-primary" href="<?= base_url('admin/results.php') ?>">Lihat hasil live →</a>
</section>

<div class="stat-grid">
    <div class="stat-card">
        <span>Total Pemilih</span>
        <strong><?= $studentCount ?></strong>
        <small>akun terdaftar</small>
    </div>
    <div class="stat-card">
        <span>Sudah Memilih</span>
        <strong><?= $votedCount ?></strong>
        <small><?= $studentCount ? round($votedCount / $studentCount * 100) : 0 ?>% partisipasi</small>
    </div>
    <div class="stat-card">
        <span>Kandidat</span>
        <strong><?= $candidateCount ?></strong>
        <small>calon Ketua OSIS</small>
    </div>
    <div class="stat-card">
        <span>Total Suara</span>
        <strong><?= $voteCount ?></strong>
        <small>tersimpan di database</small>
    </div>
</div>

<section class="panel">
    <div class="section-head">
        <div>
            <p class="eyebrow">AKTIVITAS TERBARU</p>
            <h2>Suara masuk</h2>
        </div>
        <a class="btn btn-outline" href="<?= base_url('admin/students.php') ?>">Kelola pemilih</a>
    </div>

    <div class="table-scroll">
        <table class="table">
            <thead>
                <tr><th>Waktu</th><th>NIS</th><th>Pemilih</th><th>Pilihan</th></tr>
            </thead>
            <tbody>
                <?php foreach ($recentVotes as $row): ?>
                    <tr>
                        <td><?= e(date('d/m/Y H:i:s', strtotime($row['voted_at']))) ?></td>
                        <td><?= e($row['nis']) ?></td>
                        <td><?= e($row['student_name']) ?></td>
                        <td><span class="candidate-pill">No. <?= e($row['number']) ?> · <?= e($row['candidate_name']) ?></span></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$recentVotes): ?>
                    <tr><td colspan="4" class="empty">Belum ada suara masuk.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
