<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();

$uid = (int)$_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'profil') {
        // Update nama & email
        $nama  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($nama === '' || $email === '') {
            $error = 'Nama dan email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } else {
            $stmt = $koneksi->prepare('UPDATE users SET nama = ?, email = ? WHERE id = ?');
            $stmt->bind_param('ssi', $nama, $email, $uid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['nama'] = $nama;
            set_flash('success', 'Profil berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/profil.php');
            exit;
        }
    } elseif ($aksi === 'password') {
        // Ganti password
        $lama  = $_POST['password_lama'] ?? '';
        $baru  = $_POST['password_baru'] ?? '';
        $ulang = $_POST['password_ulang'] ?? '';

        $stmt = $koneksi->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $hash_db = $stmt->get_result()->fetch_assoc()['password'];
        $stmt->close();

        if (!password_verify($lama, $hash_db)) {
            $error = 'Password lama salah.';
        } elseif (strlen($baru) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($baru !== $ulang) {
            $error = 'Konfirmasi password baru tidak cocok.';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $uid);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Password berhasil diganti.');
            header('Location: ' . BASE_URL . '/profil.php');
            exit;
        }
    }
}

// Ambil data user terkini
$stmt = $koneksi->prepare('SELECT nis, nama, email, role, created_at FROM users WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$PAGE_TITLE = 'Profil Saya';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun Anda.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div>
<?php endif; ?>

<div class="detail-grid">
    <div class="card">
        <div class="profile-head">
            <div class="avatar"><?= e(strtoupper(substr($user['nama'], 0, 1))) ?></div>
            <div>
                <h2><?= e($user['nama']) ?></h2>
                <p class="meta">
                    NIS: <?= e($user['nis']) ?> ·
                    <span class="badge badge-info"><?= e(ucfirst($user['role'])) ?></span><br>
                    Terdaftar sejak <?= date('d M Y', strtotime($user['created_at'])) ?>
                </p>
            </div>
        </div>

        <form method="POST" class="form">
            <input type="hidden" name="aksi" value="profil">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" required value="<?= e($user['nama']) ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e($user['email']) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>

    <div class="card">
        <h2><?= icon('key', 20) ?> Ganti Password</h2>
        <form method="POST" class="form">
            <input type="hidden" name="aksi" value="password">
            <div class="form-group">
                <label for="password_lama">Password Lama</label>
                <?= password_field('password_lama', 'password_lama', 'Masukkan password lama', 'required') ?>
            </div>
            <div class="form-group">
                <label for="password_baru">Password Baru</label>
                <?= password_field('password_baru', 'password_baru', 'Masukkan password baru', 'required minlength="6"') ?>
            </div>
            <div class="form-group">
                <label for="password_ulang">Konfirmasi Password Baru</label>
                <?= password_field('password_ulang', 'password_ulang', 'Konfirmasi password baru', 'required') ?>
            </div>
            <button type="submit" class="btn btn-primary">Ganti Password</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
