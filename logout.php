<?php
/* ============================================================
   FILE: logout.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Keluar dari akun: hapus session, lalu kembali ke beranda.
   Tidak ada tampilan; hanya proses lalu redirect.
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

// Hapus semua session lalu kembali ke beranda (SELESAI / LOGOUT pada flowchart)
$_SESSION = [];
session_destroy();

header('Location: ' . BASE_URL . '/index.php');
exit;
