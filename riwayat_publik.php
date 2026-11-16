<?php
require __DIR__ . '/config/koneksi.php';
require __DIR__ . '/includes/charts.php';

$filter = $_GET['status'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$daftar_status = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai', 'Ditolak'];
$daftar_jenis  = ['Pengaduan', 'Kritik', 'Saran'];

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;
$q = trim($_GET['q'] ?? '');
$offset = ($page - 1) * $per_page;

$count_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE 1=1";
$count_params = []; $count_types = '';
if (in_array($filter, $daftar_status, true)) { $count_sql .= " AND l.status = ?"; $count_params[] = $filter; $count_types .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $count_sql .= " AND l.jenis = ?"; $count_params[] = $filter_jenis; $count_types .= 's'; }
if ($q !== '') { $count_sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)"; $count_params[] = "%$q%"; $count_params[] = "%$q%"; $count_types .= 'ss'; }
$stmt = $koneksi->prepare($count_sql);
if ($count_params) $stmt->bind_param($count_types, ...$count_params);
$stmt->execute();
$total_rows = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) { $page = $total_pages; $offset = ($page - 1) * $per_page; }

$sql = "SELECT l.id, l.judul, l.jenis, l.anonim, l.status, l.created_at, k.nama AS kategori, u.nama AS pelapor
        FROM laporan l
        JOIN kategori k ON k.id = l.kategori_id
        JOIN users u ON u.id = l.user_id
        WHERE 1=1";
$params = []; $types = '';
if (in_array($filter, $daftar_status, true)) { $sql .= " AND l.status = ?"; $params[] = $filter; $types .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $sql .= " AND l.jenis = ?"; $params[] = $filter_jenis; $types .= 's'; }
if ($q !== '') { $sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; $types .= 'ss'; }
$sql .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';

$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$riwayat = $stmt->get_result();

$diagram = sapa_data_diagram($koneksi);

function page_url($p) {
    $qs = $_GET; $qs['page'] = $p;
    return '?' . http_build_query($qs);
}

$PAGE_TITLE  = 'Riwayat Laporan';
$ACTIVE_MENU = 'publik';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('eye', 26) ?> Riwayat Laporan</h1>
        <p><?= (int)$total_rows ?> laporan · Semua laporan tampil di sini · Pelapor bisa memilih anonim · Halaman <?= $page ?>/<?= $total_pages ?></p>
    </div>
    <?php if (sudah_login() && !is_staff()): ?>
        <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary"><?= icon('plus') ?> Buat Laporan</a>
    <?php elseif (!sudah_login()): ?>
        <button type="button" class="btn btn-primary" data-auth-open="login"><?= icon('user-plus') ?> Daftar &amp; Lapor</button>
    <?php endif; ?>
</div>

<section class="chart-section" aria-label="Statistik laporan">
    <div class="chart-section-head">
        <h2>Statistik Laporan</h2>
        <p>Ringkasan seluruh laporan yang masuk.</p>
    </div>
    <?= render_diagram_laporan($diagram) ?>
</section>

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

    <?php if ($riwayat->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('inbox',44) ?></span>
            <p>Belum ada laporan yang cocok. Coba ubah filter atau kata kunci.</p>
            <?php if ($q!==''||$filter!==''||$filter_jenis!==''): ?><a href="?" class="btn btn-outline btn-sm">Tampilkan semua</a><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul / Lokasi</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Pelapor</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= e(mb_strimwidth($row['judul'],0,42,'…')) ?></strong><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td><?= badge_jenis($row['jenis']) ?></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td>
                            <?php if ((int)$row['anonim'] === 1): ?>
                                <span class="badge badge-secondary"><?= icon('eye-off', 12) ?> Anonim</span>
                            <?php else: ?>
                                <?= e($row['pelapor']) ?>
                            <?php endif; ?>
                        </td>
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
