<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();

$id  = (int)($_GET['id'] ?? 0);
$uid = (int)$_SESSION['user_id'];

$stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE l.id=?");
$stmt->bind_param('i',$id); $stmt->execute(); $laporan=$stmt->get_result()->fetch_assoc(); $stmt->close();
if(!$laporan || ($laporan['user_id']!=$uid && $_SESSION['role']!=='admin')){ set_flash('error','Laporan tidak ditemukan.'); header('Location: '.BASE_URL.'/riwayat.php'); exit; }
$stmt=$koneksi->prepare("SELECT t.*, u.nama AS nama_admin FROM tanggapan t JOIN users u ON u.id=t.admin_id WHERE t.laporan_id=? ORDER BY t.created_at ASC");
$stmt->bind_param('i',$id); $stmt->execute(); $tanggapan=$stmt->get_result();

$PAGE_TITLE='Detail Laporan '.$laporan['no_tiket'];
require __DIR__.'/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Detail Laporan</h1>
        <p>Tiket: <code class="ticket-inline" id="tiket-detail"><?= e($laporan['no_tiket']) ?></code> <button class="btn btn-sm btn-outline" onclick="salinTiket('tiket-detail')" style="margin-left:6px">Salin</button> · <?= e(waktu_lalu($laporan['created_at'])) ?></p>
    </div>
    <a href="<?= BASE_URL ?>/riwayat.php" class="btn btn-outline"><?= icon('arrow-left',16) ?> Kembali</a>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="detail-header"><span class="chip"><?= e($laporan['kategori']) ?></span><?= badge_status($laporan['status']) ?></div>
        <h2><?= e($laporan['judul']) ?></h2>
        <p class="meta">Oleh <?= e($laporan['pelapor']) ?> · <?= date('d M Y, H:i',strtotime($laporan['created_at'])) ?></p>
        <div class="detail-body"><?= nl2br(e($laporan['isi'])) ?></div>
        <?php if($laporan['foto']): ?>
            <p class="meta"><strong>Foto bukti:</strong> <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank" class="link">Buka ukuran penuh</a></p>
            <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank"><img src="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" alt="Foto bukti" class="foto-bukti" loading="lazy"></a>
        <?php endif; ?>
        <div class="progress-status">
            <?php $urutan=['Menunggu','Diproses','Selesai']; $aktif=array_search($laporan['status'],$urutan,true); foreach($urutan as $i=>$s): ?>
                <div class="progress-step <?= $i<=$aktif?'done':'' ?>"><span class="dot"></span><span><?= e($s) ?></span></div>
            <?php endforeach; ?>
        </div>
        <p class="meta" style="margin-top:12px;text-align:center">Status diperbarui oleh admin sekolah.</p>
    </div>

    <div class="card">
        <h2><?= icon('message-circle',20) ?> Tanggapan Sekolah (<?= $tanggapan->num_rows ?>)</h2>
        <?php if($tanggapan->num_rows===0): ?>
            <div class="empty-state"><span><?= icon('clock',44) ?></span><p>Belum ada tanggapan. Biasanya dibalas dalam 1–3 hari kerja.</p><p class="meta">Tip: pastikan notifikasi email aktif di profil.</p></div>
        <?php else: ?>
            <div class="chat-list">
                <?php while($t=$tanggapan->fetch_assoc()): ?>
                    <div class="chat-item"><div class="chat-head"><strong><?= e($t['nama_admin']) ?></strong><span class="badge badge-info">Admin</span></div><p><?= nl2br(e($t['isi'])) ?></p><small class="meta"><?= date('d M Y, H:i',strtotime($t['created_at'])) ?> · <?= e(waktu_lalu($t['created_at'])) ?></small></div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__.'/includes/footer.php'; ?>
