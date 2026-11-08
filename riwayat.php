<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

$uid = (int)$_SESSION['user_id'];
$filter = $_GET['status'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$daftar_status = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai', 'Ditolak'];
$daftar_jenis  = ['Pengaduan', 'Kritik', 'Saran'];

// Pagination + search
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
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

$PAGE_TITLE  = 'Riwayat Laporan';
$ACTIVE_MENU = 'riwayat';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Riwayat Laporan Saya</h1>
        <p><?= (int)$total_rows ?> laporan ditemukan · Halaman <?= $page ?>/<?= $total_pages ?></p>
    </div>
    <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary"><?= icon('plus') ?> Buat Laporan</a>
</div>

<div class="card">
    <div class="card-head wrap">
        <div class="filter-tabs">
            <a href="?<?= http_build_query(array_merge($_GET, ['status'=>'','jenis'=>'','page'=>1])) ?>" class="tab <?= $filter === '' && $filter_jenis === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($daftar_status as $s): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['status'=>$s,'page'=>1])) ?>" class="tab <?= $filter === $s ? 'active' : '' ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="GET" class="search-form">
            <?php if ($filter): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
            <?php if ($filter_jenis): ?><input type="hidden" name="jenis" value="<?= e($filter_jenis) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari judul / tiket..." value="<?= e($q) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search',15) ?> Cari</button>
            <?php if ($q !== ''): ?><a href="?<?= http_build_query(array_filter(['status'=>$filter,'jenis'=>$filter_jenis])) ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <div class="filter-tabs" style="margin:0 0 14px">
        <a href="?<?= http_build_query(array_merge($_GET, ['jenis'=>'','page'=>1])) ?>" class="tab <?= $filter_jenis === '' ? 'active' : '' ?>">Semua Jenis</a>
        <?php foreach ($daftar_jenis as $j): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['jenis'=>$j,'page'=>1])) ?>" class="tab <?= $filter_jenis === $j ? 'active' : '' ?>"><?= e($j) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($riwayat->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('inbox',44) ?></span>
            <p>Tidak ada laporan yang cocok. Coba ubah filter atau kata kunci.</p>
            <?php if ($q!==''||$filter!==''||$filter_jenis!==''): ?><a href="?" class="btn btn-outline btn-sm">Tampilkan semua</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Tiket</th>
                        <th>Judul</th>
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
