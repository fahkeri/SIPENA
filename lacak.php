<?php
/* ============================================================
   FILE: lacak.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Halaman "Lacak Tiket": pengunjung memasukkan nomor tiket
   (mis. TKT-260924-5832) untuk melihat status laporan TANPA login.

   ALUR
   1. Ambil nomor tiket dari URL/form, jadikan huruf besar, hapus spasi.
   2. Kalau format salah -> tampilkan pesan format.
   3. Kalau format benar -> cari laporan berdasarkan no_tiket.
   4. Tampilkan status, progress, dan tanggapan terakhir.

   VARIABEL PENTING
   $tiket            : nomor tiket yang dicari
   $sedang_mencari   : true kalau pengguna sudah menekan Lacak
   $data_tiket      : data laporan, 'format_salah', atau null (tidak ketemu)
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

$data_tiket = null;
$sedang_mencari = false;

// Ambil nomor tiket, jadikan huruf besar, lalu hilangkan spasi.
$tiket = strtoupper(trim($_GET['tiket'] ?? $_POST['tiket'] ?? ''));
$tiket = preg_replace('/\s+/', '', $tiket);

if ($tiket !== '') {
    $sedang_mencari = true;

    // Validasi format dasar: TKT-6 angka-4 angka.
    if (!preg_match('/^TKT-\d{6}-\d{4}$/', $tiket)) {
        $data_tiket = 'format_salah';
    } else {
        // Cari laporan + nama kategori + nama pelapor.
        $stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE l.no_tiket=?");
        $stmt->bind_param('s', $tiket);
        $stmt->execute();
        $data_tiket = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$PAGE_TITLE = 'Lacak Tiket';
$ACTIVE_MENU = 'lacak';
require __DIR__ . '/includes/header.php';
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

<?php if ($sedang_mencari): ?>
    <?php if ($data_tiket === 'format_salah'): ?>
        <!-- Format tiket tidak sesuai pola TKT-YYMMDD-XXXX. -->
        <div class="card"><div class="alert alert-error"><?= icon('alert-triangle') ?> Format tiket salah. Harus seperti <code>TKT-260924-5832</code> (TKT-tanggal-4 angka).</div></div>
    <?php elseif ($data_tiket): ?>
        <!-- Tiket ditemukan: tampilkan ringkasan + progress + tanggapan. -->
        <div class="card track-result">
            <div class="detail-header">
                <span class="chip"><?= e($data_tiket['kategori']) ?></span>
                <?= badge_jenis($data_tiket['jenis']) ?>
                <?= badge_status($data_tiket['status']) ?>
                <?= badge_anonim($data_tiket['anonim']) ?>
            </div>
            <h2><?= e($data_tiket['judul']) ?></h2>
            <p class="meta">Tiket <code class="ticket-inline"><?= e($data_tiket['no_tiket']) ?></code> · Dikirim <?= date('d M Y, H:i',strtotime($data_tiket['created_at'])) ?> · <?= e(waktu_lalu($data_tiket['created_at'])) ?></p>
            <?php if ($data_tiket['status'] === 'Ditolak' && !empty($data_tiket['alasan_tolak'])): ?>
                <div class="alert alert-error" style="margin-top:12px">
                    <?= icon('alert-triangle') ?>
                    <strong>Laporan ditolak.</strong><br><?= nl2br(e($data_tiket['alasan_tolak'])) ?>
                </div>
            <?php endif; ?>
            <?= progress_status_html($data_tiket['status'], waktu_tahap_laporan($koneksi, (int)$data_tiket['id'], $data_tiket['created_at'])) ?>
            <div style="background:var(--bg);border-radius:12px;padding:14px;margin-top:16px;font-size:.92rem"><?= nl2br(e(mb_strimwidth($data_tiket['isi'],0,300,'…'))) ?></div>
            <?php
            // Ambil tanggapan terbaru dari petugas untuk laporan ini.
            $stmt=$koneksi->prepare("SELECT isi, created_at FROM tanggapan WHERE laporan_id=? ORDER BY created_at DESC LIMIT 1");
            $stmt->bind_param('i',$data_tiket['id']); $stmt->execute(); $tanggapan_terakhir=$stmt->get_result()->fetch_assoc(); $stmt->close();
            if($tanggapan_terakhir): ?>
                <div class="track-reply"><strong><?= icon('message-circle',16) ?> Tanggapan terakhir sekolah:</strong><p><?= nl2br(e($tanggapan_terakhir['isi'])) ?></p><small class="meta"><?= date('d M Y, H:i',strtotime($tanggapan_terakhir['created_at'])) ?> · <?= e(waktu_lalu($tanggapan_terakhir['created_at'])) ?></small></div>
            <?php else: ?><p class="meta" style="margin-top:14px">Belum ada tanggapan — cek lagi berkala.</p><?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Format benar, tapi nomor tiket tidak ada di database. -->
        <div class="card"><div class="empty-state"><span><?= icon('help-circle',44) ?></span><p>Nomor tiket <code><?= e($tiket) ?></code> tidak ditemukan.</p><p class="meta">Periksa huruf besar/kecil & tanda hubung. Contoh valid: <code>TKT-260924-6262</code></p></div></div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__.'/includes/footer.php'; ?>
