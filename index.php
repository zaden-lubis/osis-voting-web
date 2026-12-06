<?php
/** Halaman awal mengarahkan pengguna sesuai status dan perannya. */
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['user'])) {
    $destination = $_SESSION['user']['role'] === 'admin'
        ? 'admin/dashboard.php'
        : 'student/dashboard.php';
} else {
    $destination = 'login.php';
}

header('Location: ' . base_url($destination));
exit;
