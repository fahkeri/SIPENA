<?php
/* ============================================================
   FILE: admin/proses.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Antrean laporan untuk Petugas Proses. Menampilkan laporan
   berstatus Diproses / Menunggu Konfirmasi / Selesai.
   Tindak lanjut (catat alur + foto) dilakukan di admin/detail.php.

   HAK AKSES
   Petugas Proses, admin, dan superadmin (wajib_proses).

   VARIABEL PENTING
   $filter          : status yang sedang dilihat (default Diproses)
   $ringkasan_status: jumlah laporan per status
   $daftar_laporan  : 5 laporan pada halaman aktif
   ============================================================ */
require __DIR__ . '/../config/koneksi.php';
wajib_proses();

// Status yang boleh dilihat di halaman ini.
$filter = $_GET['status'] ?? 'Diproses';
$daftar_status = ['Diproses', 'Menunggu Konfirmasi', 'Selesai'];
if (!in_array($filter, $daftar_status, true)) $filter = 'Diproses';

$cari = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;

$ringkasan_status = $koneksi->query("SELECT
    SUM(status='Diproses') AS diproses,
    SUM(status='Menunggu Konfirmasi') AS menunggu_konfirmasi,
    SUM(status='Selesai') AS selesai
    FROM laporan")->fetch_assoc();

// Query pertama: hitung total laporan sesuai status & pencarian.
$count_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE l.status=?";
$count_params = [$filter]; $count_types = 's';
if ($cari !== '') {
    $count_sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)";
    $like = "%$cari%"; $count_params[] = $like; $count_params[] = $like; $count_params[] = $like; $count_types .= 'sss';
}
$stmt_hitung = $koneksi->prepare($count_sql);
$stmt_hitung->bind_param($count_types, ...$count_params);
$stmt_hitung->execute();
$total_rows = (int)$stmt_hitung->get_result()->fetch_assoc()['n'];
$stmt_hitung->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// Query kedua: ambil 5 laporan untuk ditampilkan.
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
$daftar_laporan = $stmt->get_result();

// Bentuk URL halaman tertentu sambil mempertahankan filter & pencarian.
function ppage($nomor_halaman) {
    $parameter_url = $_GET;
    $parameter_url['page'] = $nomor_halaman;
    return '?' . http_build_query($parameter_url);
}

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

<!-- Ringkasan jumlah laporan di tiap tahap proses. -->
<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('tool', 22) ?></span><span class="stat-num"><?= (int)$ringkasan_status['diproses'] ?></span><span class="stat-label">Perlu Ditindak</span></div>
    <div class="stat-card stat-konfirmasi"><span class="stat-icon"><?= icon('shield', 22) ?></span><span class="stat-num"><?= (int)$ringkasan_status['menunggu_konfirmasi'] ?></span><span class="stat-label">Menunggu Konfirmasi</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('check-circle', 22) ?></span><span class="stat-num"><?= (int)$ringkasan_status['selesai'] ?></span><span class="stat-label">Selesai</span></div>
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

    <?php if ($daftar_laporan->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('inbox', 44) ?></span>
            <p>Tidak ada laporan di antrean <strong><?= e($filter) ?></strong>.</p>
        </div>
    <?php else: ?>
        <!-- Tabel antrean proses. Tombol menuju detail untuk tindak lanjut. -->
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Tiket</th><th>Judul / Lokasi</th><th>Pelapor</th><th>Kategori</th><th>Status</th><th>Masuk</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($baris = $daftar_laporan->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($baris['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($baris['created_at'])) ?></small></td>
                        <td>
                            <strong><?= e(mb_strimwidth($baris['judul'], 0, 40, '…')) ?></strong><br>
                            <?= badge_jenis($baris['jenis']) ?>
                        </td>
                        <td>
                            <?php if ((int)$baris['anonim'] === 1): ?>
                                <span class="badge badge-secondary"><?= icon('eye-off', 11) ?> Anonim</span>
                            <?php else: ?>
                                <?= e($baris['pelapor']) ?><br><small class="meta"><?= e($baris['nis']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($baris['kategori']) ?></span></td>
                        <td><?= badge_status($baris['status']) ?></td>
                        <td><?= date('d M Y', strtotime($baris['created_at'])) ?></td>
                        <td>
                            <a class="btn btn-sm <?= $baris['status'] === 'Diproses' ? 'btn-primary' : 'btn-outline' ?>" href="<?= BASE_URL ?>/admin/detail.php?id=<?= (int)$baris['id'] ?>">
                                <?= $baris['status'] === 'Diproses' ? icon('tool', 14) . ' Tindak Lanjuti' : icon('eye', 14) . ' Lihat' ?>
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
