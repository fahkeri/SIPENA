<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

// Staf punya halaman kerja sendiri (bukan dashboard siswa)
if (is_staff()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$uid = (int)$_SESSION['user_id'];
$filter = $_GET['status'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$daftar_status = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai', 'Ditolak'];
$daftar_jenis  = ['Pengaduan', 'Kritik', 'Saran'];

// Ringkasan laporan pengguna
$stmt = $koneksi->prepare("SELECT COUNT(*) AS total,
    SUM(status='Menunggu Validasi') AS menunggu_validasi,
    SUM(status='Diproses') AS diproses,
    SUM(status='Menunggu Konfirmasi') AS menunggu_konfirmasi,
    SUM(status='Selesai') AS selesai,
    SUM(status='Ditolak') AS ditolak
    FROM laporan WHERE user_id=?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$stat = $stmt->get_result()->fetch_assoc();
$stmt->close();
$stat_total = (int)($stat['total'] ?? 0);
$pct_selesai = $stat_total > 0 ? (int)round(((int)($stat['selesai'] ?? 0) / $stat_total) * 100) : 0;

// Pagination + search
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;
$q = trim($_GET['q'] ?? '');
$offset = ($page - 1) * $per_page;

// Hitung total
$count_sql = "SELECT COUNT(*) AS n FROM laporan l WHERE l.user_id = ?";
$count_params = [$uid]; $count_types = 'i';
if (in_array($filter, $daftar_status, true)) { $count_sql .= " AND l.status = ?"; $count_params[] = $filter; $count_types .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $count_sql .= " AND l.jenis = ?"; $count_params[] = $filter_jenis; $count_types .= 's'; }
if ($q !== '') { $count_sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)"; $count_params[] = "%$q%"; $count_params[] = "%$q%"; $count_types .= 'ss'; }
$stmt = $koneksi->prepare($count_sql);
$stmt->bind_param($count_types, ...$count_params);
$stmt->execute();
$total_rows = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) { $page = $total_pages; $offset = ($page - 1) * $per_page; }

$sql = "SELECT l.*, k.nama AS kategori FROM laporan l
        JOIN kategori k ON k.id = l.kategori_id
        WHERE l.user_id = ?";
$params = [$uid];
$types  = 'i';
if (in_array($filter, $daftar_status, true)) {
    $sql .= " AND l.status = ?";
    $params[] = $filter;
    $types .= 's';
}
if (in_array($filter_jenis, $daftar_jenis, true)) {
    $sql .= " AND l.jenis = ?";
    $params[] = $filter_jenis;
    $types .= 's';
}
if ($q !== '') {
    $sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%";
    $types .= 'ss';
}
$sql .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';

$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$riwayat = $stmt->get_result();

function page_url($p) {
    $qs = $_GET; $qs['page'] = $p;
    return '?' . http_build_query($qs);
}

$PAGE_TITLE  = 'Dashboard';
$ACTIVE_MENU = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Halo, <strong><?= e($_SESSION['nama']) ?></strong> — ringkasan dan seluruh laporanmu ada di sini. <span class="meta">Update: <?= date('d M Y, H:i') ?></span></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary"><?= icon('plus') ?> Buat Laporan</a>
        <a href="<?= BASE_URL ?>/riwayat_publik.php" class="btn btn-outline"><?= icon('eye') ?> Riwayat Laporan</a>
    </div>
</div>

<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-menunggu"><span class="stat-icon"><?= icon('clock', 22) ?></span><span class="stat-num"><?= (int)($stat['menunggu_validasi'] ?? 0) ?></span><span class="stat-label">Menunggu Validasi</span></div>
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('refresh-cw', 22) ?></span><span class="stat-num"><?= (int)($stat['diproses'] ?? 0) ?></span><span class="stat-label">Diproses</span></div>
    <div class="stat-card stat-konfirmasi"><span class="stat-icon"><?= icon('shield', 22) ?></span><span class="stat-num"><?= (int)($stat['menunggu_konfirmasi'] ?? 0) ?></span><span class="stat-label">Menunggu Konfirmasi</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('check-circle', 22) ?></span><span class="stat-num"><?= (int)($stat['selesai'] ?? 0) ?></span><span class="stat-label">Selesai</span></div>
</div>

<div class="card" style="padding:16px 20px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <strong>Progres penyelesaian</strong>
        <span>
            <span class="badge badge-secondary"><?= $stat_total ?> total</span>
            <?php if ((int)($stat['ditolak'] ?? 0) > 0): ?>
                <span class="badge badge-danger"><?= (int)$stat['ditolak'] ?> ditolak</span>
            <?php endif; ?>
            <span class="badge badge-success"><?= $pct_selesai ?>% selesai</span>
        </span>
    </div>
    <div style="height:10px;background:var(--line);border-radius:999px;overflow:hidden;margin-top:10px"><div style="height:100%;width:<?= $pct_selesai ?>%;background:linear-gradient(90deg,#16a34a,#4ade80);border-radius:999px;transition:width .6s"></div></div>
    <p class="meta" style="margin-top:8px"><?= (int)($stat['selesai'] ?? 0) ?> dari <?= $stat_total ?> laporanmu sudah selesai ditangani.</p>
</div>

<div class="card">
    <div class="card-head wrap">
        <form method="GET" class="filter-form" aria-label="Filter laporan">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <label class="filter-field">
                <span>Status</span>
                <select name="status" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <?php foreach ($daftar_status as $s): ?>
                        <option value="<?= e($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="filter-field">
                <span>Jenis</span>
                <select name="jenis" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    <?php foreach ($daftar_jenis as $j): ?>
                        <option value="<?= e($j) ?>" <?= $filter_jenis === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <noscript><button type="submit" class="btn btn-sm btn-outline">Terapkan</button></noscript>
        </form>
        <form method="GET" class="search-form">
            <?php if ($filter): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
            <?php if ($filter_jenis): ?><input type="hidden" name="jenis" value="<?= e($filter_jenis) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari judul / lokasi / tiket..." value="<?= e($q) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search',15) ?> Cari</button>
            <?php if ($q !== ''): ?><a href="?<?= http_build_query(array_filter(['status'=>$filter,'jenis'=>$filter_jenis])) ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <p class="meta" style="margin:-2px 0 14px"><?= (int)$total_rows ?> laporan ditemukan · Halaman <?= $page ?>/<?= $total_pages ?></p>

    <?php if ($riwayat->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('inbox',44) ?></span>
            <?php if ($stat_total === 0): ?>
                <p>Belum ada laporan. Mulai dari keluhan kecil — itu berarti peduli.</p>
                <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary">Buat Laporan Pertama</a>
            <?php else: ?>
                <p>Tidak ada laporan yang cocok. Coba ubah filter atau kata kunci.</p>
                <?php if ($q!==''||$filter!==''||$filter_jenis!==''): ?><a href="?" class="btn btn-outline btn-sm">Tampilkan semua</a><?php endif; ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Tiket</th>
                        <th>Judul / Lokasi</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($row['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td><strong><?= e(mb_strimwidth($row['judul'],0,42,'…')) ?></strong></td>
                        <td><?= badge_jenis($row['jenis']) ?></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                        <td><?= badge_status($row['status']) ?><br><?= badge_anonim($row['anonim']) ?></td>
                        <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/detail_laporan.php?id=<?= (int)$row['id'] ?>">Detail</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(page_url(max(1,$page-1))) ?>" <?= $page<=1?'style="pointer-events:none;opacity:.5"':''?>>‹ Sebelumnya</a>
            <?php for($p=max(1,$page-2); $p<=min($total_pages,$page+2); $p++): ?>
                <a href="<?= e(page_url($p)) ?>" class="page-num <?= $p===$page?'active':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(page_url(min($total_pages,$page+1))) ?>" <?= $page>=$total_pages?'style="pointer-events:none;opacity:.5"':''?>>Selanjutnya ›</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
