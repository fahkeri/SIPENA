<?php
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
$step = 1; // 1 = verifikasi identitas, 2 = reset password
$verified_user = null;

// Step 1: verifikasi NIS + email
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
            $step = 2;
            $verified_user = $user;
        }
    }
}

// Step 2: reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === '2') {
    csrf_check_or_die();
    $uid = $_SESSION['reset_uid'] ?? null;
    $exp = $_SESSION['reset_exp'] ?? 0;
    if (!$uid || time() > $exp) {
        $error = 'Sesi reset kadaluarsa. Silakan verifikasi ulang.';
        unset($_SESSION['reset_uid'], $_SESSION['reset_nama'], $_SESSION['reset_exp']);
        $step = 1;
    } else {
        $baru = $_POST['password_baru'] ?? '';
        $ulang = $_POST['password_ulang'] ?? '';
        if (strlen($baru) < 8) {
            $error = 'Password baru minimal 8 karakter.';
            $step = 2;
        } elseif (!preg_match('/[A-Za-z]/', $baru) || !preg_match('/[0-9]/', $baru)) {
            $error = 'Password harus mengandung huruf dan angka.';
            $step = 2;
        } elseif ($baru !== $ulang) {
            $error = 'Konfirmasi password tidak cocok.';
            $step = 2;
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $uid);
            $stmt->execute();
            $stmt->close();
            unset($_SESSION['reset_uid'], $_SESSION['reset_nama'], $_SESSION['reset_exp']);
            set_flash('success', 'Password berhasil direset. Silakan login dengan password baru.');
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
        // agar nama tetap tampil
        if ($step === 2) {
            $verified_user = ['nama' => $_SESSION['reset_nama'] ?? ''];
        }
    }
}

// Jika sudah ada sesi reset aktif (habis error di step 2), tetap di step 2
if ($step === 1 && isset($_SESSION['reset_uid']) && time() < ($_SESSION['reset_exp'] ?? 0)) {
    $step = 2;
    $verified_user = ['nama' => $_SESSION['reset_nama'] ?? ''];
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
            <?php if ($step === 1): ?>
                <p>Masukkan NIS & email terdaftar untuk verifikasi.</p>
            <?php else: ?>
                <p>Halo, <strong><?= e($verified_user['nama'] ?? '') ?></strong> — buat password baru.</p>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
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
            <p class="auth-switch"><a href="<?= BASE_URL ?>/login.php"><?= icon('arrow-left',14) ?> Kembali ke Login</a></p>
            <p class="meta" style="text-align:center;margin-top:10px;font-size:.82rem">Tidak ingat email? Hubungi admin sekolah untuk reset manual.</p>
        <?php else: ?>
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
