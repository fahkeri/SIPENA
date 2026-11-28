<?php
/* ============================================================
   FILE: lupa_password.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Alur reset password mandiri dalam DUA tahap:
   Tahap 1 = verifikasi identitas (NIS + email terdaftar).
   Tahap 2 = buat password baru.
   Verifikasi tahap 1 hanya berlaku 10 menit.

   KEAMANAN
   - Wajib CSRF token di tiap form.
   - Password baru di-hash sebelum disimpan.
   - Setelah berhasil -> session reset dihapus -> pindah ke login.

   VARIABEL PENTING
   $tahap                : 1 = verifikasi, 2 = buat password baru
   $user_terverifikasi   : data pengguna yang identitasnya cocok
   $_SESSION['reset_uid']: id pengguna yang boleh reset password
   $_SESSION['reset_exp']: batas waktu sesi reset (10 menit)
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

// Batal verifikasi
if (isset($_GET['batal'])) {
    unset($_SESSION['reset_uid'], $_SESSION['reset_nama'], $_SESSION['reset_exp']);
    header('Location: ' . BASE_URL . '/lupa_password.php');
    exit;
}

if (sudah_login()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$error = '';
$tahap = 1; // 1 = verifikasi identitas, 2 = reset password
$user_terverifikasi = null;

// TAHAP 1: verifikasi identitas (NIS + email harus cocok di database).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === '1') {
    csrf_check_or_die();
    $nis = trim($_POST['nis'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($nis === '' || $email === '') {
        $error = 'NIS dan email wajib diisi.';
    } else {
        $stmt = $koneksi->prepare('SELECT id, nis, nama, email FROM users WHERE nis = ? AND email = ? LIMIT 1');
        $stmt->bind_param('ss', $nis, $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$user) {
            $error = 'Kombinasi NIS dan email tidak ditemukan. Periksa kembali.';
        } else {
            // Simpan token sementara di session (berlaku 10 menit)
            $_SESSION['reset_uid'] = $user['id'];
            $_SESSION['reset_nama'] = $user['nama'];
            $_SESSION['reset_exp'] = time() + 600;
            $tahap = 2;
            $user_terverifikasi = $user;
        }
    }
}

// TAHAP 2: buat password baru (hanya kalau sesi verifikasi masih berlaku).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === '2') {
    csrf_check_or_die();
    $id_user_reset = $_SESSION['reset_uid'] ?? null;
    $waktu_kadaluarsa = $_SESSION['reset_exp'] ?? 0;
    if (!$id_user_reset || time() > $waktu_kadaluarsa) {
        $error = 'Sesi reset kadaluarsa. Silakan verifikasi ulang.';
        unset($_SESSION['reset_uid'], $_SESSION['reset_nama'], $_SESSION['reset_exp']);
        $tahap = 1;
    } else {
        $password_baru = $_POST['password_baru'] ?? '';
        $password_ulang = $_POST['password_ulang'] ?? '';
        if (strlen($password_baru) < 8) {
            $error = 'Password baru minimal 8 karakter.';
            $tahap = 2;
        } elseif (!preg_match('/[A-Za-z]/', $password_baru) || !preg_match('/[0-9]/', $password_baru)) {
            $error = 'Password harus mengandung huruf dan angka.';
            $tahap = 2;
        } elseif ($password_baru !== $password_ulang) {
            $error = 'Konfirmasi password tidak cocok.';
            $tahap = 2;
        } else {
            $hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $id_user_reset);
            $stmt->execute();
            $stmt->close();
            unset($_SESSION['reset_uid'], $_SESSION['reset_nama'], $_SESSION['reset_exp']);
            set_flash('success', 'Password berhasil direset. Silakan login dengan password baru.');
            header('Location: ' . url_auth('login'));
            exit;
        }
        // agar nama tetap tampil
        if ($tahap === 2) {
            $user_terverifikasi = ['nama' => $_SESSION['reset_nama'] ?? ''];
        }
    }
}

// Jika sudah ada sesi reset aktif (habis error di step 2), tetap di step 2
if ($tahap === 1 && isset($_SESSION['reset_uid']) && time() < ($_SESSION['reset_exp'] ?? 0)) {
    $tahap = 2;
    $user_terverifikasi = ['nama' => $_SESSION['reset_nama'] ?? ''];
}

$PAGE_TITLE = 'Lupa Password';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-split">
        <?php require __DIR__ . '/includes/auth_brand.php'; ?>
        <section class="auth-form-side">
    <div class="auth-card">
        <div class="auth-header">
            <span class="auth-icon"><?= icon('key', 24) ?></span>
            <h1>Lupa Password</h1>
            <?php if ($tahap === 1): ?>
                <p>Masukkan NIS & email terdaftar untuk verifikasi.</p>
            <?php else: ?>
                <p>Halo, <strong><?= e($user_terverifikasi['nama'] ?? '') ?></strong> — buat password baru.</p>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($tahap === 1): ?>
            <!-- Form TAHAP 1: cocokkan NIS + email. -->
            <form method="POST" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="1">
                <div class="form-group">
                    <label for="nis">NIS</label>
                    <input type="text" id="nis" name="nis" required autofocus placeholder="Contoh: 2024001" value="<?= e($_POST['nis'] ?? '') ?>" aria-describedby="nis-help">
                    <?= field_help('NIS yang terdaftar di SAPA, 3–20 karakter huruf/angka.', 'nis-help') ?>
                </div>
                <div class="form-group">
                    <label for="email">Email Terdaftar</label>
                    <input type="email" id="email" name="email" required placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>" aria-describedby="email-help">
                    <?= field_help('Email yang kamu pakai saat mendaftar akun.', 'email-help') ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Verifikasi</button>
            </form>
            <p class="auth-switch"><a href="<?= e(url_auth('login')) ?>"><?= icon('arrow-left',14) ?> Kembali ke Login</a></p>
            <p class="meta" style="text-align:center;margin-top:10px;font-size:.82rem">Tidak ingat email? Hubungi admin sekolah untuk reset manual.</p>
        <?php else: ?>
            <!-- Form TAHAP 2: buat & konfirmasi password baru. -->
            <div class="alert alert-success" style="margin-bottom:16px"><?= icon('check-circle') ?> Identitas terverifikasi. Silakan buat password baru (berlaku 10 menit).</div>
            <form method="POST" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="2">
                <div class="form-group">
                    <label for="password_baru">Password Baru <small id="pw-strength" class="meta"></small></label>
                    <?= password_field('password_baru', 'password_baru', 'Min. 8 karakter, huruf+angka', 'required minlength="8" aria-describedby="password-baru-help"') ?>
                    <?= field_help('Minimal 8 karakter, wajib ada huruf dan angka.', 'password-baru-help') ?>
                </div>
                <div id="pw-bar" class="pw-bar"><span></span></div>
                <div class="form-group">
                    <label for="password_ulang">Konfirmasi Password Baru</label>
                    <?= password_field('password_ulang', 'password_ulang', 'Ulangi password baru', 'required aria-describedby="password-ulang-help"') ?>
                    <?= field_help('Ketik ulang password baru yang sama.', 'password-ulang-help') ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
            </form>
            <p class="auth-switch"><a href="<?= BASE_URL ?>/lupa_password.php?batal=1">Batal & verifikasi ulang</a></p>
        <?php endif; ?>
    </div>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
