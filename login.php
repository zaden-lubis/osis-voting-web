<?php
/** LOGIN: memeriksa akun dan membuka dashboard sesuai peran pengguna. */
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$error = null;

// Form login diproses hanya ketika dikirim dengan metode POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Prepared statement mencegah input pengguna diperlakukan sebagai kode SQL.
        $stmt = $pdo->prepare(
            'SELECT id, username, password, role, full_name, active
             FROM users WHERE username = ? LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Password dalam database disimpan sebagai hash, bukan teks biasa.
        if (
            $user
            && (int) $user['active'] === 1
            && password_verify($password, $user['password'])
        ) {
            unset($user['password']);
            session_regenerate_id(true);
            $_SESSION['user'] = $user;

            $destination = $user['role'] === 'admin'
                ? 'admin/dashboard.php'
                : 'student/dashboard.php';

            header('Location: ' . base_url($destination));
            exit;
        }

        $error = 'Username atau password salah.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · OSIS Vote</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="login-body">
    <main class="login-card">
        <div class="login-logo"><span>✓</span></div>
        <p class="eyebrow">PEMILIHAN KETUA OSIS</p>
        <h1>Masuk ke <span>OSISVote</span></h1>
        <p class="muted">Gunakan akun yang sudah terdaftar untuk masuk ke sistem voting.</p>

        <?php if ($error): ?>
            <div class="flash error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label>
                Username
                <input type="text" name="username" required autocomplete="username"
                       placeholder="Masukkan username">
            </label>

            <label>
                Password
                <input type="password" name="password" required autocomplete="current-password"
                       placeholder="Masukkan password">
            </label>

            <button class="btn btn-primary btn-lg" type="submit">Masuk ke Sistem →</button>
        </form>

        <!-- Akun demo hanya untuk pengujian lokal; hapus dari produksi. -->
        <div class="demo-box">
            <strong>Akun demo (pengujian lokal)</strong>
            <span>Admin: <b>admin</b> / <b>admin123</b></span>
            <span>Siswa: <b>2026001</b> / <b>siswa123</b></span>
        </div>
    </main>
</body>
</html>
