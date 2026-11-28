<?php
/* ============================================================
   FILE: admin/validasi.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Antrean laporan yang menunggu VALIDASI. Petugas Validasi
   memeriksa laporan, lalu:
   - Valid     -> status berubah menjadi "Diproses".
   - Tidak valid -> ditolak lewat admin/detail.php + alasan.

   HAK AKSES
   Petugas Validasi, admin, dan superadmin (wajib_validasi).

   VARIABEL PENTING
   $id_laporan : id laporan yang divalidasi
   $laporan    : data laporan yang dicek
   $daftar_laporan : 5 laporan pada halaman aktif
   ============================================================ */
require __DIR__ . '/../config/koneksi.php';
wajib_validasi();

// ============================================================
// AKSI CEPAT: validasi langsung dari antrean (tombol "Valid")
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_validasi_cepat'])) {
    csrf_check_or_die();
    $id_laporan = (int)($_POST['laporan_id'] ?? 0);

    // Ambil laporan yang akan divalidasi.
    $stmt = $koneksi->prepare("SELECT l.*, u.nama AS pelapor FROM laporan l JOIN users u ON u.id=l.user_id WHERE l.id=? LIMIT 1");
    $stmt->bind_param('i', $id_laporan);
    $stmt->execute();
    $laporan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$laporan || $laporan['status'] !== 'Menunggu Validasi') {
        set_flash('error', 'Laporan tidak ditemukan atau sudah divalidasi.');
    } else {
        // Ubah status -> Diproses, bersihkan alasan tolak lama.
        $stmt_update = $koneksi->prepare("UPDATE laporan SET status='Diproses', alasan_tolak=NULL WHERE id=?");
        $stmt_update->bind_param('i', $id_laporan);
        $stmt_update->execute();
        $stmt_update->close();

        // Catat alur + kabari pelapor & petugas proses.
        catat_alur($koneksi, $id_laporan, (int)$_SESSION['user_id'], 'validasi',
            'Laporan divalidasi dan diteruskan ke Petugas Proses.');
        kirim_notifikasi($koneksi, (int)$laporan['user_id'],
            'Laporan divalidasi: ' . $laporan['no_tiket'],
            'Laporan kamu lolos validasi dan sedang diproses petugas.',
            BASE_URL . '/detail_laporan.php?id=' . $id_laporan);
        kirim_notifikasi_role($koneksi, ['petugas_proses', 'admin', 'superadmin'],
            'Laporan siap diproses: ' . $laporan['no_tiket'],
            mb_strimwidth($laporan['judul'], 0, 80, '…'),
            BASE_URL . '/admin/detail.php?id=' . $id_laporan);
        set_flash('success', 'Laporan ' . $laporan['no_tiket'] . ' divalidasi & diteruskan ke Petugas Proses.');
    }
    header('Location: ' . BASE_URL . '/admin/validasi.php' . (!empty($_GET) ? '?' . http_build_query($_GET) : ''));
    exit;
}

$cari = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;

// Query pertama: hitung total laporan yang menunggu validasi.
$count_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE l.status='Menunggu Validasi'";
$count_params = []; $count_types = '';
if ($cari !== '') {
    $count_sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)";
    $like = "%$cari%"; $count_params = [$like, $like, $like]; $count_types = 'sss';
}
$stmt_hitung = $koneksi->prepare($count_sql);
if ($count_params) $stmt_hitung->bind_param($count_types, ...$count_params);
$stmt_hitung->execute();
$total_rows = (int)$stmt_hitung->get_result()->fetch_assoc()['n'];
$stmt_hitung->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// Query kedua: ambil 5 laporan untuk ditampilkan (urut paling lama dulu).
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
$daftar_laporan = $stmt->get_result();

// Bentuk URL halaman tertentu sambil mempertahankan pencarian.
function vpage($nomor_halaman) {
    $parameter_url = $_GET;
    $parameter_url['page'] = $nomor_halaman;
    return '?' . http_build_query($parameter_url);
}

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

    <?php if ($daftar_laporan->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('check-circle', 44) ?></span>
            <p>Tidak ada laporan yang menunggu validasi. Kerja bagus!</p>
        </div>
    <?php else: ?>
        <!-- Tabel antrean. Tombol "Valid" = set status Diproses. -->
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No. Tiket</th><th>Judul / Lokasi</th><th>Pelapor</th><th>Kategori</th><th>Masuk</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($baris = $daftar_laporan->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($baris['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($baris['created_at'])) ?></small></td>
                        <td>
                            <strong><?= e(mb_strimwidth($baris['judul'], 0, 40, '…')) ?></strong><br>
                            <?= badge_jenis($baris['jenis']) ?>
                            <?php if ((int)$baris['anonim'] === 1): ?><span class="badge badge-secondary"><?= icon('eye-off', 11) ?> Anonim</span><?php endif; ?>
                        </td>
                        <td><?= e($baris['pelapor']) ?><br><small class="meta"><?= e($baris['nis']) ?></small></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($baris['kategori']) ?></span></td>
                        <td><?= date('d M Y', strtotime($baris['created_at'])) ?></td>
                        <td>
                            <div class="aksi-row">
                                <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/admin/detail.php?id=<?= (int)$baris['id'] ?>"><?= icon('search', 14) ?> Periksa</a>
                                <form method="POST" class="inline-form"
                                      onsubmit="return confirm('Validasi laporan <?= e(addslashes($baris['no_tiket'])) ?> dan teruskan ke Petugas Proses?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_validasi_cepat" value="1">
                                    <input type="hidden" name="laporan_id" value="<?= (int)$baris['id'] ?>">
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
