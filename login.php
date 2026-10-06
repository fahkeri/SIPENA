<?php
require __DIR__ . '/config/koneksi.php';

// Akun yang masih ada cookie banned: tendang dulu biar tidak masuk dashboard
tendang_jika_dibanned();
if (sudah_login()) {
    $tujuan = ($_SESSION['role'] === 'admin') ? '/admin/index.php' : '/dashboard.php';
    header('Location: ' . BASE_URL . $tujuan);
    exit;
}

$error = '';
// Simple brute-force delay: simpan attempt di session
if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['login_block_until'])) $_SESSION['login_block_until'] = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    // Block jika terlalu banyak percobaan
    if (time() < $_SESSION['login_block_until']) {
        $sisa = $_SESSION['login_block_until'] - time();
        $error = "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisa} detik.";
    } else {
        $nis      = trim($_POST['nis'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nis === '' || $password === '') {
            $error = 'NIS dan password wajib diisi.';
        } else {
            $stmt = $koneksi->prepare('SELECT id, nis, nama, email, password, role, status_ban, banned_reason FROM users WHERE nis = ?');
            $stmt->bind_param('s', $nis);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Tolak langsung jika banned (jangan bocorkan "akun ada tapi banned" di error sisa percobaan)
            if ($user && akun_dibanned($user)) {
                $error = 'Akun ini dibanned'
                    . ($user['banned_reason'] ? ' — alasan: ' . e($user['banned_reason']) : '')
                    . '. Hubungi admin sekolah.';
            } elseif ($user && password_verify($password, $user['password'])) {
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_block_until'] = 0;
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nis']     = $user['nis'];
                $_SESSION['nama']    = $user['nama'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['last_regen'] = time();

                // Rehash jika algoritma berubah
                if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $u = $koneksi->prepare('UPDATE users SET password=? WHERE id=?');
                    $u->bind_param('si', $newHash, $user['id']);
                    $u->execute(); $u->close();
                }

                set_flash('success', 'Selamat datang, ' . $user['nama'] . '!');
                $tujuan = ($user['role'] === 'admin') ? '/admin/index.php' : '/dashboard.php';
                header('Location: ' . BASE_URL . $tujuan);
                exit;
            }
            $_SESSION['login_attempts']++;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_block_until'] = time() + 60; // blok 60 detik
                $_SESSION['login_attempts'] = 0;
                $error = 'Terlalu banyak percobaan gagal. Tunggu 60 detik sebelum mencoba lagi.';
            } else {
                $sisa = 5 - $_SESSION['login_attempts'];
                $error = "NIS atau password salah. Sisa percobaan: {$sisa} kali.";
            }
        }
    }
}

$PAGE_TITLE = 'Login';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-split">

        <!-- Panel branding (kiri) -->
        <?php require __DIR__ . '/includes/auth_brand.php'; ?>

        <!-- Form (kanan) -->
        <section class="auth-form-side">
            <div class="auth-card">
                <div class="auth-header">
                    <span class="auth-icon"><?= icon('lock', 24) ?></span>
                    <h1>Masuk ke SIPENA</h1>
                    <p>Login dengan NIS dan password untuk melanjutkan.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" class="form" autocomplete="on">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="nis">NIS / Username</label>
                        <input type="text" id="nis" name="nis" required autofocus
                               placeholder="Masukkan NIS Anda" value="<?= e($_POST['nis'] ?? '') ?>" autocomplete="username">
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <?= password_field('password', 'password', 'Masukkan password', 'required autocomplete="current-password"') ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" id="btn-login">Login</button>
                </form>

                <p class="auth-switch">Belum punya akun? <a href="<?= BASE_URL ?>/register.php">Daftar dulu di sini</a></p>
                <p class="auth-switch" style="margin-top:8px"><a href="<?= BASE_URL ?>/lupa_password.php">Lupa password?</a></p>
            </div>
        </section>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
