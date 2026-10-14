<?php
require __DIR__ . '/config/koneksi.php';

$filter = $_GET['status'] ?? '';
$daftar_status = ['Menunggu', 'Diproses', 'Selesai'];

// Pagination + search (hanya laporan publik, identitas pelapor disembunyikan)
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$q = trim($_GET['q'] ?? '');
$offset = ($page - 1) * $per_page;

$count_sql = "SELECT COUNT(*) AS n FROM laporan l WHERE l.visibilitas = 'publik'";
$count_params = []; $count_types = '';
if (in_array($filter, $daftar_status, true)) { $count_sql .= " AND l.status = ?"; $count_params[] = $filter; $count_types .= 's'; }
if ($q !== '') { $count_sql .= " AND l.judul LIKE ?"; $count_params[] = "%$q%"; $count_types .= 's'; }
$stmt = $koneksi->prepare($count_sql);
if ($count_params) $stmt->bind_param($count_types, ...$count_params);
$stmt->execute();
$total_rows = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) { $page = $total_pages; $offset = ($page - 1) * $per_page; }

$sql = "SELECT l.id, l.judul, l.status, l.created_at, k.nama AS kategori FROM laporan l
        JOIN kategori k ON k.id = l.kategori_id
        WHERE l.visibilitas = 'publik'";
$params = [];
$types  = '';
if (in_array($filter, $daftar_status, true)) {
    $sql .= " AND l.status = ?";
    $params[] = $filter;
    $types .= 's';
}
if ($q !== '') {
    $sql .= " AND l.judul LIKE ?";
    $params[] = "%$q%";
    $types .= 's';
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

$PAGE_TITLE  = 'Riwayat Laporan Publik';
$ACTIVE_MENU = 'publik';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('eye', 26) ?> Riwayat Laporan Publik</h1>
        <p><?= (int)$total_rows ?> laporan publik · Identitas pelapor disamarkan · Halaman <?= $page ?>/<?= $total_pages ?></p>
    </div>
    <?php if (sudah_login() && ($_SESSION['role'] ?? '') !== 'admin'): ?>
        <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary"><?= icon('plus') ?> Buat Laporan</a>
    <?php elseif (!sudah_login()): ?>
        <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary"><?= icon('user-plus') ?> Daftar &amp; Lapor</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head wrap">
        <div class="filter-tabs">
            <a href="?<?= http_build_query(array_merge($_GET, ['status'=>'','page'=>1])) ?>" class="tab <?= $filter === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($daftar_status as $s): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['status'=>$s,'page'=>1])) ?>" class="tab <?= $filter === $s ? 'active' : '' ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="GET" class="search-form">
            <?php if ($filter): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari judul laporan..." value="<?= e($q) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search',15) ?> Cari</button>
            <?php if ($q !== ''): ?><a href="?<?= http_build_query(array_filter(['status'=>$filter])) ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <?php if ($riwayat->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('inbox',44) ?></span>
            <p>Belum ada laporan publik yang cocok. Coba ubah filter atau kata kunci.</p>
            <?php if ($q!==''||$filter!==''): ?><a href="?" class="btn btn-outline btn-sm">Tampilkan semua</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= e(mb_strimwidth($row['judul'],0,42,'…')) ?></strong><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                        <td><?= badge_status($row['status']) ?></td>
                        <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/detail_publik.php?id=<?= (int)$row['id'] ?>">Lihat</a></td>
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
