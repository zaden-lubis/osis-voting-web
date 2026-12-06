<?php
/** HEADER BERSAMA: identitas aplikasi, navigasi, dan pesan status. */
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'OSIS Vote';
$user = current_user();
$flashMessage = flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · OSIS Vote</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <a class="brand" href="<?= base_url('index.php') ?>">
            <span class="brand-mark">✓</span>
            <span>OSIS<span>Vote</span></span>
        </a>

        <?php if ($user): ?>
            <nav class="topnav" aria-label="Navigasi utama">
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= base_url('admin/dashboard.php') ?>">Dashboard</a>
                    <a href="<?= base_url('admin/candidates.php') ?>">Kandidat</a>
                    <a href="<?= base_url('admin/students.php') ?>">Pemilih</a>
                    <a href="<?= base_url('admin/results.php') ?>">Hasil</a>
                <?php else: ?>
                    <a href="<?= base_url('student/dashboard.php') ?>">Beranda</a>
                    <a href="<?= base_url('student/result.php') ?>">Hasil</a>
                <?php endif; ?>
                <a class="nav-user" href="<?= base_url('logout.php') ?>">
                    Keluar (<?= e($user['full_name']) ?>)
                </a>
            </nav>
        <?php endif; ?>
    </header>

    <?php if ($flashMessage): ?>
        <div class="flash <?= e($flashMessage['type']) ?>">
            <?= e($flashMessage['message']) ?>
        </div>
    <?php endif; ?>

    <main class="page-wrap">
