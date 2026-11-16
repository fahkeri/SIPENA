<?php
require __DIR__ . '/config/koneksi.php';

$hasil=null; $dicari=false;
$tiket = strtoupper(trim($_GET['tiket'] ?? $_POST['tiket'] ?? ''));
// normalisasi: hapus spasi ganda
$tiket = preg_replace('/\s+/', '', $tiket);
if($tiket!==''){
    $dicari=true;
    // validasi format dasar
    if(!preg_match('/^TKT-\d{6}-\d{4}$/', $tiket)){
        $hasil = 'format_salah';
    } else {
        $stmt=$koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE l.no_tiket=?");
        $stmt->bind_param('s',$tiket); $stmt->execute(); $hasil=$stmt->get_result()->fetch_assoc(); $stmt->close();
        if(!$hasil) $hasil = null;
    }
}
$PAGE_TITLE='Lacak Tiket';
$ACTIVE_MENU='lacak';
require __DIR__.'/includes/header.php';
?>

<div class="page-head center">
    <div>
        <h1><?= icon('search',26) ?> Lacak Status Laporan</h1>
        <p>Masukkan nomor tiket — bisa dicek tanpa login. Format: <code>TKT-260924-5832</code></p>
    </div>
</div>

<div class="card form-card track-card">
    <form method="GET" class="track-form" id="form-lacak">
        <input type="text" name="tiket" required placeholder="Contoh: TKT-260924-5832" value="<?= e($tiket) ?>" class="track-input" pattern="TKT-[0-9]{6}-[0-9]{4}" title="Format TKT-YYMMDD-XXXX" style="text-transform:uppercase" oninput="this.value=this.value.toUpperCase()">
        <button type="submit" class="btn btn-primary">Lacak</button>
    </form>
    <p class="meta" style="margin-top:10px;text-align:center">Tiket ada di halaman sukses setelah kamu mengirim laporan. <a href="<?= BASE_URL ?>/buat_laporan.php">Buat laporan</a> dulu jika belum punya.</p>
</div>

<?php if($dicari): ?>
    <?php if($hasil==='format_salah'): ?>
        <div class="card"><div class="alert alert-error"><?= icon('alert-triangle') ?> Format tiket salah. Harus seperti <code>TKT-260924-5832</code> (TKT-tanggal-4 angka).</div></div>
    <?php elseif($hasil): ?>
        <div class="card track-result">
            <div class="detail-header">
                <span class="chip"><?= e($hasil['kategori']) ?></span>
                <?= badge_jenis($hasil['jenis']) ?>
                <?= badge_status($hasil['status']) ?>
                <?= badge_anonim($hasil['anonim']) ?>
            </div>
            <h2><?= e($hasil['judul']) ?></h2>
            <p class="meta">Tiket <code class="ticket-inline"><?= e($hasil['no_tiket']) ?></code> · Dikirim <?= date('d M Y, H:i',strtotime($hasil['created_at'])) ?> · <?= e(waktu_lalu($hasil['created_at'])) ?></p>
            <?php if ($hasil['status'] === 'Ditolak' && !empty($hasil['alasan_tolak'])): ?>
                <div class="alert alert-error" style="margin-top:12px">
                    <?= icon('alert-triangle') ?>
                    <strong>Laporan ditolak.</strong><br><?= nl2br(e($hasil['alasan_tolak'])) ?>
                </div>
            <?php endif; ?>
            <?= progress_status_html($hasil['status'], waktu_tahap_laporan($koneksi, (int)$hasil['id'], $hasil['created_at'])) ?>
            <div style="background:var(--bg);border-radius:12px;padding:14px;margin-top:16px;font-size:.92rem"><?= nl2br(e(mb_strimwidth($hasil['isi'],0,300,'…'))) ?></div>
            <?php
            $stmt=$koneksi->prepare("SELECT isi, created_at FROM tanggapan WHERE laporan_id=? ORDER BY created_at DESC LIMIT 1");
            $stmt->bind_param('i',$hasil['id']); $stmt->execute(); $last=$stmt->get_result()->fetch_assoc(); $stmt->close();
            if($last): ?>
                <div class="track-reply"><strong><?= icon('message-circle',16) ?> Tanggapan terakhir sekolah:</strong><p><?= nl2br(e($last['isi'])) ?></p><small class="meta"><?= date('d M Y, H:i',strtotime($last['created_at'])) ?> · <?= e(waktu_lalu($last['created_at'])) ?></small></div>
            <?php else: ?><p class="meta" style="margin-top:14px">Belum ada tanggapan — cek lagi berkala.</p><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card"><div class="empty-state"><span><?= icon('help-circle',44) ?></span><p>Nomor tiket <code><?= e($tiket) ?></code> tidak ditemukan.</p><p class="meta">Periksa huruf besar/kecil & tanda hubung. Contoh valid: <code>TKT-260924-6262</code></p></div></div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__.'/includes/footer.php'; ?>
