<?php
require __DIR__ . '/config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE l.id=?");
$stmt->bind_param('i',$id); $stmt->execute(); $laporan=$stmt->get_result()->fetch_assoc(); $stmt->close();
if(!$laporan){ set_flash('error','Laporan tidak ditemukan.'); header('Location: '.BASE_URL.'/riwayat_publik.php'); exit; }

$stmt=$koneksi->prepare("SELECT t.*, u.nama AS nama_admin, u.role AS role_admin FROM tanggapan t JOIN users u ON u.id=t.admin_id WHERE t.laporan_id=? ORDER BY t.created_at ASC");
$stmt->bind_param('i',$id); $stmt->execute(); $tanggapan=$stmt->get_result();

$nama_pelapor = ((int)$laporan['anonim'] === 1) ? 'Anonim' : $laporan['pelapor'];

$PAGE_TITLE='Detail Laporan';
$ACTIVE_MENU='publik';
require __DIR__.'/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Detail Laporan</h1>
        <p>Dilaporkan <?= e(waktu_lalu($laporan['created_at'])) ?> · oleh <strong><?= e($nama_pelapor) ?></strong></p>
    </div>
    <a href="<?= BASE_URL ?>/riwayat_publik.php" class="btn btn-outline"><?= icon('arrow-left',16) ?> Kembali</a>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="detail-header">
            <span class="chip"><?= e($laporan['kategori']) ?></span>
            <?= badge_jenis($laporan['jenis']) ?>
            <?= badge_status($laporan['status']) ?>
            <?= badge_anonim($laporan['anonim']) ?>
        </div>
        <h2><?= e($laporan['judul']) ?></h2>
        <p class="meta">Oleh <strong><?= e($nama_pelapor) ?></strong> · <?= date('d M Y, H:i',strtotime($laporan['created_at'])) ?> · Tiket <code class="ticket-inline"><?= e($laporan['no_tiket']) ?></code></p>
        <div class="detail-body"><?= nl2br(e($laporan['isi'])) ?></div>
        <?php if($laporan['foto']): ?>
            <p class="meta"><strong>Foto bukti:</strong> <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank" class="link">Buka ukuran penuh</a></p>
            <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank"><img src="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" alt="Foto bukti" class="foto-bukti" loading="lazy"></a>
        <?php endif; ?>

        <?php if ($laporan['status'] === 'Ditolak' && !empty($laporan['alasan_tolak'])): ?>
            <div class="alert alert-error" style="margin-top:16px">
                <?= icon('alert-triangle') ?>
                <strong>Laporan ditolak.</strong><br><?= nl2br(e($laporan['alasan_tolak'])) ?>
            </div>
        <?php endif; ?>

        <?= progress_status_html($laporan['status'], waktu_tahap_laporan($koneksi, (int)$laporan['id'], $laporan['created_at'])) ?>
        <p class="meta" style="margin-top:12px;text-align:center">Status diperbarui oleh petugas sekolah.</p>
    </div>

    <div class="card">
        <h2><?= icon('message-circle',20) ?> Tanggapan Sekolah (<?= $tanggapan->num_rows ?>)</h2>
        <?php if($tanggapan->num_rows===0): ?>
            <div class="empty-state"><span><?= icon('clock',44) ?></span><p>Belum ada tanggapan. Biasanya dibalas dalam 1–3 hari kerja.</p></div>
        <?php else: ?>
            <div class="chat-list">
                <?php while($t=$tanggapan->fetch_assoc()): ?>
                    <div class="chat-item">
                        <div class="chat-head">
                            <strong><?= e($t['nama_admin']) ?></strong>
                            <span class="badge badge-info"><?= e(label_role($t['role_admin'])) ?></span>
                        </div>
                        <p><?= nl2br(e($t['isi'])) ?></p>
                        <small class="meta"><?= date('d M Y, H:i',strtotime($t['created_at'])) ?> · <?= e(waktu_lalu($t['created_at'])) ?></small>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__.'/includes/footer.php'; ?>
