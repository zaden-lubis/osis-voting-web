<?php
/** DASHBOARD SISWA: menampilkan status voting dan daftar kandidat. */
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

$pageTitle = 'Voting Ketua OSIS';

// Mengambil profil siswa yang terhubung ke akun yang sedang login.
$stmt = $pdo->prepare(
    'SELECT s.*, u.username
     FROM students s
     JOIN users u ON u.id = s.user_id
     WHERE s.user_id = ?'
);
$stmt->execute([$_SESSION['user']['id']]);
$student = $stmt->fetch();

// Kandidat diurutkan berdasarkan nomor urut.
$candidates = $pdo->query('SELECT * FROM candidates ORDER BY number')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<section class="hero student-hero">
    <div>
        <p class="eyebrow">PEMILIHAN KETUA OSIS</p>
        <h1>Halo, <span><?= e($student['full_name'] ?? $_SESSION['user']['full_name']) ?></span> 👋</h1>
        <p class="muted">Pilih satu kandidat terbaik untuk memimpin OSIS.</p>
    </div>
    <div class="status-card <?= ($student['voting_status'] ?? '') === 'Sudah Memilih' ? 'done' : '' ?>">
        <span>Status voting</span>
        <strong><?= e($student['voting_status'] ?? 'Belum Memilih') ?></strong>
    </div>
</section>

<?php if (($student['voting_status'] ?? '') === 'Sudah Memilih'): ?>
    <section class="notice success-box">
        <strong>Terima kasih, suara kamu sudah tercatat.</strong>
        <span>Kamu tidak dapat memilih lagi pada pemilihan ini.</span>
        <a href="<?= base_url('student/result.php') ?>" class="btn btn-primary btn-sm">Lihat hasil →</a>
    </section>
<?php else: ?>
    <section>
        <div class="section-head">
            <div>
                <p class="eyebrow">DAFTAR KANDIDAT</p>
                <h2>Pilih satu kandidat</h2>
            </div>
            <span class="hint">Satu akun = satu suara</span>
        </div>

        <div class="candidate-grid vote-grid">
            <?php foreach ($candidates as $candidate): ?>
                <article class="candidate-card selectable">
                    <div class="candidate-photo">
                        <?php if (!empty($candidate['photo'])): ?>
                            <img src="<?= base_url('uploads/candidates/' . $candidate['photo']) ?>"
                                 alt="Foto <?= e($candidate['name']) ?>">
                        <?php else: ?>
                            <span><?= e($candidate['number']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="candidate-body">
                        <span class="number-badge">NO. <?= e($candidate['number']) ?></span>
                        <h3><?= e($candidate['name']) ?></h3>
                        <p><b>Visi:</b> <?= e($candidate['vision']) ?></p>
                        <p><b>Misi:</b> <?= e($candidate['mission']) ?></p>

                        <form method="post" action="<?= base_url('student/vote.php') ?>">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="candidate_id" value="<?= (int) $candidate['id'] ?>">
                            <button class="btn btn-primary btn-full" type="submit"
                                    onclick="return confirm('Yakin memilih kandidat ini? Pilihan tidak dapat diubah.')">
                                Pilih Kandidat Ini
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (!$candidates): ?>
                <div class="empty">Belum ada kandidat yang tersedia.</div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
