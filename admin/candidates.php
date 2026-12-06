<?php
/** PENGELOLAAN KANDIDAT: tambah, baca, ubah, dan hapus data. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Kelola Kandidat';
$uploadDirectory = __DIR__ . '/../uploads/candidates/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Periksa token formulir sebelum mengubah data.
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        flash('error', 'Token formulir tidak valid. Silakan coba lagi.');
        header('Location: ' . base_url('admin/candidates.php'));
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $number = (int) ($_POST['number'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $vision = trim($_POST['vision'] ?? '');
        $mission = trim($_POST['mission'] ?? '');
        $newPhoto = null;

        if (!$number || $name === '' || $vision === '' || $mission === '') {
            flash('error', 'Nomor urut, nama, visi, dan misi wajib diisi.');
            header('Location: ' . base_url('admin/candidates.php'));
            exit;
        }

        // Foto bersifat opsional; bila diisi, periksa jenis dan ukuran file.
        if (!empty($_FILES['photo']['name'])) {
            $uploadError = $_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE;
            $temporaryPath = $_FILES['photo']['tmp_name'] ?? '';
            $fileSize = (int) ($_FILES['photo']['size'] ?? 0);
            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file($temporaryPath)) {
                flash('error', 'Foto gagal diunggah. Silakan pilih file kembali.');
                header('Location: ' . base_url('admin/candidates.php'));
                exit;
            }

            $mimeType = mime_content_type($temporaryPath);
            if (!isset($allowedTypes[$mimeType]) || $fileSize > 2 * 1024 * 1024) {
                flash('error', 'Foto harus JPG/PNG/WebP dan maksimal 2 MB.');
                header('Location: ' . base_url('admin/candidates.php'));
                exit;
            }

            $newPhoto = 'candidate_' . time() . '_' . bin2hex(random_bytes(3))
                . '.' . $allowedTypes[$mimeType];

            if (!move_uploaded_file($temporaryPath, $uploadDirectory . $newPhoto)) {
                flash('error', 'Foto gagal disimpan. Periksa izin folder uploads.');
                header('Location: ' . base_url('admin/candidates.php'));
                exit;
            }
        }

        try {
            if ($id > 0) {
                if ($newPhoto !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE candidates
                         SET number = ?, name = ?, photo = ?, vision = ?, mission = ?
                         WHERE id = ?'
                    );
                    $stmt->execute([$number, $name, $newPhoto, $vision, $mission, $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE candidates SET number = ?, name = ?, vision = ?, mission = ? WHERE id = ?'
                    );
                    $stmt->execute([$number, $name, $vision, $mission, $id]);
                }
                flash('success', 'Data kandidat berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO candidates (number, name, photo, vision, mission)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$number, $name, $newPhoto, $vision, $mission]);
                flash('success', 'Kandidat berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            error_log('Gagal menyimpan kandidat: ' . $e->getMessage());
            flash('error', 'Data gagal disimpan. Pastikan nomor urut kandidat belum dipakai.');
        }

        header('Location: ' . base_url('admin/candidates.php'));
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $stmt = $pdo->prepare('DELETE FROM candidates WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'Kandidat berhasil dihapus.');
        } catch (PDOException $e) {
            // Kandidat yang sudah memiliki suara tidak dapat dihapus karena foreign key.
            flash('error', 'Kandidat tidak dapat dihapus karena mungkin sudah memiliki suara.');
        }

        header('Location: ' . base_url('admin/candidates.php'));
        exit;
    }
}

// Jika parameter edit ada, isi formulir dengan data kandidat yang dipilih.
$editCandidate = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM candidates WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editCandidate = $stmt->fetch();
}

$candidates = $pdo->query('SELECT * FROM candidates ORDER BY number')->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
    <div>
        <p class="eyebrow">DATA KANDIDAT</p>
        <h1>Kelola Kandidat</h1>
        <p class="muted">Tambah kandidat beserta foto, visi, dan misi.</p>
    </div>
    <a class="btn btn-outline" href="<?= base_url('admin/dashboard.php') ?>">← Dashboard</a>
</div>

<div class="two-col">
    <section class="panel">
        <h2><?= $editCandidate ? 'Edit kandidat' : 'Tambah kandidat' ?></h2>
        <form method="post" enctype="multipart/form-data" class="form-grid">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editCandidate['id'] ?? 0) ?>">

            <label>Nomor urut
                <input type="number" min="1" name="number" required
                       value="<?= e($editCandidate['number'] ?? '') ?>">
            </label>
            <label>Nama kandidat
                <input type="text" name="name" required
                       value="<?= e($editCandidate['name'] ?? '') ?>">
            </label>
            <label>Foto kandidat
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            </label>
            <label>Visi
                <textarea name="vision" rows="4" required><?= e($editCandidate['vision'] ?? '') ?></textarea>
            </label>
            <label>Misi
                <textarea name="mission" rows="6" required><?= e($editCandidate['mission'] ?? '') ?></textarea>
            </label>

            <div class="btn-row">
                <button class="btn btn-primary" type="submit">Simpan kandidat</button>
                <?php if ($editCandidate): ?>
                    <a class="btn btn-outline" href="<?= base_url('admin/candidates.php') ?>">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section>
        <div class="candidate-grid">
            <?php foreach ($candidates as $candidate): ?>
                <article class="candidate-card">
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
                        <div class="btn-row">
                            <a class="btn btn-outline btn-sm"
                               href="?edit=<?= (int) $candidate['id'] ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Hapus kandidat ini?')">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $candidate['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (!$candidates): ?>
                <div class="empty">Belum ada kandidat.</div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
