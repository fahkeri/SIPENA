<?php
/* ============================================================
   FILE: notifikasi.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Halaman "Notifikasi Saya": daftar kabar terbaru untuk user
   (tanggapan, perubahan status laporan, pendaftar baru, dll.).

   AKSI LEWAT URL
   ?baca=ID        -> tandai 1 notifikasi dibaca, lalu buka link-nya
   ?baca_semua=1   -> tandai semua dibaca
   ?hapus_dibaca=1 -> hapus notifikasi yang sudah dibaca

   VARIABEL PENTING
   $id_pengguna           : user yang sedang login
   $jumlah_belum_dibaca   : angka badge "baru"
   $daftar_notifikasi     : 5 notifikasi pada halaman aktif
   ============================================================ */
require __DIR__ . '/config/koneksi.php';
wajib_login();
$id_pengguna = (int)$_SESSION['user_id'];
pastikan_tabel_notifikasi($koneksi);

// ============================================================
// AKSI 1: buka satu notifikasi (tandai dibaca, lalu ke link tujuan)
// ============================================================
if (isset($_GET['baca'])) {
    $id_notifikasi = (int)$_GET['baca'];
    $stmt = $koneksi->prepare('SELECT link FROM notifikasi WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id_notifikasi, $id_pengguna);
    $stmt->execute();
    $notifikasi = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($notifikasi) {
        tandai_notif_dibaca($koneksi, $id_pengguna, $id_notifikasi);
        $tujuan = trim((string)($notifikasi['link'] ?? ''));

        // Cegah open redirect: link hanya boleh path internal.
        if ($tujuan === '' || $tujuan[0] !== '/') $tujuan = BASE_URL . '/notifikasi.php';
        header('Location: ' . $tujuan);
        exit;
    }
    set_flash('error', 'Notifikasi tidak ditemukan.');
    header('Location: ' . BASE_URL . '/notifikasi.php');
    exit;
}

// ============================================================
// AKSI 2: tandai semua notifikasi dibaca
// ============================================================
if (isset($_GET['baca_semua'])) {
    tandai_notif_dibaca($koneksi, $id_pengguna);
    set_flash('success', 'Semua notifikasi ditandai sudah dibaca.');
    header('Location: ' . BASE_URL . '/notifikasi.php');
    exit;
}

// ============================================================
// AKSI 3: hapus notifikasi yang sudah dibaca
// ============================================================
if (isset($_GET['hapus_dibaca'])) {
    $stmt = $koneksi->prepare('DELETE FROM notifikasi WHERE user_id = ? AND dibaca = 1');
    $stmt->bind_param('i', $id_pengguna);
    $stmt->execute();
    $jumlah_dihapus = $stmt->affected_rows;
    $stmt->close();

    set_flash('success', $jumlah_dihapus > 0
        ? "$jumlah_dihapus notifikasi lama dihapus."
        : 'Tidak ada notifikasi lama yang perlu dihapus.');
    header('Location: ' . BASE_URL . '/notifikasi.php');
    exit;
}

$jumlah_belum_dibaca = jumlah_notif_belum_dibaca($koneksi, $id_pengguna);

// ============================================================
// PAGINATION: 5 notifikasi per halaman
// ============================================================
$per_halaman = 5;
$halaman = max(1, (int)($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare('SELECT COUNT(*) AS n FROM notifikasi WHERE user_id = ?');
$stmt->bind_param('i', $id_pengguna);
$stmt->execute();
$total_notifikasi = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();

$total_halaman = max(1, (int)ceil($total_notifikasi / $per_halaman));
if ($halaman > $total_halaman) $halaman = $total_halaman;
$offset = ($halaman - 1) * $per_halaman;

$daftar_notifikasi = ambil_notifikasi($koneksi, $id_pengguna, $per_halaman, $offset);

$PAGE_TITLE = 'Notifikasi Saya';
require __DIR__ . '/includes/header.php';
?>

<!-- Kepala halaman: jumlah notifikasi baru + tombol aksi massal. -->
<div class="page-head">
    <div>
        <h1>Notifikasi Saya <?= $jumlah_belum_dibaca > 0
            ? '<span class="badge badge-warning">' . $jumlah_belum_dibaca . ' baru</span>'
            : '' ?></h1>
        <p>Kabar terbaru soal laporanmu — tanggapan petugas &amp; perubahan status.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if ($jumlah_belum_dibaca > 0): ?>
            <a href="<?= BASE_URL ?>/notifikasi.php?baca_semua=1" class="btn btn-outline btn-sm"><?= icon('check-circle', 15) ?> Tandai Semua Dibaca</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/notifikasi.php?hapus_dibaca=1" class="btn btn-outline btn-sm" onclick="return confirm('Hapus semua notifikasi yang sudah dibaca?')"><?= icon('trash', 15) ?> Bersihkan yang Lama</a>
    </div>
</div>

<?php if (!$daftar_notifikasi): ?>
    <!-- Belum ada notifikasi sama sekali. -->
    <div class="card empty-state">
        <span><?= icon('bell', 40) ?></span>
        <p><strong>Belum ada notifikasi.</strong><br>Kalau laporanmu ditanggapi admin, kabarnya muncul di sini.</p>
        <?php if (!is_staff()): ?>
            <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary btn-sm">Buat Laporan</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <!-- Daftar notifikasi. Yang belum dibaca diberi class "unread". -->
    <div class="notif-list">
        <?php foreach ($daftar_notifikasi as $notifikasi_item): ?>
            <a href="<?= BASE_URL ?>/notifikasi.php?baca=<?= (int)$notifikasi_item['id'] ?>" class="notif-card<?= $notifikasi_item['dibaca'] ? '' : ' unread' ?>">
                <span class="notif-ic"><?= icon('bell', 19) ?></span>
                <span class="notif-text">
                    <strong><?= e($notifikasi_item['judul']) ?></strong>
                    <?php if ($notifikasi_item['isi'] !== '' && $notifikasi_item['isi'] !== null): ?>
                        <small><?= e($notifikasi_item['isi']) ?></small>
                    <?php endif; ?>
                    <small class="meta"><?= date('d M Y, H:i', strtotime($notifikasi_item['dibuat'])) ?> · <?= e(waktu_lalu($notifikasi_item['dibuat'])) ?></small>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($total_halaman > 1): ?>
        <div class="pagination">
            <?php for ($nomor_halaman = 1; $nomor_halaman <= $total_halaman; $nomor_halaman++): ?>
                <a href="<?= BASE_URL ?>/notifikasi.php?hal=<?= $nomor_halaman ?>" class="page-num<?= $nomor_halaman === $halaman ? ' active' : '' ?>"><?= $nomor_halaman ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
