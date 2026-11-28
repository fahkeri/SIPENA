<?php
/* ============================================================
   FILE: login.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   MEMPROSES login. Form login berada di modal (includes/auth_modal.php),
   tetapi datanya dikirim ke file ini.

   ALUR
   1. Tendang sesi yang akunnya sudah dibanned.
   2. Kalau sudah login -> langsung ke halaman sesuai role.
   3. Kalau bukan POST -> buka kembali modal login.
   4. Kalau POST: cek CSRF, honeypot, bot check, blokir brute-force.
   5. Cocokkan NIS + password (password_verify).
   6. Berhasil -> simpan session + flash "Selamat datang" -> redirect.

   VARIABEL PENTING
   $error              : pesan kesalahan yang ditampilkan di modal
   $next               : halaman tujuan setelah login (path internal)
   $honeypot_login     : nama field jebakan untuk bot
   $_SESSION['login_attempts']    : jumlah percobaan gagal
   $_SESSION['login_block_until'] : waktu blokir sementara (60 detik)
   $_SESSION['botcheck_login_*']  : soal & jawaban verifikasi manusia
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

// Halaman login berdiri sendiri sudah dihapus.
// Semua login lewat MODAL di index.php (?auth=login); file ini hanya
// memproses POST dari modal itu, dan mengalihkan kalau dibuka lewat GET.

// Akun yang masih ada cookie banned: tendang dulu biar tidak masuk dashboard
tendang_jika_dibanned();
if (sudah_login()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

// Bukan POST (misal diklik langsung / bookmark lama) -> buka modal login
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url_auth('login', tujuan_aman($_GET['next'] ?? '')), true, 302);
    exit;
}

$error = '';

// Tujuan setelah login: hanya path internal (cegah open redirect)
$next = tujuan_aman($_POST['next'] ?? '');

// === Bot check sederhana (tanpa library luar): soal hitung + honeypot + waktu minimum ===
function siapkan_botcheck_login() {
    $angka1 = random_int(1, 9);
    $angka2 = random_int(2, 9);
    $_SESSION['botcheck_login_jawab'] = (string)($angka1 + $angka2);
    $_SESSION['botcheck_login_tanya'] = "$angka1 + $angka2 = ?";
    $_SESSION['botcheck_login_time'] = time();
}
if (empty($_SESSION['botcheck_login_tanya']) || empty($_SESSION['botcheck_login_jawab'])) {
    siapkan_botcheck_login();
}
$honeypot_login = 'website_url'; // field jebakan: manusia biarkan kosong, bot biasanya isi

// Simple brute-force delay: simpan attempt di session
if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['login_block_until'])) $_SESSION['login_block_until'] = 0;

csrf_check_or_die();

// Honeypot (field tersembunyi harus kosong)
if (trim($_POST[$honeypot_login] ?? '') !== '') {
    $error = 'Deteksi bot. Coba lagi.';
    siapkan_botcheck_login();
} elseif (!isset($_POST['botcheck_jawab']) || trim((string)$_POST['botcheck_jawab']) !== (string)($_SESSION['botcheck_login_jawab'] ?? '___')) {
    $error = 'Jawaban verifikasi manusia salah. Coba lagi.';
    siapkan_botcheck_login();
} elseif (isset($_SESSION['botcheck_login_time']) && time() - (int)$_SESSION['botcheck_login_time'] < 2) {
    $error = 'Terlalu cepat. Coba lagi pelan-pelan.';
    siapkan_botcheck_login();
// Block jika terlalu banyak percobaan
} elseif (time() < $_SESSION['login_block_until']) {
    $sisa_detik = $_SESSION['login_block_until'] - time();
    $error = "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisa_detik} detik.";
} else {
    // --- Cocokkan NIS & password ke database ---
    $nis      = trim($_POST['nis'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nis === '' || $password === '') {
        $error = 'NIS dan password wajib diisi.';
    } else {
        $stmt = $koneksi->prepare('SELECT id, nis, nama, email, password, role, status_ban, banned_reason, status_akun FROM users WHERE nis = ?');
        $stmt->bind_param('s', $nis);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Bot check lolos — reset soal biar tidak dipakai ulang
        siapkan_botcheck_login();

        // Tolak jika akun belum di-approve admin (pending).
        if ($user && ($user['status_akun'] ?? 'approved') === 'pending') {
            $error = 'Akun kamu masih menunggu persetujuan admin. Hubungi admin sekolah untuk di-approve.';
        // Tolak kalau akun sedang dibanned.
        } elseif ($user && akun_dibanned($user)) {
            $error = 'Akun ini dibanned'
                . ($user['banned_reason'] ? ' — alasan: ' . e($user['banned_reason']) : '')
                . '. Hubungi admin sekolah.';
        // Password cocok -> login berhasil.
        } elseif ($user && password_verify($password, $user['password'])) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_block_until'] = 0;
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nis']     = $user['nis'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['last_regen'] = time();

            // Perbarui hash password kalau algoritma PHP sudah berubah.
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $hashBaru = password_hash($password, PASSWORD_DEFAULT);
                $stmt_hash = $koneksi->prepare('UPDATE users SET password=? WHERE id=?');
                $stmt_hash->bind_param('si', $hashBaru, $user['id']);
                $stmt_hash->execute();
                $stmt_hash->close();
            }

            set_flash('success', 'Selamat datang, ' . $user['nama'] . '!');
            $tujuan = $next !== '' ? $next : halaman_utama_role($user['role']);
            header('Location: ' . BASE_URL . $tujuan);
            exit;
        }
        // --- Login gagal: tambah penghitung percobaan ---
        $_SESSION['login_attempts']++;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_block_until'] = time() + 60; // blok 60 detik
            $_SESSION['login_attempts'] = 0;
            $error = 'Terlalu banyak percobaan gagal. Tunggu 60 detik sebelum mencoba lagi.';
        } else {
            $sisa_percobaan = 5 - $_SESSION['login_attempts'];
            $error = "NIS atau password salah. Sisa percobaan: {$sisa_percobaan} kali.";
        }
        // Soal bot check ganti tiap gagal supaya tidak di-bruteforce
        siapkan_botcheck_login();
    }
}

// Gagal: balik ke halaman asal dengan modal login terbuka + pesan error.
set_flash('error', $error);
header('Location: ' . url_auth('login', $next), true, 302);
exit;
