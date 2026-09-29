<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();

$uid = (int)$_SESSION['user_id'];

$stmt = $koneksi->prepare("SELECT COUNT(*) AS total, SUM(status='Menunggu') AS menunggu, SUM(status='Diproses') AS diproses, SUM(status='Selesai') AS selesai FROM laporan WHERE user_id=?");
$stmt->bind_param('i',$uid); $stmt->execute(); $stat=$stmt->get_result()->fetch_assoc(); $stmt->close();

$stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori FROM laporan l JOIN kategori k ON k.id=l.kategori_id WHERE l.user_id=? ORDER BY l.created_at DESC LIMIT 5");
$stmt->bind_param('i',$uid); $stmt->execute(); $terbaru=$stmt->get_result();

$PAGE_TITLE='Dashboard';
$ACTIVE_MENU='dashboard';
require __DIR__.'/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Halo, <strong><?= e($_SESSION['nama']) ?></strong> — ringkasan laporanmu. <span class="meta">Update: <?= date('d M Y, H:i') ?></span></p>
    </div>
    <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary"><?= icon('plus') ?> Buat Laporan Baru</a>
</div>

<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-total"><span class="stat-icon"><?= icon('file-text',22) ?></span><span class="stat-num"><?= (int)$stat['total'] ?></span><span class="stat-label">Total Laporan</span></div>
    <div class="stat-card stat-menunggu"><span class="stat-icon"><?= icon('clock',22) ?></span><span class="stat-num"><?= (int)$stat['menunggu'] ?></span><span class="stat-label">Menunggu</span></div>
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('refresh-cw',22) ?></span><span class="stat-num"><?= (int)$stat['diproses'] ?></span><span class="stat-label">Diproses</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('check-circle',22) ?></span><span class="stat-num"><?= (int)$stat['selesai'] ?></span><span class="stat-label">Selesai</span></div>
</div>

<?php
$total=(int)$stat['total'];
$pct = $total>0 ? round(((int)$stat['selesai']/$total)*100) : 0;
?>
<div class="card" style="padding:16px 20px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <strong>Progres penyelesaian</strong><span class="badge badge-success"><?= $pct ?>% selesai</span>
    </div>
    <div style="height:10px;background:var(--line);border-radius:999px;overflow:hidden;margin-top:10px"><div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,#16a34a,#4ade80);border-radius:999px;transition:width .6s"></div></div>
    <p class="meta" style="margin-top:8px"><?= (int)$stat['selesai'] ?> dari <?= $total ?> laporanmu sudah selesai ditangani.</p>
</div>

<div class="card">
    <div class="card-head"><h2>Laporan Terbaru Anda</h2><a href="<?= BASE_URL ?>/riwayat.php" class="link">Lihat semua <?= icon('arrow-right',14) ?></a></div>
    <?php if($terbaru->num_rows===0): ?>
        <div class="empty-state"><span><?= icon('inbox',44) ?></span><p>Belum ada laporan. Mulai dari keluhan kecil — itu berarti peduli.</p><a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary">Buat Laporan Pertama</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Tiket</th><th>Judul</th><th>Kategori</th><th>Waktu</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php while($row=$terbaru->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($row['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td><?= e(mb_strimwidth($row['judul'],0,40,'…')) ?></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= date('d M Y',strtotime($row['created_at'])) ?></td>
                        <td><?= badge_status($row['status']) ?></td>
                        <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/detail_laporan.php?id=<?= (int)$row['id'] ?>">Detail</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__.'/includes/footer.php'; ?>
