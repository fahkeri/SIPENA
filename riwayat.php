<?php
require __DIR__ . '/config/koneksi.php';

// Halaman "Riwayat Saya" sudah dipindahkan ke Dashboard.
// Redirect 302 supaya link/bookmark lama tetap sampai ke halaman baru.
$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ' . BASE_URL . '/dashboard.php' . ($qs !== '' ? '?' . $qs : ''), true, 302);
exit;