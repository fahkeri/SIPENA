<?php
/* ============================================================
   FILE: register.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   MEMPROSES pendaftaran akun baru. Form daftar ada di modal
   (includes/auth_modal.php), datanya dikirim ke file ini.

   ALUR
   1. Kalau sudah login -> langsung ke halaman sesuai role.
   2. Kalau POST: cek CSRF + validasi semua isian.
   3. Cek NIS & email belum terpakai.
   4. Simpan user baru dengan status "pending".
   5. Kirim notifikasi ke admin & superadmin untuk di-approve.
   6. Redirect ke modal login dengan pesan sukses.

   CATATAN PENTING
   Akun baru TIDAK langsung bisa login. Admin harus menyetujui
   dulu di halaman Kelola Pengguna.

   VARIABEL PENTING
   $error     : pesan kesalahan yang tampil di modal
   $nis       : NIS/username unik
   $konfirm   : isian ulang password (harus sama dengan $password)
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

// Halaman daftar berdiri sendiri sudah dihapus.
// Semua pendaftaran lewat MODAL di index.php (?auth=register); file ini hanya
// memproses POST dari modal itu, dan mengalihkan kalau dibuka lewat GET.

if (sudah_login()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    // Ambil isian form pendaftaran.
    $nis      = trim($_POST['nis'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirmasi'] ?? '';

    // Validasi berurutan: isian kosong -> format NIS -> nama -> email -> password -> konfirmasi.
    if ($nis === '' || $nama === '' || $email === '' || $password === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9]{3,20}$/', $nis)) {
        $error = 'NIS hanya boleh huruf/angka 3–20 karakter tanpa spasi.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $error = 'Nama harus 3–100 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter (campur huruf & angka lebih aman).';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password harus mengandung huruf dan angka.';
    } elseif ($password !== $konfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek NIS & email unik
        $stmt = $koneksi->prepare('SELECT id FROM users WHERE nis = ? OR email = ? LIMIT 1');
        $stmt->bind_param('ss', $nis, $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            // Cek satu per satu supaya pesan bisa membedakan NIS / email.
            $stmt->close();
            $stmt_cek_nis = $koneksi->prepare('SELECT id FROM users WHERE nis=?');
            $stmt_cek_nis->bind_param('s', $nis);
            $stmt_cek_nis->execute();
            if ($stmt_cek_nis->get_result()->num_rows > 0) $error = 'NIS sudah terdaftar. Silakan login.';
            else $error = 'Email sudah terdaftar. Gunakan email lain.';
            $stmt_cek_nis->close();
        } else {
            $stmt->close();

            // Simpan akun baru: password di-hash, role siswa, status pending.
            $hash_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'siswa';
            $stmt = $koneksi->prepare('INSERT INTO users (nis, nama, email, password, role, status_akun) VALUES (?, ?, ?, ?, ?, "pending")');
            $stmt->bind_param('sssss', $nis, $nama, $email, $hash_password, $role);
            if ($stmt->execute()) {
                $id_user_baru = $koneksi->insert_id;
                $stmt->close();

                // Kabari admin & superadmin supaya akun segera di-approve.
                kirim_notifikasi_role($koneksi, ['admin', 'superadmin'],
                    'Pendaftar baru menunggu approval: ' . $nama,
                    'NIS ' . $nis . ' — cek di Kelola Pengguna.',
                    BASE_URL . '/admin/pengguna.php');
                set_flash('success', 'Pendaftaran terkirim! Akun kamu menunggu persetujuan admin sebelum bisa login. Hubungi admin jika lama.');
                header('Location: ' . url_auth('login'));
                exit;
            }
            // tangkap duplicate dari DB race condition
            if ($koneksi->errno === 1062) $error = 'NIS atau email sudah terdaftar.';
            else $error = 'Terjadi kesalahan saat menyimpan data. Coba lagi.';
            $stmt->close();
        }
    }
}

// Gagal: balik ke halaman asal dengan modal daftar terbuka + pesan error.
set_flash('error', $error);
header('Location: ' . url_auth('register'), true, 302);
exit;
