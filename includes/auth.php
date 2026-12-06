<?php
/**
 * AUTENTIKASI DAN HAK AKSES
 * Seluruh halaman yang membutuhkan database atau login dapat memuat file ini.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

// Mengarahkan pengguna yang belum login ke halaman login.
function require_login()
{
    if (empty($_SESSION['user'])) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

// Memastikan peran pengguna sesuai dengan halaman yang sedang dibuka.
function require_role($role)
{
    require_login();

    if ($_SESSION['user']['role'] !== $role) {
        header('Location: ' . base_url('index.php'));
        exit;
    }
}

// Mengembalikan informasi pengguna dari session.
function current_user()
{
    return $_SESSION['user'] ?? null;
}

// Membuat token CSRF untuk melindungi formulir POST.
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

// Memeriksa token pada formulir sebelum perubahan data diproses.
function verify_csrf($token)
{
    return !empty($token)
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}
