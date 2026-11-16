<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();

$uid = (int)$_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'profil') {
        $nama  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($nama===''||$email==='') $error='Nama dan email wajib diisi.';
        elseif(mb_strlen($nama)<3) $error='Nama minimal 3 karakter.';
        elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Format email tidak valid.';
        else {
            // cek email unik selain diri sendiri
            $c=$koneksi->prepare('SELECT id FROM users WHERE email=? AND id<>?');
            $c->bind_param('si',$email,$uid); $c->execute();
            if($c->get_result()->num_rows>0) $error='Email sudah dipakai akun lain.';
            else {
                $stmt=$koneksi->prepare('UPDATE users SET nama=?, email=? WHERE id=?');
                $stmt->bind_param('ssi',$nama,$email,$uid); $stmt->execute(); $stmt->close();
                $_SESSION['nama']=$nama;
                set_flash('success','Profil berhasil diperbarui.');
                header('Location: '.BASE_URL.'/profil.php'); exit;
            }
            $c->close();
        }
    } elseif ($aksi === 'password') {
        $lama=$_POST['password_lama']??''; $baru=$_POST['password_baru']??''; $ulang=$_POST['password_ulang']??'';
        $stmt=$koneksi->prepare('SELECT password FROM users WHERE id=?');
        $stmt->bind_param('i',$uid); $stmt->execute(); $hash_db=$stmt->get_result()->fetch_assoc()['password']; $stmt->close();
        if(!password_verify($lama,$hash_db)) $error='Password lama salah.';
        elseif(strlen($baru)<8) $error='Password baru minimal 8 karakter.';
        elseif(!preg_match('/[A-Za-z]/',$baru)||!preg_match('/[0-9]/',$baru)) $error='Password baru harus mengandung huruf dan angka.';
        elseif($baru!==$ulang) $error='Konfirmasi password baru tidak cocok.';
        else { $hash=password_hash($baru,PASSWORD_DEFAULT); $stmt=$koneksi->prepare('UPDATE users SET password=? WHERE id=?'); $stmt->bind_param('si',$hash,$uid); $stmt->execute(); $stmt->close(); set_flash('success','Password berhasil diganti. Silakan login ulang jika perlu.'); header('Location: '.BASE_URL.'/profil.php'); exit; }
    }
}
$stmt=$koneksi->prepare('SELECT nis,nama,email,role,created_at FROM users WHERE id=?');
$stmt->bind_param('i',$uid); $stmt->execute(); $user=$stmt->get_result()->fetch_assoc(); $stmt->close();
// hitung statistik user
$s=$koneksi->prepare("SELECT COUNT(*) AS total, SUM(status='Selesai') AS selesai FROM laporan WHERE user_id=?");
$s->bind_param('i',$uid); $s->execute(); $ustat=$s->get_result()->fetch_assoc(); $s->close();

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
    <div class="card">
        <div class="profile-head">
            <div class="avatar"><?= e(strtoupper(substr($user['nama'],0,1))) ?></div>
            <div>
                <h2><?= e($user['nama']) ?></h2>
                <p class="meta">NIS: <code><?= e($user['nis']) ?></code> · <span class="badge badge-info"><?= e(label_role($user['role'])) ?></span><br>Terdaftar <?= date('d M Y',strtotime($user['created_at'])) ?> · <?= e(waktu_lalu($user['created_at'])) ?></p>
                <?php if (!is_staff()): ?>
                    <p class="meta" style="margin-top:6px"><span class="badge badge-secondary"><?= (int)$ustat['total'] ?> laporan</span> <span class="badge badge-success"><?= (int)$ustat['selesai'] ?> selesai</span></p>
                <?php endif; ?>
            </div>
        </div>
        <form method="POST" class="form">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" required maxlength="100" value="<?= e($user['nama']) ?>" aria-describedby="nama-help">
                <?= field_help('3–100 karakter. Nama ini tampil di laporan yang tidak anonim.', 'nama-help') ?>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?= e($user['email']) ?>" aria-describedby="email-help">
                <?= field_help('Email aktif dan belum dipakai akun lain.', 'email-help') ?>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>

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
