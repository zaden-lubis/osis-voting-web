<?php
/** Menghubungkan PHP ke MySQL menggunakan PDO. */
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            // Error database menjadi exception agar bisa ditangani dengan jelas.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Hasil query dikembalikan sebagai array asosiatif.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Gunakan prepared statement dari server database.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Jangan menampilkan detail koneksi atau kata sandi database kepada pengguna.
    http_response_code(500);
    exit(
        'Database belum terhubung. Pastikan MySQL aktif dan database.sql sudah diimpor.'
    );
}
