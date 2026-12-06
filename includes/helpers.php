<?php
/**
 * FUNGSI BANTUAN UMUM
 * Fungsi ini dipakai oleh halaman login, admin, siswa, dan komponen tampilan.
 */

// Mengamankan teks dari database sebelum dicetak ke HTML.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Menyimpan pesan sementara untuk ditampilkan setelah pengguna dialihkan ke halaman lain.
function flash($type = null, $message = null)
{
    if ($type !== null && $message !== null) {
        $_SESSION['flash'] = [
            'type'    => $type,
            'message' => $message,
        ];
        return;
    }

    $data = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $data;
}
