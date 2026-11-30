<?php
/* ============================================================
   FILE: profil.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Halaman profil pengguna: ubah nama/email dan ganti password.
   Menampilkan juga ringkasan jumlah laporan (untuk siswa).

   ALUR POST
   aksi=profil   -> validasi nama/email -> cek email unik -> update.
   aksi=password -> cek password lama -> validasi password baru -> update.

   VARIABEL PENTING
   $id_pengguna     : id user yang login
   $jenis_aksi      : 'profil' atau 'password'
   $data_user       : data akun yang ditampilkan
   $statistik_user  : total & jumlah laporan selesai
   ============================================================ */
require __DIR__ . '/config/koneksi.php';
wajib_login();

$id_pengguna = (int)$_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $jenis_aksi = $_POST['aksi'] ?? '';
    if ($jenis_aksi === 'profil') {
        $nama  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($nama===''||$email==='') $error='Nama dan email wajib diisi.';
        elseif(mb_strlen($nama)<3) $error='Nama minimal 3 karakter.';
        elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Format email tidak valid.';
        else {
            // Cek email belum dipakai akun lain.
            $stmt_cek_email = $koneksi->prepare('SELECT id FROM users WHERE email=? AND id<>?');
            $stmt_cek_email->bind_param('si', $email, $id_pengguna);
            $stmt_cek_email->execute();

            if ($stmt_cek_email->get_result()->num_rows > 0) {
                $error = 'Email sudah dipakai akun lain.';
            } else {
                // Simpan nama & email baru.
                $stmt = $koneksi->prepare('UPDATE users SET nama=?, email=? WHERE id=?');
                $stmt->bind_param('ssi', $nama, $email, $id_pengguna);

                if ($stmt->execute()) {
                    $stmt->close();
                    $_SESSION['nama'] = $nama;
                    set_flash('success', 'Profil berhasil diperbarui.');
                    header('Location: ' . BASE_URL . '/profil.php');
                    exit;
                }

                // Gagal simpan: bedakan email bentrok (kode 1062) dengan error lain.
                $error = ($koneksi->errno === 1062)
                    ? 'Email sudah dipakai akun lain.'
                    : 'Gagal menyimpan profil. Coba lagi.';
                $stmt->close();
            }
            $stmt_cek_email->close();
        }
    } elseif ($jenis_aksi === 'password') {
        // Ambil isian password.
        $password_lama  = $_POST['password_lama'] ?? '';
        $password_baru  = $_POST['password_baru'] ?? '';
        $password_ulang = $_POST['password_ulang'] ?? '';

        // Ambil hash password lama dari database.
        $stmt = $koneksi->prepare('SELECT password FROM users WHERE id=?');
        $stmt->bind_param('i', $id_pengguna);
        $stmt->execute();
        $hash_tersimpan = $stmt->get_result()->fetch_assoc()['password'];
        $stmt->close();

        // Validasi berurutan.
        if (!password_verify($password_lama, $hash_tersimpan)) {
            $error = 'Password lama salah.';
        } elseif (strlen($password_baru) < 8) {
            $error = 'Password baru minimal 8 karakter.';
        } elseif (!preg_match('/[A-Za-z]/', $password_baru) || !preg_match('/[0-9]/', $password_baru)) {
            $error = 'Password baru harus mengandung huruf dan angka.';
        } elseif ($password_baru !== $password_ulang) {
            $error = 'Konfirmasi password baru tidak cocok.';
        } else {
            // Simpan hash password baru.
            $hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('UPDATE users SET password=? WHERE id=?');
            $stmt->bind_param('si', $hash_baru, $id_pengguna);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Password berhasil diganti. Silakan login ulang jika perlu.');
            header('Location: ' . BASE_URL . '/profil.php');
            exit;
        }
    }
}
// Ambil data akun untuk ditampilkan di kartu profil.
$stmt = $koneksi->prepare('SELECT nis,nama,email,role,created_at FROM users WHERE id=?');
$stmt->bind_param('i', $id_pengguna);
$stmt->execute();
$data_user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Hitung statistik laporan milik user (khusus siswa).
$stmt_statistik = $koneksi->prepare("SELECT COUNT(*) AS total, SUM(status='Selesai') AS selesai FROM laporan WHERE user_id=?");
$stmt_statistik->bind_param('i', $id_pengguna);
$stmt_statistik->execute();
$statistik_user = $stmt_statistik->get_result()->fetch_assoc();
$stmt_statistik->close();

