<?php
/**
 * PROSES VOTING
 * File ini menerima pilihan dari formulir, memvalidasi pemilih, lalu menyimpan suara.
 * Seluruh perubahan utama dibungkus dalam transaksi database.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

// Suara hanya boleh dikirim melalui POST dengan token formulir yang valid.
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    || !verify_csrf($_POST['csrf'] ?? '')
) {
    flash('error', 'Permintaan voting tidak valid. Silakan coba kembali.');
    header('Location: ' . base_url('student/dashboard.php'));
    exit;
}

$candidateId = (int) ($_POST['candidate_id'] ?? 0);

try {
    $pdo->beginTransaction();

    // Kunci baris siswa selama proses untuk mengurangi risiko dua permintaan bersamaan.
    $stmt = $pdo->prepare(
        'SELECT id, voting_status FROM students WHERE user_id = ? FOR UPDATE'
    );
    $stmt->execute([$_SESSION['user']['id']]);
    $student = $stmt->fetch();

    if (!$student || $student['voting_status'] === 'Sudah Memilih') {
        throw new RuntimeException('Akun ini sudah memberikan suara atau tidak terdaftar sebagai pemilih.');
    }

    // Pastikan kandidat yang dikirim memang ada di database.
    $stmt = $pdo->prepare('SELECT id FROM candidates WHERE id = ?');
    $stmt->execute([$candidateId]);

    if (!$stmt->fetch()) {
        throw new RuntimeException('Kandidat tidak ditemukan. Silakan muat ulang halaman.');
    }

    // Simpan suara. Kolom student_id di tabel votes juga memiliki UNIQUE constraint.
    $stmt = $pdo->prepare(
        'INSERT INTO votes (student_id, candidate_id, voted_at) VALUES (?, ?, NOW())'
    );
    $stmt->execute([$student['id'], $candidateId]);

    // Ubah status siswa dalam transaksi yang sama.
    $stmt = $pdo->prepare(
        "UPDATE students SET voting_status = 'Sudah Memilih' WHERE id = ?"
    );
    $stmt->execute([$student['id']]);

    $pdo->commit();
    flash('success', 'Suara berhasil disimpan. Terima kasih sudah menggunakan hak pilihmu.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Jangan tampilkan pesan teknis database kepada pengguna.
    if ($e instanceof RuntimeException) {
        flash('error', $e->getMessage());
    } else {
        error_log('Voting gagal: ' . $e->getMessage());
        flash('error', 'Suara belum berhasil disimpan. Silakan coba lagi.');
    }
}

header('Location: ' . base_url('student/dashboard.php'));
exit;
