<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

// Dashboard user sudah digabung ke "Riwayat Saya" supaya ringkasan
// dan seluruh laporan ada di satu tempat.
if (is_staff()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

header('Location: ' . BASE_URL . '/riwayat.php');
exit;
