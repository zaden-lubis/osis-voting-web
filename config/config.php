<?php
/**
 * KONFIGURASI DASAR APLIKASI
 * File ini dibaca oleh hampir semua halaman melalui database.php/auth.php.
 */

// Session menyimpan informasi pengguna yang sudah login.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Membaca konfigurasi dari environment, atau memakai nilai bawaan XAMPP.
function env($key, $default)
{
    $value = getenv($key);
    return $value !== false ? $value : $default;
}

// Awalan URL aplikasi. Sesuaikan jika nama folder proyek di htdocs berubah.
function base_url($path = '')
{
    $base = '/osis-voting';
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

// Konfigurasi koneksi MySQL untuk lingkungan lokal XAMPP.
$dbHost = env('DB_HOST', '127.0.0.1');
$dbName = env('DB_NAME', 'osis_voting');
$dbUser = env('DB_USER', 'root');
$dbPass = env('DB_PASS', '');
