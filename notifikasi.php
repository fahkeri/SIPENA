<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
$uid = (int)$_SESSION['user_id'];
pastikan_tabel_notifikasi($koneksi);

// Aksi: buka 1 notifikasi (tandai dibaca, lalu lanjut ke halaman tujuan)
if (isset($_GET['baca'])) {
    $id = (int)$_GET['baca'];
    $stmt = $koneksi->prepare('SELECT link FROM notifikasi WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id, $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        tandai_notif_dibaca($koneksi, $uid, $id);
        $tujuan = trim((string)($row['link'] ?? ''));
        // Cegah open redirect: hanya boleh path internal
        if ($tujuan === '' || $tujuan[0] !== '/') $tujuan = BASE_URL . '/notifikasi.php';
        header('Location: ' . $tujuan);
        exit;
    }
    set_flash('error', 'Notifikasi tidak ditemukan.');
    header('Location: ' . BASE_URL . '/notifikasi.php');
    exit;
}

// Aksi: tandai semua dibaca
if (isset($_GET['baca_semua'])) {
    tandai_notif_dibaca($koneksi, $uid);
    set_flash('success', 'Semua notifikasi ditandai sudah dibaca.');
    header('Location: ' . BASE_URL . '/notifikasi.php');
    exit;
}

// Aksi: hapus yang sudah dibaca (bersih-bersih)
if (isset($_GET['hapus_dibaca'])) {
    $stmt = $koneksi->prepare('DELETE FROM notifikasi WHERE user_id = ? AND dibaca = 1');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $n = $stmt->affected_rows;
    $stmt->close();
    set_flash('success', $n > 0 ? "$n notifikasi lama dihapus." : 'Tidak ada notifikasi lama yang perlu dihapus.');
    header('Location: ' . BASE_URL . '/notifikasi.php');
    exit;
}

$unread = jumlah_notif_belum_dibaca($koneksi, $uid);

// Pagination: 10 per halaman
$per_hal = 10;
$hal = max(1, (int)($_GET['hal'] ?? 1));
$stmt = $koneksi->prepare('SELECT COUNT(*) AS n FROM notifikasi WHERE user_id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_hal = max(1, (int)ceil($total / $per_hal));
if ($hal > $total_hal) $hal = $total_hal;
$offset = ($hal - 1) * $per_hal;
$daftar = ambil_notifikasi($koneksi, $uid, $per_hal, $offset);

$PAGE_TITLE = 'Notifikasi Saya';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Notifikasi Saya <?= $unread > 0 ? '<span class="badge badge-warning">' . $unread . ' baru</span>' : '' ?></h1>
        <p>Kabar terbaru soal laporanmu — tanggapan admin & perubahan status.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if ($unread > 0): ?>
            <a href="<?= BASE_URL ?>/notifikasi.php?baca_semua=1" class="btn btn-outline btn-sm"><?= icon('check-circle', 15) ?> Tandai Semua Dibaca</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/notifikasi.php?hapus_dibaca=1" class="btn btn-outline btn-sm" onclick="return confirm('Hapus semua notifikasi yang sudah dibaca?')"><?= icon('trash', 15) ?> Bersihkan yang Lama</a>
    </div>
</div>

<?php if (!$daftar): ?>
    <div class="card empty-state">
        <span><?= icon('bell', 40) ?></span>
        <p><strong>Belum ada notifikasi.</strong><br>Kalau laporanmu ditanggapi admin, kabarnya muncul di sini.</p>
        <?php if (($_SESSION['role'] ?? '') !== 'admin'): ?>
            <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary btn-sm">Buat Laporan</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="notif-list">
        <?php foreach ($daftar as $n): ?>
            <a href="<?= BASE_URL ?>/notifikasi.php?baca=<?= (int)$n['id'] ?>" class="notif-card<?= $n['dibaca'] ? '' : ' unread' ?>">
                <span class="notif-ic"><?= icon('bell', 19) ?></span>
                <span class="notif-text">
                    <strong><?= e($n['judul']) ?></strong>
                    <?php if ($n['isi'] !== '' && $n['isi'] !== null): ?>
                        <small><?= e($n['isi']) ?></small>
                    <?php endif; ?>
                    <small class="meta"><?= date('d M Y, H:i', strtotime($n['dibuat'])) ?> · <?= e(waktu_lalu($n['dibuat'])) ?></small>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($total_hal > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_hal; $i++): ?>
                <a href="<?= BASE_URL ?>/notifikasi.php?hal=<?= $i ?>" class="page-num<?= $i === $hal ? ' active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