$PAGE_TITLE='Profil Saya';
require __DIR__.'/includes/header.php';
?>

<div class="page-head">
    <div><h1>Profil Saya</h1><p>Kelola informasi akun & lihat ringkasan aktivitasmu.</p></div>
    <?php if (is_staff()): ?>
        <a href="<?= BASE_URL . halaman_utama_role() ?>" class="btn btn-outline"><?= icon('grid',16) ?> Buka Panel</a>
    <?php else: ?>
        <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline"><?= icon('file-text',16) ?> Lihat Riwayat</a>
    <?php endif; ?>
</div>

<?php if($error): ?><div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div><?php endif; ?>

<div class="detail-grid">
    <!-- Kartu kiri: identitas + form ubah nama/email. -->
    <div class="card">
        <div class="profile-head">
            <div class="avatar"><?= e(strtoupper(substr($data_user['nama'],0,1))) ?></div>
            <div>
                <h2><?= e($data_user['nama']) ?></h2>
                <p class="meta">NIS: <code><?= e($data_user['nis']) ?></code> · <span class="badge badge-info"><?= e(label_role($data_user['role'])) ?></span><br>Terdaftar <?= date('d M Y',strtotime($data_user['created_at'])) ?> · <?= e(waktu_lalu($data_user['created_at'])) ?></p>
                <?php if (!is_staff()): ?>
                    <p class="meta" style="margin-top:6px"><span class="badge badge-secondary"><?= (int)$statistik_user['total'] ?> laporan</span> <span class="badge badge-success"><?= (int)$statistik_user['selesai'] ?> selesai</span></p>
                <?php endif; ?>
            </div>
        </div>
        <form method="POST" class="form">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" required maxlength="100" value="<?= e($data_user['nama']) ?>" aria-describedby="nama-help">
                <?= field_help('3–100 karakter. Nama ini tampil di laporan yang tidak anonim.', 'nama-help') ?>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e($data_user['email']) ?>" aria-describedby="email-help">
                <?= field_help('Email aktif dan belum dipakai akun lain.', 'email-help') ?>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>

    <!-- Kartu kanan: form ganti password (wajib password lama). -->
    <div class="card">
        <h2><?= icon('key',20) ?> Ganti Password</h2>
        <p class="meta" style="margin-bottom:12px">Gunakan kombinasi huruf & angka minimal 8 karakter.</p>
        <form method="POST" class="form">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
            <div class="form-group">
                <label for="password_lama">Password Lama</label>
                <?= password_field('password_lama','password_lama','Masukkan password lama','required aria-describedby="password-lama-help"') ?>
                <?= field_help('Masukkan password yang sekarang kamu pakai.', 'password-lama-help') ?>
            </div>
            <div class="form-group">
                <label for="password_baru">Password Baru <small id="pw-strength2" class="meta"></small></label>
                <?= password_field('password_baru','password_baru','Masukkan password baru','required minlength="8" aria-describedby="password-baru-help"') ?>
                <?= field_help('Minimal 8 karakter, wajib ada huruf dan angka.', 'password-baru-help') ?>
            </div>
            <div class="form-group">
                <label for="password_ulang">Konfirmasi Password Baru</label>
                <?= password_field('password_ulang','password_ulang','Konfirmasi password baru','required aria-describedby="password-ulang-help"') ?>
                <?= field_help('Ketik ulang password baru yang sama.', 'password-ulang-help') ?>
            </div>
            <div id="pw-bar2" class="pw-bar"><span></span></div>
            <button type="submit" class="btn btn-primary">Ganti Password</button>
        </form>
    </div>
</div>

<?php require __DIR__.'/includes/footer.php'; ?>
