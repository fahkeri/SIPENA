<?php
/* ============================================================
   FILE: dashboard.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Dashboard SISWA. Berisi ringkasan jumlah laporan miliknya,
   progress penyelesaian, dan tabel semua laporan pribadi
   (dengan filter, pencarian, pagination).

   HAK AKSES
   Hanya siswa yang sudah login, approved, dan tidak dibanned.
   Staf diarahkan ke halaman kerjanya masing-masing.

   ALUR
   1. Ambil ringkasan status laporan milik user.
   2. Hitung total baris untuk pagination (5 per halaman).
   3. Ambil data laporan sesuai filter/pencarian.
   4. Tampilkan kartu statistik, progress bar, dan tabel.

   VARIABEL PENTING
   $id_pengguna       : id user yang sedang login
   $ringkasan_status  : jumlah laporan per status
   $total_laporan_saya: total semua laporan user
   $persen_selesai    : persentase laporan berstatus Selesai
   ============================================================ */
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

// Staf punya halaman kerja sendiri (bukan dashboard siswa)
if (is_staff()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$id_pengguna = (int)$_SESSION['user_id'];
$filter = $_GET['status'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$daftar_status = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai', 'Ditolak'];
$daftar_jenis  = ['Pengaduan', 'Kritik', 'Saran'];

// --- 1. Ringkasan laporan milik pengguna (untuk kartu statistik) ---
$stmt = $koneksi->prepare("SELECT COUNT(*) AS total,
    SUM(status='Menunggu Validasi') AS menunggu_validasi,
    SUM(status='Diproses') AS diproses,
    SUM(status='Menunggu Konfirmasi') AS menunggu_konfirmasi,
    SUM(status='Selesai') AS selesai,
    SUM(status='Ditolak') AS ditolak
    FROM laporan WHERE user_id=?");
$stmt->bind_param('i', $id_pengguna);
$stmt->execute();
$ringkasan_status = $stmt->get_result()->fetch_assoc();
$stmt->close();
$total_laporan_saya = (int)($ringkasan_status['total'] ?? 0);
$persen_selesai = $total_laporan_saya > 0 ? (int)round(((int)($ringkasan_status['selesai'] ?? 0) / $total_laporan_saya) * 100) : 0;

// --- 2. Pagination + pencarian (5 laporan per halaman) ---
$halaman = max(1, (int)($_GET['page'] ?? 1));
$per_halaman = 5;
$q = trim($_GET['q'] ?? '');
$offset = ($halaman - 1) * $per_halaman;

// Query pertama: hitung total laporan yang cocok (untuk pagination).
$sql_hitung = "SELECT COUNT(*) AS n FROM laporan l WHERE l.user_id = ?";
$parameter_hitung = [$id_pengguna]; $tipe_hitung = 'i';
if (in_array($filter, $daftar_status, true)) { $sql_hitung .= " AND l.status = ?"; $parameter_hitung[] = $filter; $tipe_hitung .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $sql_hitung .= " AND l.jenis = ?"; $parameter_hitung[] = $filter_jenis; $tipe_hitung .= 's'; }
if ($q !== '') { $sql_hitung .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)"; $parameter_hitung[] = "%$q%"; $parameter_hitung[] = "%$q%"; $tipe_hitung .= 'ss'; }
$stmt = $koneksi->prepare($sql_hitung);
$stmt->bind_param($tipe_hitung, ...$parameter_hitung);
$stmt->execute();
$total_baris = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_halaman = max(1, (int)ceil($total_baris / $per_halaman));
if ($halaman > $total_halaman) { $halaman = $total_halaman; $offset = ($halaman - 1) * $per_halaman; }

// Query kedua: ambil data laporan sesuai filter & halaman.
$sql_ambil = "SELECT l.*, k.nama AS kategori FROM laporan l
        JOIN kategori k ON k.id = l.kategori_id
        WHERE l.user_id = ?";
$parameter_ambil = [$id_pengguna];
$tipe_ambil  = 'i';
if (in_array($filter, $daftar_status, true)) {
    $sql_ambil .= " AND l.status = ?";
    $parameter_ambil[] = $filter;
    $tipe_ambil .= 's';
}
if (in_array($filter_jenis, $daftar_jenis, true)) {
    $sql_ambil .= " AND l.jenis = ?";
    $parameter_ambil[] = $filter_jenis;
    $tipe_ambil .= 's';
}
if ($q !== '') {
    $sql_ambil .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)";
    $parameter_ambil[] = "%$q%"; $parameter_ambil[] = "%$q%";
    $tipe_ambil .= 'ss';
}
$sql_ambil .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$parameter_ambil[] = $per_halaman; $parameter_ambil[] = $offset; $tipe_ambil .= 'ii';

$stmt = $koneksi->prepare($sql_ambil);
$stmt->bind_param($tipe_ambil, ...$parameter_ambil);
$stmt->execute();
$hasil_riwayat = $stmt->get_result();

// Bentuk URL halaman tertentu sambil mempertahankan filter aktif.
function page_url($nomor_halaman) {
    $parameter_url = $_GET;
    $parameter_url['page'] = $nomor_halaman;
    return '?' . http_build_query($parameter_url);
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

<!-- Kartu ringkasan: jumlah laporan per status. -->
<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-menunggu"><span class="stat-icon"><?= icon('clock', 22) ?></span><span class="stat-num"><?= (int)($ringkasan_status['menunggu_validasi'] ?? 0) ?></span><span class="stat-label">Menunggu Validasi</span></div>
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('refresh-cw', 22) ?></span><span class="stat-num"><?= (int)($ringkasan_status['diproses'] ?? 0) ?></span><span class="stat-label">Diproses</span></div>
    <div class="stat-card stat-konfirmasi"><span class="stat-icon"><?= icon('shield', 22) ?></span><span class="stat-num"><?= (int)($ringkasan_status['menunggu_konfirmasi'] ?? 0) ?></span><span class="stat-label">Menunggu Konfirmasi</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('check-circle', 22) ?></span><span class="stat-num"><?= (int)($ringkasan_status['selesai'] ?? 0) ?></span><span class="stat-label">Selesai</span></div>
</div>

<!-- Progress bar: persentase laporan yang sudah Selesai. -->
<div class="card" style="padding:16px 20px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <strong>Progres penyelesaian</strong>
        <span>
            <span class="badge badge-secondary"><?= $total_laporan_saya ?> total</span>
            <?php if ((int)($ringkasan_status['ditolak'] ?? 0) > 0): ?>
                <span class="badge badge-danger"><?= (int)$ringkasan_status['ditolak'] ?> ditolak</span>
            <?php endif; ?>
            <span class="badge badge-success"><?= $persen_selesai ?>% selesai</span>
        </span>
    </div>
    <div style="height:10px;background:var(--line);border-radius:999px;overflow:hidden;margin-top:10px"><div style="height:100%;width:<?= $persen_selesai ?>%;background:linear-gradient(90deg,#16a34a,#4ade80);border-radius:999px;transition:width .6s"></div></div>
    <p class="meta" style="margin-top:8px"><?= (int)($ringkasan_status['selesai'] ?? 0) ?> dari <?= $total_laporan_saya ?> laporanmu sudah selesai ditangani.</p>
</div>

<!-- Daftar laporan pribadi + filter + pencarian + pagination. -->
<div class="card">
    <div class="card-head wrap">
        <form method="GET" class="filter-form" aria-label="Filter laporan">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <label class="filter-field">
                <span>Status</span>
                <select name="status" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <?php foreach ($daftar_status as $status_pilihan): ?>
                        <option value="<?= e($status_pilihan) ?>" <?= $filter === $status_pilihan ? 'selected' : '' ?>><?= e($status_pilihan) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="filter-field">
                <span>Jenis</span>
                <select name="jenis" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    <?php foreach ($daftar_jenis as $jenis_pilihan): ?>
                        <option value="<?= e($jenis_pilihan) ?>" <?= $filter_jenis === $jenis_pilihan ? 'selected' : '' ?>><?= e($jenis_pilihan) ?></option>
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

    <p class="meta" style="margin:-2px 0 14px"><?= (int)$total_baris ?> laporan ditemukan · Halaman <?= $halaman ?>/<?= $total_halaman ?></p>

    <?php if ($hasil_riwayat->num_rows === 0): ?>
        <div class="empty-state">
            <span><?= icon('inbox',44) ?></span>
            <?php if ($total_laporan_saya === 0): ?>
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
                    <?php while ($baris = $hasil_riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><code><?= e($baris['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($baris['created_at'])) ?></small></td>
                        <td><strong><?= e(mb_strimwidth($baris['judul'],0,42,'…')) ?></strong></td>
                        <td><?= badge_jenis($baris['jenis']) ?></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($baris['kategori']) ?></span></td>
                        <td><?= date('d M Y', strtotime($baris['created_at'])) ?></td>
                        <td><?= badge_status($baris['status']) ?><br><?= badge_anonim($baris['anonim']) ?></td>
                        <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/detail_laporan.php?id=<?= (int)$baris['id'] ?>">Detail</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_halaman > 1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(page_url(max(1,$halaman-1))) ?>" <?= $halaman<=1?'style="pointer-events:none;opacity:.5"':''?>>‹ Sebelumnya</a>
            <?php for ($nomor_halaman = max(1, $halaman - 2); $nomor_halaman <= min($total_halaman, $halaman + 2); $nomor_halaman++): ?>
                <a href="<?= e(page_url($nomor_halaman)) ?>" class="page-num <?= $nomor_halaman === $halaman ? 'active' : '' ?>"><?= $nomor_halaman ?></a>
            <?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(page_url(min($total_halaman,$halaman+1))) ?>" <?= $halaman>=$total_halaman?'style="pointer-events:none;opacity:.5"':''?>>Selanjutnya ›</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
