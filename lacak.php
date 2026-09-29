<?php
require __DIR__ . '/config/koneksi.php';

$hasil  = null;
$dicari = false;
$tiket  = trim($_GET['tiket'] ?? $_POST['tiket'] ?? '');

if ($tiket !== '') {
    $dicari = true;
    $stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor
        FROM laporan l
        JOIN kategori k ON k.id = l.kategori_id
        JOIN users u ON u.id = l.user_id
        WHERE l.no_tiket = ?");
    $stmt->bind_param('s', $tiket);
    $stmt->execute();
    $hasil = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$PAGE_TITLE  = 'Lacak Tiket';
$ACTIVE_MENU = 'lacak';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head center">
    <div>
        <h1><?= icon('search', 26) ?> Lacak Status Laporan</h1>
        <p>Masukkan nomor tiket yang Anda terima setelah mengirim laporan.</p>
    </div>
</div>

<div class="card form-card track-card">
    <form method="GET" class="track-form">
        <input type="text" name="tiket" required placeholder="Contoh: TKT-260924-5832"
               value="<?= e($tiket) ?>" class="track-input">
        <button type="submit" class="btn btn-primary">Lacak</button>
    </form>
</div>

<?php if ($dicari): ?>
    <?php if ($hasil): ?>
        <div class="card track-result">
            <div class="detail-header">
                <span class="chip"><?= e($hasil['kategori']) ?></span>
                <?= badge_status($hasil['status']) ?>
            </div>
            <h2><?= e($hasil['judul']) ?></h2>
            <p class="meta">
                Tiket <code class="ticket-inline"><?= e($hasil['no_tiket']) ?></code>
                · Dikirim <?= date('d M Y, H:i', strtotime($hasil['created_at'])) ?>
            </p>

            <div class="progress-status">
                <?php
                $urutan = ['Menunggu', 'Diproses', 'Selesai'];
                $aktif  = array_search($hasil['status'], $urutan, true);
                foreach ($urutan as $i => $s):
                ?>
                    <div class="progress-step <?= $i <= $aktif ? 'done' : '' ?>">
                        <span class="dot"></span>
                        <span><?= e($s) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php
            // Tampilkan tanggapan admin terakhir (jika ada)
            $stmt = $koneksi->prepare("SELECT isi, created_at FROM tanggapan WHERE laporan_id = ? ORDER BY created_at DESC LIMIT 1");
            $stmt->bind_param('i', $hasil['id']);
            $stmt->execute();
            $last = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($last):
            ?>
                <div class="track-reply">
                    <strong><?= icon('message-circle', 16) ?> Tanggapan terakhir sekolah:</strong>
                    <p><?= nl2br(e($last['isi'])) ?></p>
                    <small class="meta"><?= date('d M Y, H:i', strtotime($last['created_at'])) ?></small>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="empty-state">
                <span><?= icon('help-circle', 44) ?></span>
                <p>Nomor tiket <code><?= e($tiket) ?></code> tidak ditemukan. Periksa kembali penulisannya.</p>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
