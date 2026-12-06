<?php
/** PENGELOLAAN PEMILIH: membuat akun siswa dan mengubah data profilnya. */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Kelola Pemilih';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        flash('error', 'Token formulir tidak valid. Silakan coba kembali.');
        header('Location: ' . base_url('admin/students.php'));
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $nis = trim($_POST['nis'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $className = trim($_POST['class'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (
            $nis === '' || $fullName === '' || $className === '' || $username === ''
            || ($id === 0 && $password === '')
        ) {
            flash('error', 'Semua data utama wajib diisi. Password wajib saat menambah siswa.');
            header('Location: ' . base_url('admin/students.php'));
            exit;
        }

        try {
            $pdo->beginTransaction();

            if ($id > 0) {
                // Cari akun pengguna yang terkait dengan profil siswa ini.
                $stmt = $pdo->prepare('SELECT user_id FROM students WHERE id = ?');
                $stmt->execute([$id]);
                $oldStudent = $stmt->fetch();

                if (!$oldStudent) {
                    throw new RuntimeException('Data pemilih tidak ditemukan.');
                }

                $stmt = $pdo->prepare(
                    'UPDATE students SET nis = ?, full_name = ?, class = ? WHERE id = ?'
                );
                $stmt->execute([$nis, $fullName, $className, $id]);

                if ($password !== '') {
                    $stmt = $pdo->prepare(
                        'UPDATE users SET username = ?, full_name = ?, password = ? WHERE id = ?'
                    );
                    $stmt->execute([
                        $username,
                        $fullName,
                        password_hash($password, PASSWORD_DEFAULT),
                        $oldStudent['user_id'],
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE users SET username = ?, full_name = ? WHERE id = ?'
                    );
                    $stmt->execute([$username, $fullName, $oldStudent['user_id']]);
                }

                flash('success', 'Data pemilih berhasil diperbarui.');
            } else {
                // Buat akun login terlebih dahulu, lalu hubungkan dengan profil siswa.
                $stmt = $pdo->prepare(
                    "INSERT INTO users (username, password, role, full_name, active)
                     VALUES (?, ?, 'student', ?, 1)"
                );
                $stmt->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $fullName,
                ]);
                $userId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    "INSERT INTO students (user_id, nis, full_name, class, voting_status)
                     VALUES (?, ?, ?, ?, 'Belum Memilih')"
                );
                $stmt->execute([$userId, $nis, $fullName, $className]);

                flash('success', 'Pemilih berhasil ditambahkan.');
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menyimpan pemilih: ' . $e->getMessage());
            flash('error', 'Gagal menyimpan. Pastikan NIS dan username belum digunakan.');
        }

        header('Location: ' . base_url('admin/students.php'));
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT user_id FROM students WHERE id = ?');
        $stmt->execute([$id]);
        $student = $stmt->fetch();

        if ($student) {
            // Data profil dan akun saling terkait melalui foreign key.
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$student['user_id']]);
            flash('success', 'Pemilih berhasil dihapus.');
        } else {
            flash('error', 'Data pemilih tidak ditemukan.');
        }

        header('Location: ' . base_url('admin/students.php'));
        exit;
    }
}

// Ambil data yang akan dimasukkan ke formulir ketika admin menekan tombol Edit.
$editStudent = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare(
        'SELECT s.*, u.username
         FROM students s
         JOIN users u ON u.id = s.user_id
         WHERE s.id = ?'
    );
    $stmt->execute([(int) $_GET['edit']]);
    $editStudent = $stmt->fetch();
}

$students = $pdo->query(
    'SELECT s.*, u.username
     FROM students s
     JOIN users u ON u.id = s.user_id
     ORDER BY s.nis'
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
    <div>
        <p class="eyebrow">DATA PEMILIH</p>
        <h1>Kelola Siswa</h1>
        <p class="muted">Atur akun siswa yang memiliki hak memilih.</p>
    </div>
    <a class="btn btn-outline" href="<?= base_url('admin/dashboard.php') ?>">← Dashboard</a>
</div>

<div class="two-col students-layout">
    <section class="panel">
        <h2><?= $editStudent ? 'Edit pemilih' : 'Tambah pemilih' ?></h2>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editStudent['id'] ?? 0) ?>">

            <label>NIS
                <input type="text" name="nis" required value="<?= e($editStudent['nis'] ?? '') ?>">
            </label>
            <label>Nama lengkap
                <input type="text" name="full_name" required value="<?= e($editStudent['full_name'] ?? '') ?>">
            </label>
            <label>Kelas
                <input type="text" name="class" required value="<?= e($editStudent['class'] ?? '') ?>"
                       placeholder="Contoh: XI RPL 1">
            </label>
            <label>Username
                <input type="text" name="username" required value="<?= e($editStudent['username'] ?? '') ?>">
            </label>
            <label>Password <?= $editStudent ? '(opsional saat edit)' : '' ?>
                <input type="password" name="password" <?= $editStudent ? '' : 'required' ?> autocomplete="new-password">
            </label>

            <div class="btn-row">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <?php if ($editStudent): ?>
                    <a class="btn btn-outline" href="<?= base_url('admin/students.php') ?>">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel table-panel">
        <div class="section-head">
            <div><h2>Daftar pemilih</h2></div>
            <span class="live-dot">● Data</span>
        </div>

        <div class="table-scroll">
            <table class="table">
                <thead>
                    <tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= e($student['nis']) ?></td>
                            <td><?= e($student['full_name']) ?></td>
                            <td><?= e($student['class']) ?></td>
                            <td>
                                <span class="status <?= $student['voting_status'] === 'Sudah Memilih' ? 'done' : 'pending' ?>">
                                    <?= e($student['voting_status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-row">
                                    <a class="btn btn-outline btn-sm" href="?edit=<?= (int) $student['id'] ?>">Edit</a>
                                    <form method="post" onsubmit="return confirm('Hapus pemilih ini?')">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$students): ?>
                        <tr><td colspan="5" class="empty">Belum ada pemilih.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
