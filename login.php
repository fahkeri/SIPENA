<?php
require __DIR__ . '/config/koneksi.php';

// Akun yang masih ada cookie banned: tendang dulu biar tidak masuk dashboard
tendang_jika_dibanned();
if (sudah_login()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$error = '';
$is_modal = !empty($_POST['_modal']);

// Tujuan setelah login: hanya path internal (cegah open redirect)
function tujuan_aman($next) {
    $next = trim((string)$next);
    if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//')) return '';
    if (!preg_match('~^/[A-Za-z0-9_\-./?=&%]*$~', $next)) return '';
    return $next;
}
$next = tujuan_aman($_POST['next'] ?? $_GET['next'] ?? '');

// === Bot check (tanpa lib luar): math captcha + honeypot + min time ===
function siapkan_botcheck_login() {
    $a = random_int(1, 9);
    $b = random_int(2, 9);
    $_SESSION['botcheck_login_jawab'] = (string)($a + $b);
    $_SESSION['botcheck_login_tanya'] = "$a + $b = ?";
    $_SESSION['botcheck_login_time'] = time();
}
if (empty($_SESSION['botcheck_login_tanya']) || empty($_SESSION['botcheck_login_jawab'])) {
    siapkan_botcheck_login();
}
$honeypot_login = 'website_url'; // field jebakan: manusia biarkan kosong, bot biasanya isi

// Simple brute-force delay: simpan attempt di session
if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['login_block_until'])) $_SESSION['login_block_until'] = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    // Honeypot (field tersembunyi harus kosong)
    if (trim($_POST[$honeypot_login] ?? '') !== '') {
        $error = 'Deteksi bot. Coba lagi.';
        siapkan_botcheck_login();
    } elseif (!isset($_POST['botcheck_jawab']) || trim((string)$_POST['botcheck_jawab']) !== (string)($_SESSION['botcheck_login_jawab'] ?? '___') ) {
        $error = 'Jawaban verifikasi manusia salah. Coba lagi.';
        siapkan_botcheck_login();
    } elseif (isset($_SESSION['botcheck_login_time']) && time() - (int)$_SESSION['botcheck_login_time'] < 2) {
        $error = 'Terlalu cepat. Coba lagi pelan-pelan.';
        siapkan_botcheck_login();
    // Block jika terlalu banyak percobaan
    } elseif (time() < $_SESSION['login_block_until']) {
        $sisa = $_SESSION['login_block_until'] - time();
        $error = "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisa} detik.";
    } else {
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

            // Tolak jika akun belum di-approve admin (pending)
            if ($user && ($user['status_akun'] ?? 'approved') === 'pending') {
                $error = 'Akun kamu masih menunggu persetujuan admin. Hubungi admin sekolah untuk di-approve.';
            } elseif ($user && akun_dibanned($user)) {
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
                $tujuan = $next !== '' ? $next : halaman_utama_role($user['role']);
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
            // Soal bot check ganti tiap gagal supaya tidak di-bruteforce
            siapkan_botcheck_login();
        }
    }
}

// Error di modal: kembali ke landing + buka modal login otomatis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error !== '' && $is_modal) {
    set_flash('error', $error);
    $redir = BASE_URL . '/index.php?auth=login';
    if ($next !== '') $redir .= '&next=' . rawurlencode($next);
    header('Location: ' . $redir);
    exit;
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
                <nav class="auth-tabs" aria-label="Masuk atau daftar">
                    <a href="<?= BASE_URL ?>/login.php" class="auth-tab" aria-current="page">Masuk</a>
                    <a href="<?= BASE_URL ?>/register.php" class="auth-tab">Daftar</a>
                </nav>
                <div class="auth-header">
                    <span class="auth-icon"><?= icon('lock', 24) ?></span>
                    <h1>Masuk ke SAPA</h1>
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

                    <!-- Bot check: honeypot + soal matematika -->
                    <div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true">
                        <label for="website_url">Jangan diisi</label>
                        <input type="text" id="website_url" name="website_url" autocomplete="off" tabindex="-1" value="<?= e($_POST['website_url'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="botcheck_jawab">Verifikasi manusia <span style="color:var(--danger)">*</span></label>
                        <div style="display:flex;gap:10px;align-items:center">
                            <span class="chip" style="font-family:monospace;font-size:1rem;white-space:nowrap"><?= e($_SESSION['botcheck_login_tanya'] ?? '') ?></span>
                            <input type="text" id="botcheck_jawab" name="botcheck_jawab" required inputmode="numeric" autocomplete="off"
                                   placeholder="Jawab angka" value="<?= e($_POST['botcheck_jawab'] ?? '') ?>" style="max-width:160px">
                        </div>
                        <small class="meta">Isi hasil penjumlahan untuk membuktikan kamu bukan bot.</small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" id="btn-login">Login</button>
                </form>

                <p class="auth-switch" style="margin-top:16px"><a href="<?= BASE_URL ?>/lupa_password.php">Lupa password?</a></p>
            </div>
        </section>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
