<?php
require __DIR__ . '/config/koneksi.php';

if (sudah_login()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';
$is_modal = !empty($_POST['_modal']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $nis      = trim($_POST['nis'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirmasi'] ?? '';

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
            // bedakan pesan agar tidak bocorkan mana yang duplikat? tapi untuk UX kita bedakan
            $stmt->close();
            $c1 = $koneksi->prepare('SELECT id FROM users WHERE nis=?');
            $c1->bind_param('s',$nis); $c1->execute();
            if ($c1->get_result()->num_rows>0) $error = 'NIS sudah terdaftar. Silakan login.';
            else $error = 'Email sudah terdaftar. Gunakan email lain.';
            $c1->close();
        } else {
            $stmt->close();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'siswa';
            // Akun baru masuk sebagai pending — harus di-approve admin dulu
            $stmt = $koneksi->prepare('INSERT INTO users (nis, nama, email, password, role, status_akun) VALUES (?, ?, ?, ?, ?, "pending")');
            $stmt->bind_param('sssss', $nis, $nama, $email, $hash, $role);
            if ($stmt->execute()) {
                $uidBaru = $koneksi->insert_id;
                $stmt->close();
                // Beri notif ke admin & superadmin
                kirim_notifikasi_role($koneksi, ['admin', 'superadmin'],
                    'Pendaftar baru menunggu approval: ' . $nama,
                    'NIS ' . $nis . ' — cek di Kelola Pengguna.',
                    BASE_URL . '/admin/pengguna.php');
                set_flash('success', 'Pendaftaran terkirim! Akun kamu menunggu persetujuan admin sebelum bisa login. Hubungi admin jika lama.');
                header('Location: ' . BASE_URL . ($is_modal ? '/index.php?auth=login' : '/login.php'));
                exit;
            }
            // tangkap duplicate dari DB race condition
            if ($koneksi->errno === 1062) $error = 'NIS atau email sudah terdaftar.';
            else $error = 'Terjadi kesalahan saat menyimpan data. Coba lagi.';
            $stmt->close();
        }
    }
}

// Error di modal: kembali ke landing + buka modal daftar otomatis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error !== '' && $is_modal) {
    set_flash('error', $error);
    header('Location: ' . BASE_URL . '/index.php?auth=register');
    exit;
}

$PAGE_TITLE = 'Daftar Akun';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-split">

        <!-- Panel branding (kiri) -->
        <?php require __DIR__ . '/includes/auth_brand.php'; ?>

        <!-- Form (kanan) -->
        <section class="auth-form-side">
            <div class="auth-card">
                <nav class="auth-tabs is-register" aria-label="Masuk atau daftar">
                    <a href="<?= BASE_URL ?>/login.php" class="auth-tab">Masuk</a>
                    <a href="<?= BASE_URL ?>/register.php" class="auth-tab" aria-current="page">Daftar</a>
                </nav>
                <div class="auth-header">
                    <span class="auth-icon"><?= icon('user-plus', 24) ?></span>
                    <h1>Buat Akun Baru</h1>
                    <p>Daftar untuk mulai menyampaikan aspirasi — gratis &amp; cepat.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" class="form" id="form-register">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="nis">NIS (Nomor Induk Siswa)</label>
                        <input type="text" id="nis" name="nis" required maxlength="20" pattern="[A-Za-z0-9]{3,20}"
                               title="3-20 karakter huruf/angka tanpa spasi" placeholder="Contoh: 2024001" value="<?= e($_POST['nis'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" required maxlength="100"
                               placeholder="Nama sesuai data sekolah" value="<?= e($_POST['nama'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required maxlength="100"
                               placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password <small id="pw-strength" class="meta"></small></label>
                            <?= password_field('password', 'password', 'Min. 8 karakter, huruf+angka', 'required minlength="8"') ?>
                        </div>
                        <div class="form-group">
                            <label for="konfirmasi">Konfirmasi Password</label>
                            <?= password_field('konfirmasi', 'konfirmasi', 'Ulangi password', 'required') ?>
                        </div>
                    </div>
                    <div id="pw-bar" class="pw-bar" aria-hidden="true"><span></span></div>
                    <button type="submit" class="btn btn-primary btn-block" id="btn-daftar">Daftar Sekarang</button>
                </form>
            </div>
        </section>

    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
