<?php
/* ============================================================
   FILE: riwayat.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Pengalih (redirect) lama. Dulu "Riwayat Saya" punya halaman
   sendiri; sekarang isinya digabung ke dashboard.php.
   File ini tetap ada supaya link/bookmark lama tidak rusak.
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

// Halaman "Riwayat Saya" sudah dipindahkan ke Dashboard.
// Redirect 302 (sementara) supaya link/bookmark lama tetap sampai.
$query_string = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ' . BASE_URL . '/dashboard.php' . ($query_string !== '' ? '?' . $query_string : ''), true, 302);
exit;