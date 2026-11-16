<?php
require __DIR__ . '/../config/koneksi.php';
wajib_validasi();

// Aksi cepat: validasi langsung dari antrean
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_validasi_cepat'])) {
    csrf_check_or_die();
    $lap_id = (int)($_POST['laporan_id'] ?? 0);
    $stmt = $koneksi->prepare("SELECT l.*, u.nama AS pelapor FROM laporan l JOIN users u ON u.id=l.user_id WHERE l.id=? LIMIT 1");
    $stmt->bind_param('i', $lap_id); $stmt->execute();
    $lap = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$lap || $lap['status'] !== 'Menunggu Validasi') {
        set_flash('error', 'Laporan tidak ditemukan atau sudah divalidasi.');
    } else {
        $up = $koneksi->prepare("UPDATE laporan SET status='Diproses', alasan_tolak=NULL WHERE id=?");
        $up->bind_param('i', $lap_id); $up->execute(); $up->close();
        catat_alur($koneksi, $lap_id, (int)$_SESSION['user_id'], 'validasi',
            'Laporan divalidasi dan diteruskan ke Petugas Proses.');
        kirim_notifikasi($koneksi, (int)$lap['user_id'],
            'Laporan divalidasi: ' . $lap['no_tiket'],
            'Laporan kamu lolos validasi dan sedang diproses petugas.',
            BASE_URL . '/detail_laporan.php?id=' . $lap_id);
        kirim_notifikasi_role($koneksi, ['petugas_proses', 'admin', 'superadmin'],
            'Laporan siap diproses: ' . $lap['no_tiket'],
            mb_strimwidth($lap['judul'], 0, 80, '…'),
            BASE_URL . '/admin/detail.php?id=' . $lap_id);
        set_flash('success', 'Laporan ' . $lap['no_tiket'] . ' divalidasi & diteruskan ke Petugas Proses.');
    }
    header('Location: ' . BASE_URL . '/admin/validasi.php' . (!empty($_GET) ? '?' . http_build_query($_GET) : ''));
    exit;
}

$cari = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;

$count_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE l.status='Menunggu Validasi'";
$count_params = []; $count_types = '';
if ($cari !== '') {
    $count_sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)";
    $like = "%$cari%"; $count_params = [$like, $like, $like]; $count_types = 'sss';
}
$cs = $koneksi->prepare($count_sql);
if ($count_params) $cs->bind_param($count_types, ...$count_params);
$cs->execute(); $total_rows = (int)$cs->get_result()->fetch_assoc()['n']; $cs->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

$sql = "SELECT l.*, k.nama AS kategori, u.nama AS pelapor, u.nis
        FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id
        WHERE l.status='Menunggu Validasi'";
$params = []; $types = '';
if ($cari !== '') {
    $sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)";
    $like = "%$cari%"; $params = [$like, $like, $like]; $types = 'sss';
}
$sql .= " ORDER BY l.created_at ASC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';
$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$daftar = $stmt->get_result();

function vpage($p) { $qs = $_GET; $qs['page'] = $p; return '?' . http_build_query($qs); }

$PAGE_TITLE = 'Validasi Laporan';
$ACTIVE_MENU = 'validasi';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('check-circle', 26) ?> Antrean Validasi</h1>
        <p><?= (int)$total_rows ?> laporan menunggu dicek kebenarannya.</p>
    </div>
    <?php if (is_admin()): ?>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline"><?= icon('grid', 16) ?> Panel Admin</a>
    <?php endif; ?>
</div>

<div class="alert alert-info" style="margin-bottom:16px">
    <?= icon('shield') ?>
    <span>Tugas <strong>Petugas Validasi</strong>: cek laporan valid atau tidak. Valid &rarr; masuk antrean proses. Tidak valid &rarr; tolak dengan alasan jelas.</span>
</div>

<div class="card">
    <div class="card-head wrap">
        <h2><?= icon('clock', 18) ?> Menunggu Validasi (<?= (int)$total_rows ?>)</h2>
        <form method="GET" class="search-form">
            <input type="text" name="q" placeholder="Cari judul / lokasi / tiket / nama..." value="<?= e($cari) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search', 15) ?> Cari</button>
            <?php if ($cari !== ''): ?><a href="?" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <?php if ($daftar->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('check-circle', 44) ?></span>
            <p>Tidak ada laporan yang menunggu validasi. Kerja bagus!</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Tiket</th><th>Judul / Lokasi</th><th>Pelapor</th><th>Kategori</th><th>Masuk</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($row = $daftar->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($row['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td>
                            <strong><?= e(mb_strimwidth($row['judul'], 0, 40, '…')) ?></strong><br>
                            <?= badge_jenis($row['jenis']) ?>
                            <?php if ((int)$row['anonim'] === 1): ?><span class="badge badge-secondary"><?= icon('eye-off', 11) ?> Anonim</span><?php endif; ?>
                        </td>
                        <td><?= e($row['pelapor']) ?><br><small class="meta"><?= e($row['nis']) ?></small></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                        <td>
                            <div class="aksi-row">
                                <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/detail.php?id=<?= (int)$row['id'] ?>"><?= icon('search', 14) ?> Periksa</a>
                                <form method="POST" class="inline-form"
                                      onsubmit="return confirm('Validasi laporan <?= e(addslashes($row['no_tiket'])) ?> dan teruskan ke Petugas Proses?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_validasi_cepat" value="1">
                                    <input type="hidden" name="laporan_id" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline"><?= icon('check-circle', 14) ?> Valid</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(vpage(max(1, $page - 1))) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>‹ Sebelumnya</a>
            <?php for ($p = max(1, $page - 2); $p <= min($total_pages, $page + 2); $p++): ?><a href="<?= e(vpage($p)) ?>" class="page-num <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a><?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(vpage(min($total_pages, $page + 1))) ?>" <?= $page >= $total_pages ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Selanjutnya ›</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
