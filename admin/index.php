<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['laporan_id'], $_POST['status'])) {
    csrf_check_or_die();
    $status_baru = $_POST['status'];
    $laporan_id  = (int)$_POST['laporan_id'];
    if (in_array($status_baru, ['Menunggu', 'Diproses', 'Selesai'], true)) {
        $stmt = $koneksi->prepare('UPDATE laporan SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status_baru, $laporan_id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Status diubah menjadi "' . $status_baru . '".');
    }
    header('Location: ' . BASE_URL . '/admin/index.php?' . http_build_query($_GET));
    exit;
}

$stat = $koneksi->query("SELECT COUNT(*) AS total, SUM(status='Menunggu') AS menunggu, SUM(status='Diproses') AS diproses, SUM(status='Selesai') AS selesai FROM laporan")->fetch_assoc();
$total_siswa = $koneksi->query("SELECT COUNT(*) AS n FROM users WHERE role='siswa'")->fetch_assoc()['n'];

$filter = $_GET['status'] ?? '';
$cari   = trim($_GET['q'] ?? '');
$daftar_status = ['Menunggu','Diproses','Selesai'];

// Pagination admin
$page = max(1,(int)($_GET['page']??1));
$per_page = 12;

// Hitung total untuk pagination
$cnt_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE 1=1";
$cnt_params=[]; $cnt_types='';
if (in_array($filter,$daftar_status,true)) { $cnt_sql.=" AND l.status=?"; $cnt_params[]=$filter; $cnt_types.='s'; }
if ($cari!=='') { $cnt_sql.=" AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)"; $like="%$cari%"; $cnt_params[]=$like; $cnt_params[]=$like; $cnt_params[]=$like; $cnt_types.='sss'; }
$cs=$koneksi->prepare($cnt_sql);
if($cnt_params) $cs->bind_param($cnt_types,...$cnt_params);
$cs->execute(); $total_rows=(int)$cs->get_result()->fetch_assoc()['n']; $cs->close();
$total_pages=max(1,(int)ceil($total_rows/$per_page));
if($page>$total_pages) $page=$total_pages;
$offset=($page-1)*$per_page;

$sql = "SELECT l.*, k.nama AS kategori, u.nama AS pelapor, u.nis FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE 1=1";
$params=[]; $types='';
if (in_array($filter,$daftar_status,true)) { $sql.=" AND l.status=?"; $params[]=$filter; $types.='s'; }
if ($cari!=='') { $sql.=" AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)"; $like="%$cari%"; $params[]=$like; $params[]=$like; $params[]=$like; $types.='sss'; }
$sql.=" ORDER BY FIELD(l.status,'Menunggu','Diproses','Selesai'), l.created_at DESC LIMIT ? OFFSET ?";
$params[]=$per_page; $params[]=$offset; $types.='ii';
$stmt=$koneksi->prepare($sql);
if($params) $stmt->bind_param($types,...$params);
$stmt->execute(); $laporan=$stmt->get_result();

function apage($p){ $qs=$_GET; $qs['page']=$p; return '?'.http_build_query($qs); }

$PAGE_TITLE='Panel Admin';
$ACTIVE_MENU='admin';
require __DIR__.'/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('tool',26) ?> Panel Admin</h1>
        <p><?= (int)$total_rows ?> laporan · Kelola & tanggapi aspirasi warga sekolah.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/admin/kategori.php" class="btn btn-outline"><?= icon('sliders',16) ?> Kelola Kategori</a>
        <button class="btn btn-primary" onclick="window.print()"><?= icon('file-text',16) ?> Cetak</button>
    </div>
</div>

<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-total"><span class="stat-icon"><?= icon('file-text',22) ?></span><span class="stat-num"><?= (int)$stat['total'] ?></span><span class="stat-label">Total Laporan</span></div>
    <div class="stat-card stat-menunggu"><span class="stat-icon"><?= icon('clock',22) ?></span><span class="stat-num"><?= (int)$stat['menunggu'] ?></span><span class="stat-label">Menunggu</span></div>
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('refresh-cw',22) ?></span><span class="stat-num"><?= (int)$stat['diproses'] ?></span><span class="stat-label">Diproses</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('users',22) ?></span><span class="stat-num"><?= (int)$total_siswa ?></span><span class="stat-label">Pengguna Siswa</span></div>
</div>

<div class="card">
    <div class="card-head wrap">
        <div class="filter-tabs">
            <a href="?<?= http_build_query(array_merge($_GET,['status'=>'','page'=>1])) ?>" class="tab <?= $filter===''?'active':'' ?>">Semua (<?= (int)$total_rows ?>)</a>
            <?php foreach($daftar_status as $s): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['status'=>$s,'page'=>1])) ?>" class="tab <?= $filter===$s?'active':'' ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="GET" class="search-form">
            <?php if($filter): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari judul / tiket / nama..." value="<?= e($cari) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search',15) ?> Cari</button>
            <?php if($cari!==''): ?><a href="?<?= $filter? 'status='.urlencode($filter):'' ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <?php if($laporan->num_rows===0): ?>
        <div class="empty-state"><span><?= icon('inbox',44) ?></span><p>Belum ada laporan yang cocok.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Tiket</th><th>Judul</th><th>Pelapor</th><th>Kategori</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while($row=$laporan->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($row['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td><strong><?= e(mb_strimwidth($row['judul'],0,38,'…')) ?></strong></td>
                        <td><?= e($row['pelapor']) ?><br><small class="meta"><?= e($row['nis']) ?></small></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= date('d M Y',strtotime($row['created_at'])) ?></td>
                        <td><?= badge_status($row['status']) ?></td>
                        <td class="aksi-cell">
                            <form method="POST" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="laporan_id" value="<?= (int)$row['id'] ?>">
                                <select name="status" onchange="this.form.submit()" title="Ubah status cepat">
                                    <?php foreach($daftar_status as $s): ?><option value="<?= $s ?>" <?= $row['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
                                </select>
                            </form>
                            <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/detail.php?id=<?= (int)$row['id'] ?>">Tanggapi</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if($total_pages>1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(apage(max(1,$page-1))) ?>" <?= $page<=1?'style="pointer-events:none;opacity:.5"':'' ?>>‹ Sebelumnya</a>
            <?php for($p=max(1,$page-2);$p<=min($total_pages,$page+2);$p++): ?><a href="<?= e(apage($p)) ?>" class="page-num <?= $p===$page?'active':'' ?>"><?= $p ?></a><?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(apage(min($total_pages,$page+1))) ?>" <?= $page>=$total_pages?'style="pointer-events:none;opacity:.5"':'' ?>>Selanjutnya ›</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__.'/../includes/footer.php'; ?>
