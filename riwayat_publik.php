<?php
/* ============================================================
   FILE: riwayat_publik.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Menampilkan semua laporan (transparansi) untuk publik, dengan
   filter status/jenis, pencarian, pagination, dan diagram.
   Nama "Laporan Publik" dulu diganti menjadi "Riwayat Laporan".

   ALUR
   1. Baca filter dari URL (?status=, ?jenis=, ?q=, ?page=).
   2. Hitung total baris (untuk pagination) dengan query COUNT.
   3. Ambil 5 baris laporan sesuai halaman & filter.
   4. Siapkan data diagram dari includes/charts.php.
   5. Tampilkan tabel + filter + pencarian.

   CATATAN
   Semua laporan tampil, termasuk yang anonim. Identitas pelapor
   disembunyikan (ditampilkan "Anonim") kalau kolom anonim = 1.

   VARIABEL PENTING
   $filter, $filter_jenis : filter aktif dari URL
   $q                     : kata kunci pencarian
   $halaman / $per_halaman / $total_halaman : pagination
   $data_diagram          : data diagram status/jenis/tren
   ============================================================ */
require __DIR__ . '/config/koneksi.php';
require __DIR__ . '/includes/charts.php';

// --- 1. Filter & pencarian dari URL ---
$filter = $_GET['status'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$daftar_status = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai', 'Ditolak'];
$daftar_jenis  = ['Pengaduan', 'Kritik', 'Saran'];

$halaman = max(1, (int)($_GET['page'] ?? 1));
$per_halaman = 5;
$q = trim($_GET['q'] ?? '');
$offset = ($halaman - 1) * $per_halaman;

// Query pertama: hitung total baris yang cocok (untuk pagination).
// Klausa WHERE ditambah bertahap sesuai filter yang aktif.
$sql_hitung = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE 1=1";
$parameter_hitung = []; $tipe_hitung = '';
if (in_array($filter, $daftar_status, true)) { $sql_hitung .= " AND l.status = ?"; $parameter_hitung[] = $filter; $tipe_hitung .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $sql_hitung .= " AND l.jenis = ?"; $parameter_hitung[] = $filter_jenis; $tipe_hitung .= 's'; }
if ($q !== '') { $sql_hitung .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)"; $parameter_hitung[] = "%$q%"; $parameter_hitung[] = "%$q%"; $tipe_hitung .= 'ss'; }
$stmt = $koneksi->prepare($sql_hitung);
if ($parameter_hitung) $stmt->bind_param($tipe_hitung, ...$parameter_hitung);
$stmt->execute();
$total_baris = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_halaman = max(1, (int)ceil($total_baris / $per_halaman));
if ($halaman > $total_halaman) { $halaman = $total_halaman; $offset = ($halaman - 1) * $per_halaman; }

$sql_ambil = "SELECT l.id, l.judul, l.jenis, l.anonim, l.status, l.created_at, k.nama AS kategori, u.nama AS pelapor
        FROM laporan l
        JOIN kategori k ON k.id = l.kategori_id
        JOIN users u ON u.id = l.user_id
        WHERE 1=1";
// Query kedua: ambil datanya (5 baris sesuai halaman & filter).
$parameter_ambil = []; $tipe_ambil = '';
if (in_array($filter, $daftar_status, true)) { $sql_ambil .= " AND l.status = ?"; $parameter_ambil[] = $filter; $tipe_ambil .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $sql_ambil .= " AND l.jenis = ?"; $parameter_ambil[] = $filter_jenis; $tipe_ambil .= 's'; }
if ($q !== '') { $sql_ambil .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ?)"; $parameter_ambil[] = "%$q%"; $parameter_ambil[] = "%$q%"; $tipe_ambil .= 'ss'; }
$sql_ambil .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
$parameter_ambil[] = $per_halaman; $parameter_ambil[] = $offset; $tipe_ambil .= 'ii';

$stmt = $koneksi->prepare($sql_ambil);
$stmt->bind_param($tipe_ambil, ...$parameter_ambil);
$stmt->execute();
$hasil_riwayat = $stmt->get_result();

$data_diagram = sapa_data_diagram($koneksi);

// Bentuk URL halaman tertentu sambil mempertahankan filter yang aktif.
function page_url($nomor_halaman) {
    $parameter_url = $_GET;
    $parameter_url['page'] = $nomor_halaman;
    return '?' . http_build_query($parameter_url);
}

$PAGE_TITLE  = 'Riwayat Laporan';
$ACTIVE_MENU = 'publik';
require __DIR__ . '/includes/header.php';
?>

<!-- 2. Kepala halaman: jumlah laporan + tombol aksi. -->
<div class="page-head">
    <div>
        <h1><?= icon('eye', 26) ?> Riwayat Laporan</h1>
        <p><?= (int)$total_baris ?> laporan · Semua laporan tampil di sini · Pelapor bisa memilih anonim · Halaman <?= $halaman ?>/<?= $total_halaman ?></p>
    </div>
    <?php if (sudah_login() && !is_staff()): ?>
        <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary"><?= icon('plus') ?> Buat Laporan</a>
    <?php elseif (!sudah_login()): ?>
        <button type="button" class="btn btn-primary" data-auth-open="login"><?= icon('user-plus') ?> Daftar &amp; Lapor</button>
    <?php endif; ?>
</div>

<!-- 3. Statistik: diagram status, jenis, dan tren 6 bulan. -->
<section class="chart-section" aria-label="Statistik laporan">
    <div class="chart-section-head">
        <h2>Statistik Laporan</h2>
        <p>Ringkasan seluruh laporan yang masuk.</p>
    </div>
    <?= render_diagram_laporan($data_diagram) ?>
</section>

<!-- 4. Filter + pencarian + tabel hasil + pagination. -->
<div class="card">
    <div class="card-head wrap">
        <!-- Form filter: memilih status & jenis (langsung submit). -->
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
        <!-- Form pencarian. main.js bisa mencarinya tanpa reload (live search). -->
        <form method="GET" class="search-form">
            <?php if ($filter): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
            <?php if ($filter_jenis): ?><input type="hidden" name="jenis" value="<?= e($filter_jenis) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari judul / lokasi / tiket..." value="<?= e($q) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search',15) ?> Cari</button>
            <?php if ($q !== ''): ?><a href="?<?= http_build_query(array_filter(['status'=>$filter,'jenis'=>$filter_jenis])) ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <?php if ($hasil_riwayat->num_rows === 0): ?>
        <!-- Tidak ada laporan yang cocok dengan filter/pencarian. -->
        <div class="empty-state">
            <span><?= icon('inbox',44) ?></span>
            <p>Belum ada laporan yang cocok. Coba ubah filter atau kata kunci.</p>
            <?php if ($q!==''||$filter!==''||$filter_jenis!==''): ?><a href="?" class="btn btn-outline btn-sm">Tampilkan semua</a><?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Tabel hasil. Pelapor anonim tetap ditampilkan sebagai "Anonim". -->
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
                    <?php while ($baris = $hasil_riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= e(mb_strimwidth($baris['judul'],0,42,'…')) ?></strong><br><small class="meta"><?= e(waktu_lalu($baris['created_at'])) ?></small></td>
                        <td><?= badge_jenis($baris['jenis']) ?></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($baris['kategori']) ?></span></td>
                        <td>
                            <?php if ((int)$baris['anonim'] === 1): ?>
                                <span class="badge badge-secondary"><?= icon('eye-off', 12) ?> Anonim</span>
                            <?php else: ?>
                                <?= e($baris['pelapor']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d M Y', strtotime($baris['created_at'])) ?></td>
                        <td><?= badge_status($baris['status']) ?></td>
                        <td><a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/detail_publik.php?id=<?= (int)$baris['id'] ?>">Lihat</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_halaman > 1): ?>
        <!-- Navigasi halaman (maks 5 nomor di sekitar halaman aktif). -->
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
