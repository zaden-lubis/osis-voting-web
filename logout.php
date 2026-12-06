<?php
/** Mengakhiri sesi pengguna dan kembali ke halaman login. */
require_once __DIR__ . '/config/config.php';

$_SESSION = [];
session_destroy();

header('Location: ' . base_url('login.php'));
exit;
