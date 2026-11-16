<?php
require __DIR__ . '/../config/koneksi.php';
wajib_proses();

$filter = $_GET['status'] ?? 'Diproses';
$daftar_status = ['Diproses', 'Menunggu Konfirmasi', 'Selesai'];
if (!in_array($filter, $daftar_status, true)) $filter = 'Diproses';

$cari = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;

$stat = $koneksi->query("SELECT
    SUM(status='Diproses') AS diproses,
    SUM(status='Menunggu Konfirmasi') AS menunggu_konfirmasi,
    SUM(status='Selesai') AS selesai
    FROM laporan")->fetch_assoc();

$count_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE l.status=?";
$count_params = [$filter]; $count_types = 's';
if ($cari !== '') {
    $count_sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)";
    $like = "%$cari%"; $count_params[] = $like; $count_params[] = $like; $count_params[] = $like; $count_types .= 'sss';
}
$cs = $koneksi->prepare($count_sql);
$cs->bind_param($count_types, ...$count_params);
$cs->execute(); $total_rows = (int)$cs->get_result()->fetch_assoc()['n']; $cs->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

$sql = "SELECT l.*, k.nama AS kategori, u.nama AS pelapor, u.nis
        FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id
        WHERE l.status=?";
$params = [$filter]; $types = 's';
if ($cari !== '') {
    $sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)";
    $like = "%$cari%"; $params[] = $like; $params[] = $like; $params[] = $like; $types .= 'sss';
}
$sql .= " ORDER BY l.created_at ASC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';
$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$daftar = $stmt->get_result();

function ppage($p) { $qs = $_GET; $qs['page'] = $p; return '?' . http_build_query($qs); }

$PAGE_TITLE = 'Proses Laporan';
$ACTIVE_MENU = 'proses';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('tool', 26) ?> Antrean Proses</h1>
        <p>Laporan yang sudah lolos validasi &amp; siap ditindaklanjuti.</p>
    </div>
    <?php if (is_admin()): ?>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline"><?= icon('grid', 16) ?> Panel Admin</a>
    <?php endif; ?>
</div>

<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('tool', 22) ?></span><span class="stat-num"><?= (int)$stat['diproses'] ?></span><span class="stat-label">Perlu Ditindak</span></div>
    <div class="stat-card stat-konfirmasi"><span class="stat-icon"><?= icon('shield', 22) ?></span><span class="stat-num"><?= (int)$stat['menunggu_konfirmasi'] ?></span><span class="stat-label">Menunggu Konfirmasi</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('check-circle', 22) ?></span><span class="stat-num"><?= (int)$stat['selesai'] ?></span><span class="stat-label">Selesai</span></div>
</div>

<div class="alert alert-info" style="margin-bottom:16px">
    <?= icon('shield') ?>
    <span>Tugas <strong>Petugas Proses</strong>: tindak lanjuti laporan, catat alur + foto bukti, lalu ajukan selesai. Admin yang mengonfirmasi final.</span>
</div>

<div class="card">
    <div class="card-head wrap">
        <form method="GET" class="filter-form" aria-label="Filter status laporan">
            <?php if ($cari !== ''): ?><input type="hidden" name="q" value="<?= e($cari) ?>"><?php endif; ?>
            <label class="filter-field">
                <span>Status</span>
                <select name="status" onchange="this.form.submit()">
                    <?php foreach ($daftar_status as $s): ?>
                        <option value="<?= e($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <noscript><button type="submit" class="btn btn-sm btn-outline">Terapkan</button></noscript>
        </form>
        <form method="GET" class="search-form">
            <input type="hidden" name="status" value="<?= e($filter) ?>">
            <input type="text" name="q" placeholder="Cari judul / lokasi / tiket / nama..." value="<?= e($cari) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search', 15) ?> Cari</button>
            <?php if ($cari !== ''): ?><a href="?status=<?= urlencode($filter) ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <?php if ($daftar->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('inbox', 44) ?></span>
            <p>Tidak ada laporan di antrean <strong><?= e($filter) ?></strong>.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Tiket</th><th>Judul / Lokasi</th><th>Pelapor</th><th>Kategori</th><th>Status</th><th>Masuk</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($row = $daftar->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($row['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td>
                            <strong><?= e(mb_strimwidth($row['judul'], 0, 40, '…')) ?></strong><br>
                            <?= badge_jenis($row['jenis']) ?>
                        </td>
                        <td>
                            <?php if ((int)$row['anonim'] === 1): ?>
                                <span class="badge badge-secondary"><?= icon('eye-off', 11) ?> Anonim</span>
                            <?php else: ?>
                                <?= e($row['pelapor']) ?><br><small class="meta"><?= e($row['nis']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= badge_status($row['status']) ?></td>
                        <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <a class="btn btn-sm <?= $row['status'] === 'Diproses' ? 'btn-primary' : 'btn-outline' ?>" href="<?= BASE_URL ?>/admin/detail.php?id=<?= (int)$row['id'] ?>">
                                <?= $row['status'] === 'Diproses' ? icon('tool', 14) . ' Tindak Lanjuti' : icon('eye', 14) . ' Lihat' ?>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(ppage(max(1, $page - 1))) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>‹ Sebelumnya</a>
            <?php for ($p = max(1, $page - 2); $p <= min($total_pages, $page + 2); $p++): ?><a href="<?= e(ppage($p)) ?>" class="page-num <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a><?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(ppage(min($total_pages, $page + 1))) ?>" <?= $page >= $total_pages ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Selanjutnya ›</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
