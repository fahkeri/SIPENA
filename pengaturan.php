<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
$uid = (int)$_SESSION['user_id'];

$stmt = $koneksi->prepare('SELECT nis, nama, email, role FROM users WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$unread = jumlah_notif_belum_dibaca($koneksi, $uid);

$PAGE_TITLE = 'Pengaturan';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Pengaturan</h1>
        <p>Atur tampilan, notifikasi, dan kelola akunmu.</p>
    </div>
</div>

<div class="detail-grid">
    <!-- Tampilan -->
    <div class="card">
        <h2><?= icon('sun', 20) ?> Tampilan</h2>
        <p class="meta">Pilih mode terang atau gelap. Tersimpan otomatis di browser ini.</p>
        <div class="theme-opts">
            <button type="button" class="theme-opt" data-theme-opt="light">
                <span class="theme-ic"><?= icon('sun', 20) ?></span>
                Terang
                <small>Siang hari</small>
            </button>
            <button type="button" class="theme-opt" data-theme-opt="auto">
                <span class="theme-ic"><?= icon('refresh-cw', 20) ?></span>
                Otomatis
                <small>Ikut perangkat</small>
            </button>
            <button type="button" class="theme-opt" data-theme-opt="dark">
                <span class="theme-ic"><?= icon('moon', 20) ?></span>
                Gelap
                <small>Malam hari</small>
            </button>
        </div>
    </div>

    <!-- Notifikasi -->
    <div class="card">
        <h2><?= icon('bell', 20) ?> Notifikasi <?= $unread > 0 ? '<span class="badge badge-warning">' . $unread . ' baru</span>' : '' ?></h2>
        <p class="meta">Kabar soal laporanmu masuk lewat ikon bell di atas.</p>
        <div class="set-row">
            <div class="set-text">
                <strong>Tampilkan angka di ikon bell</strong>
                <small>Badge merah jumlah pesan belum dibaca.</small>
            </div>
            <label class="switch">
                <input type="checkbox" id="pref-badge" onchange="toggleBadgePref(this)" checked>
                <span class="track"></span>
            </label>
        </div>
        <div class="set-row">
            <div class="set-text">
                <strong>Tandai semua sudah dibaca</strong>
                <small>Semua pesan dianggap selesai dibaca.</small>
            </div>
            <a href="<?= BASE_URL ?>/notifikasi.php?baca_semua=1" class="btn btn-outline btn-sm">Tandai Dibaca</a>
        </div>
        <div class="set-row">
            <div class="set-text">
                <strong>Bersihkan notifikasi lama</strong>
                <small>Hapus yang sudah dibaca biar rapi.</small>
            </div>
            <a href="<?= BASE_URL ?>/notifikasi.php?hapus_dibaca=1" class="btn btn-outline btn-sm" onclick="return confirm('Hapus semua notifikasi yang sudah dibaca?')">Bersihkan</a>
        </div>
        <div class="set-row">
            <div class="set-text">
                <strong>Lihat semua notifikasi</strong>
                <small>Buka halaman daftar lengkap.</small>
            </div>
            <a href="<?= BASE_URL ?>/notifikasi.php" class="btn btn-outline btn-sm">Buka</a>
        </div>
    </div>

    <!-- Akun -->
    <div class="card" style="grid-column:1/-1">
        <h2><?= icon('user', 20) ?> Akun & Keamanan</h2>
        <div class="profile-head" style="margin:14px 0 18px">
            <div class="avatar"><?= e(avatar_huruf($user['nama'])) ?></div>
            <div>
                <h2 style="margin:0"><?= e($user['nama']) ?></h2>
                <p class="meta">NIS: <code><?= e($user['nis']) ?></code> · <?= e($user['email']) ?> · <span class="badge badge-info"><?= e(label_role($user['role'])) ?></span></p>
            </div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a href="<?= BASE_URL ?>/profil.php" class="btn btn-outline"><?= icon('pen', 16) ?> Edit Profil</a>
            <a href="<?= BASE_URL ?>/profil.php" class="btn btn-outline"><?= icon('key', 16) ?> Ganti Password</a>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-danger" onclick="return confirm('Yakin mau keluar?')"><?= icon('log-out', 16) ?> Keluar Akun</a>
        </div>
        <p class="meta" style="margin-top:14px">Tips: ganti password berkala dan jangan bagikan ke siapa pun, termasuk yang mengaku admin.</p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
