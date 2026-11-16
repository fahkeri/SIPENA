<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

// Staf punya halaman detail sendiri (dengan aksi validasi/proses)
if (is_staff()) {
    header('Location: ' . BASE_URL . '/admin/detail.php?id=' . (int)($_GET['id'] ?? 0));
    exit;
}

$id  = (int)($_GET['id'] ?? 0);
$uid = (int)$_SESSION['user_id'];

$stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE l.id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$laporan = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Hanya pemilik laporan yang boleh membuka halaman ini
if (!$laporan || (int)$laporan['user_id'] !== $uid) {
    set_flash('error', 'Laporan tidak ditemukan atau bukan milikmu.');
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$is_owner = true;

// Pemilik boleh ubah status anonim kapan saja (selama belum Ditolak)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    if (!isset($_POST['anonim'])) {
        // Jangan diam-diam tidak melakukan apa-apa kalau nilainya tidak terkirim.
        set_flash('error', 'Pengaturan identitas tidak terkirim. Coba klik tombolnya lagi.');
    } elseif ($laporan['status'] === 'Ditolak') {
        set_flash('error', 'Laporan yang sudah ditolak tidak bisa diubah lagi.');
    } else {
        $anonim_baru = ((int)$_POST['anonim'] === 1) ? 1 : 0;
        $u = $koneksi->prepare('UPDATE laporan SET anonim = ? WHERE id = ? AND user_id = ?');
        $u->bind_param('iii', $anonim_baru, $id, $uid);
        $u->execute();
        $u->close();
        set_flash('success', $anonim_baru === 1
            ? 'Laporan kini anonim — namamu tidak ditampilkan di Riwayat Laporan.'
            : 'Laporan kini menampilkan namamu di Riwayat Laporan.');
    }
    header('Location: ' . BASE_URL . '/detail_laporan.php?id=' . $id);
    exit;
}

$stmt = $koneksi->prepare("SELECT t.*, u.nama AS nama_admin, u.role AS role_admin FROM tanggapan t JOIN users u ON u.id=t.admin_id WHERE t.laporan_id=? ORDER BY t.created_at ASC");
$stmt->bind_param('i', $id);
$stmt->execute();
$tanggapan = $stmt->get_result();

$PAGE_TITLE = 'Detail Laporan ' . $laporan['no_tiket'];
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Detail Laporan</h1>
        <p>Tiket: <code class="ticket-inline" id="tiket-detail"><?= e($laporan['no_tiket']) ?></code>
            <button type="button" class="btn btn-sm btn-outline" onclick="salinTiket('tiket-detail')" style="margin-left:6px"><?= icon('file-text', 13) ?> Salin</button>
            · <?= e(waktu_lalu($laporan['created_at'])) ?></p>
    </div>
    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="detail-header">
            <span class="chip"><?= e($laporan['kategori']) ?></span>
            <?= badge_jenis($laporan['jenis']) ?>
            <?= badge_status($laporan['status']) ?>
            <?= badge_anonim($laporan['anonim']) ?>
        </div>

        <?php if ($laporan['status'] !== 'Ditolak'): ?>
            <form method="POST" class="inline-form" style="margin-bottom:12px"
                  onsubmit="return confirm('Ubah pengaturan identitas laporan ini?')">
                <?= csrf_field() ?>
                <span class="meta">Identitas:</span>
                <button type="submit" name="anonim" value="0" class="btn btn-sm <?= (int)$laporan['anonim'] === 0 ? 'btn-primary' : 'btn-outline' ?>"
                    <?= (int)$laporan['anonim'] === 0 ? 'disabled style="opacity:.55;cursor:default"' : '' ?>><?= icon('eye', 13) ?> Tampilkan Nama</button>
                <button type="submit" name="anonim" value="1" class="btn btn-sm <?= (int)$laporan['anonim'] === 1 ? 'btn-primary' : 'btn-outline' ?>"
                    <?= (int)$laporan['anonim'] === 1 ? 'disabled style="opacity:.55;cursor:default"' : '' ?>><?= icon('eye-off', 13) ?> Anonim</button>
            </form>
        <?php endif; ?>

        <p class="detail-kicker"><?= $laporan['jenis'] === 'Pengaduan' ? 'Lokasi / Judul' : 'Judul' ?></p>
        <h2><?= e($laporan['judul']) ?></h2>
        <p class="meta">
            Oleh <strong><?= (int)$laporan['anonim'] === 1 ? 'Anonim' : e($laporan['pelapor']) ?></strong>
            · <?= date('d M Y, H:i', strtotime($laporan['created_at'])) ?>
        </p>
        <div class="detail-body"><?= nl2br(e($laporan['isi'])) ?></div>

        <?php if ($laporan['foto']): ?>
            <p class="meta"><strong>Foto bukti:</strong> <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank" class="link">Buka ukuran penuh</a></p>
            <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank"><img src="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" alt="Foto bukti" class="foto-bukti" loading="lazy"></a>
        <?php endif; ?>

        <?php if ($laporan['status'] === 'Ditolak' && !empty($laporan['alasan_tolak'])): ?>
            <div class="alert alert-error" style="margin-top:16px">
                <?= icon('alert-triangle') ?>
                <strong>Laporan ditolak oleh Petugas Validasi.</strong><br><?= nl2br(e($laporan['alasan_tolak'])) ?>
            </div>
        <?php endif; ?>

        <?= progress_status_html($laporan['status'], waktu_tahap_laporan($koneksi, (int)$laporan['id'], $laporan['created_at'])) ?>
        <p class="meta" style="margin-top:12px;text-align:center">
            Alur: validasi petugas &rarr; diproses petugas &rarr; dikonfirmasi admin.
        </p>
    </div>

    <div class="card">
        <h2><?= icon('message-circle', 20) ?> Tanggapan Sekolah (<?= $tanggapan->num_rows ?>)</h2>
        <?php if ($tanggapan->num_rows === 0): ?>
            <div class="empty-state">
                <span><?= icon('clock', 44) ?></span>
                <p>Belum ada tanggapan. Biasanya dibalas dalam 1&ndash;3 hari kerja.</p>
                <p class="meta">Pantau notifikasi di pojok kanan atas untuk update terbaru.</p>
            </div>
        <?php else: ?>
            <div class="chat-list">
                <?php while ($t = $tanggapan->fetch_assoc()): ?>
                    <div class="chat-item">
                        <div class="chat-head">
                            <strong><?= e($t['nama_admin']) ?></strong>
                            <span class="badge badge-info"><?= e(label_role($t['role_admin'])) ?></span>
                        </div>
                        <p><?= nl2br(e($t['isi'])) ?></p>
                        <small class="meta"><?= date('d M Y, H:i', strtotime($t['created_at'])) ?> · <?= e(waktu_lalu($t['created_at'])) ?></small>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
