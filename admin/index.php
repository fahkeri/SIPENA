<?php
/* ============================================================
   FILE: admin/index.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Panel Admin: melihat SEMUA laporan, statistik, filter,
   pencarian, hapus satuan, dan hapus massal.

   HAK AKSES
   Hanya admin & superadmin (wajib_admin).

   ALUR
   1. Proses hapus massal / hapus satuan (POST + CSRF).
   2. Ambil statistik laporan per status.
   3. Hitung total baris & ambil 5 laporan per halaman.
   4. Tampilkan tabel + toolbar pilih massal.

   CATATAN
   Perubahan status TIDAK dilakukan di sini. Status berubah lewat
   alur validasi -> proses -> konfirmasi di halaman masing-masing.
   ============================================================ */
require __DIR__ . '/../config/koneksi.php';
wajib_admin();

// Helper hapus laporan + foto fisiknya. Dipakai hapus satuan & massal.
function hapus_laporan_ids($koneksi, array $ids) {
    $cnt = 0;
    foreach (array_unique(array_map('intval', $ids)) as $lap_id) {
        if ($lap_id <= 0) continue;
        $s = $koneksi->prepare('SELECT foto FROM laporan WHERE id=? LIMIT 1');
        $s->bind_param('i', $lap_id); $s->execute();
        $lap = $s->get_result()->fetch_assoc(); $s->close();
        if (!$lap) continue;
        if (!empty($lap['foto'])) { $f = __DIR__ . '/../uploads/' . basename($lap['foto']); if (is_file($f)) @unlink($f); }
        $del = $koneksi->prepare('DELETE FROM laporan WHERE id=?');
        $del->bind_param('i', $lap_id); $del->execute(); $n = $del->affected_rows; $del->close();
        if ($n > 0) {
            $koneksi->query("DELETE FROM notifikasi WHERE link LIKE '%id=" . $lap_id . "%' OR link LIKE '%" . $lap_id . "'");
            $cnt++;
        }
    }
    return $cnt;
}

// ============================================================
// AKSI 1: hapus massal (checkbox di tabel)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_bulk_hapus'])) {
    csrf_check_or_die();
    $ids = array_map('intval', $_POST['bulk_ids'] ?? []);
    $ids = array_values(array_filter($ids, fn($v) => $v > 0));
    if (!$ids) {
        set_flash('error', 'Pilih minimal 1 laporan dulu.');
        header('Location: ' . BASE_URL . '/admin/index.php?' . http_build_query($_GET)); exit;
    }
    $n = hapus_laporan_ids($koneksi, $ids);
    set_flash('success', $n . ' laporan dihapus.');
    $qs = $_GET; unset($qs['page']);
    header('Location: ' . BASE_URL . '/admin/index.php' . ($qs ? '?' . http_build_query($qs) : '')); exit;
}

// ============================================================
// AKSI 2: hapus satu laporan (tombol tempat sampah di baris)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_hapus_laporan'], $_POST['laporan_id'])) {
    csrf_check_or_die();
    $lap_id = (int)$_POST['laporan_id'];
    $n = hapus_laporan_ids($koneksi, [$lap_id]);
    if ($n > 0) set_flash('success', 'Laporan #' . $lap_id . ' berhasil dihapus.');
    else set_flash('error', 'Laporan tidak ditemukan.');
    $qs = $_GET; unset($qs['page']);
    header('Location: ' . BASE_URL . '/admin/index.php' . ($qs ? '?' . http_build_query($qs) : ''));
    exit;
}

// Statistik ringkas seluruh laporan (untuk kartu di atas tabel).
$stat = $koneksi->query("SELECT COUNT(*) AS total,
    SUM(status='Menunggu Validasi') AS menunggu_validasi,
    SUM(status='Diproses') AS diproses,
    SUM(status='Menunggu Konfirmasi') AS menunggu_konfirmasi,
    SUM(status='Selesai') AS selesai,
    SUM(status='Ditolak') AS ditolak
    FROM laporan")->fetch_assoc();
$total_siswa = (int)$koneksi->query("SELECT COUNT(*) AS n FROM users WHERE role='siswa'")->fetch_assoc()['n'];

$filter       = $_GET['status'] ?? '';
$filter_jenis = $_GET['jenis'] ?? '';
$cari         = trim($_GET['q'] ?? '');
$daftar_status = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai', 'Ditolak'];
$daftar_jenis  = ['Pengaduan', 'Kritik', 'Saran'];

// Pagination admin: 5 laporan per halaman.
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;

// Query pertama: hitung total baris sesuai filter (untuk pagination).
$cnt_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE 1=1";
$cnt_params = []; $cnt_types = '';
if (in_array($filter, $daftar_status, true)) { $cnt_sql .= " AND l.status=?"; $cnt_params[] = $filter; $cnt_types .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $cnt_sql .= " AND l.jenis=?"; $cnt_params[] = $filter_jenis; $cnt_types .= 's'; }
if ($cari !== '') { $cnt_sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)"; $like = "%$cari%"; $cnt_params[] = $like; $cnt_params[] = $like; $cnt_params[] = $like; $cnt_types .= 'sss'; }
$cs = $koneksi->prepare($cnt_sql);
if ($cnt_params) $cs->bind_param($cnt_types, ...$cnt_params);
$cs->execute(); $total_rows = (int)$cs->get_result()->fetch_assoc()['n']; $cs->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// Query kedua: ambil data laporan. Urutan status mengikuti alur kerja.
$sql = "SELECT l.*, k.nama AS kategori, u.nama AS pelapor, u.nis FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE 1=1";
$params = []; $types = '';
if (in_array($filter, $daftar_status, true)) { $sql .= " AND l.status=?"; $params[] = $filter; $types .= 's'; }
if (in_array($filter_jenis, $daftar_jenis, true)) { $sql .= " AND l.jenis=?"; $params[] = $filter_jenis; $types .= 's'; }
if ($cari !== '') { $sql .= " AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)"; $like = "%$cari%"; $params[] = $like; $params[] = $like; $params[] = $like; $types .= 'sss'; }
$sql .= " ORDER BY FIELD(l.status,'Menunggu Validasi','Diproses','Menunggu Konfirmasi','Selesai','Ditolak'), l.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';
$stmt = $koneksi->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute(); $laporan = $stmt->get_result();

function apage($p) { $qs = $_GET; $qs['page'] = $p; return '?' . http_build_query($qs); }

$PAGE_TITLE = 'Panel Admin';
$ACTIVE_MENU = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('tool', 26) ?> Panel Admin</h1>
        <p><?= (int)$total_rows ?> laporan · Pantau alur validasi &rarr; proses &rarr; konfirmasi.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/admin/validasi.php" class="btn btn-outline"><?= icon('check-circle', 16) ?> Antrean Validasi</a>
        <a href="<?= BASE_URL ?>/admin/proses.php" class="btn btn-outline"><?= icon('tool', 16) ?> Antrean Proses</a>
        <a href="<?= BASE_URL ?>/admin/pengguna.php" class="btn btn-outline"><?= icon('users', 16) ?> Kelola Pengguna</a>
        <a href="<?= BASE_URL ?>/admin/kategori.php" class="btn btn-outline"><?= icon('sliders', 16) ?> Kelola Kategori</a>
    </div>
</div>

<!-- Kartu statistik: jumlah laporan per status. -->
<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-menunggu"><span class="stat-icon"><?= icon('clock', 22) ?></span><span class="stat-num"><?= (int)$stat['menunggu_validasi'] ?></span><span class="stat-label">Menunggu Validasi</span></div>
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('refresh-cw', 22) ?></span><span class="stat-num"><?= (int)$stat['diproses'] ?></span><span class="stat-label">Diproses</span></div>
    <div class="stat-card stat-konfirmasi"><span class="stat-icon"><?= icon('shield', 22) ?></span><span class="stat-num"><?= (int)$stat['menunggu_konfirmasi'] ?></span><span class="stat-label">Menunggu Konfirmasi</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('check-circle', 22) ?></span><span class="stat-num"><?= (int)$stat['selesai'] ?></span><span class="stat-label">Selesai</span></div>
</div>

<p class="meta" style="margin:-4px 0 14px">
    Total <strong><?= (int)$stat['total'] ?></strong> laporan ·
    Ditolak <strong><?= (int)$stat['ditolak'] ?></strong> ·
    Pengguna siswa <strong><?= $total_siswa ?></strong>
    <?php if (is_superadmin()): ?>
        · <a href="<?= BASE_URL ?>/superadmin/index.php" class="link">Kelola staf &amp; admin &rarr;</a>
    <?php endif; ?>
</p>

<!-- Tabel semua laporan + filter + pencarian + hapus massal. -->
<div class="card">
    <div class="card-head wrap">
        <form method="GET" class="filter-form" aria-label="Filter laporan">
            <?php if ($cari !== ''): ?><input type="hidden" name="q" value="<?= e($cari) ?>"><?php endif; ?>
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
            <input type="text" name="q" placeholder="Cari judul / lokasi / tiket / nama..." value="<?= e($cari) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search', 15) ?> Cari</button>
            <?php if ($cari !== ''): ?><a href="?<?= http_build_query(array_filter(['status' => $filter, 'jenis' => $filter_jenis])) ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <!-- Toolbar hapus massal (di luar form tabel — diisi JS) -->
    <form method="POST" id="bulkForm" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="_bulk_hapus" value="1">
        <div id="bulkIds"></div>
    </form>
    <div id="bulkBar" class="bulk-bar" hidden>
        <span id="bulkCount" class="bulk-count">0 dipilih</span>
        <div class="bulk-actions">
            <button type="button" class="btn btn-sm btn-danger" id="bulkHapus"><?= icon('trash', 14) ?> Hapus terpilih</button>
            <button type="button" class="btn btn-sm btn-outline" onclick="clearBulk()">Batal</button>
        </div>
    </div>

    <?php if ($laporan->num_rows === 0): ?>
        <div class="empty-state"><span><?= icon('inbox', 44) ?></span><p>Belum ada laporan yang cocok.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table-laporan" id="laporanTable">
                <thead><tr><th style="width:38px"><input type="checkbox" id="bulkAll" title="Pilih semua di halaman ini"></th><th>No. Tiket</th><th>Judul / Lokasi</th><th>Pelapor</th><th>Kategori</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($row = $laporan->fetch_assoc()): ?>
                    <tr>
                        <td class="bulk-cell"><input type="checkbox" class="bulk-check" value="<?= (int)$row['id'] ?>" aria-label="Pilih <?= e($row['no_tiket']) ?>"></td>
                        <td><code><?= e($row['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td>
                            <strong><?= e(mb_strimwidth($row['judul'], 0, 38, '…')) ?></strong><br>
                            <?= badge_jenis($row['jenis']) ?>
                        </td>
                        <td>
                            <?= e($row['pelapor']) ?><br>
                            <small class="meta"><?= e($row['nis']) ?></small>
                            <?php if ((int)$row['anonim'] === 1): ?><br><span class="badge badge-secondary"><?= icon('eye-off', 11) ?> Anonim</span><?php endif; ?>
                        </td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                        <td><?= badge_status($row['status']) ?></td>
                        <td>
                            <div class="aksi-row">
                                <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/detail.php?id=<?= (int)$row['id'] ?>"><?= icon('message-circle', 14) ?> Detail</a>
                                <form method="POST" class="inline-form"
                                      onsubmit="return confirm('Hapus laporan <?= e(addslashes($row['no_tiket'])) ?> beserta foto & tanggapan? Tidak bisa dikembalikan.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_hapus_laporan" value="1">
                                    <input type="hidden" name="laporan_id" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus laporan beserta tanggapan & foto"><?= icon('trash', 14) ?></button>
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
            <a class="btn btn-sm btn-outline" href="<?= e(apage(max(1, $page - 1))) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>‹ Sebelumnya</a>
            <?php for ($p = max(1, $page - 2); $p <= min($total_pages, $page + 2); $p++): ?><a href="<?= e(apage($p)) ?>" class="page-num <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a><?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(apage(min($total_pages, $page + 1))) ?>" <?= $page >= $total_pages ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Selanjutnya ›</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
/* ============================================================
   JS PANEL ADMIN — PILIH MASSAL
   Mengatur checkbox "pilih semua", menghitung jumlah dipilih,
   menampilkan toolbar hapus, dan mengirim id terpilih ke form.
   ============================================================ */
(function () {
    function q(id) { return document.getElementById(id); }
    function checks() { return document.querySelectorAll('.bulk-check'); }
    // Kumpulkan id laporan yang checkbox-nya dicentang.
    function selected() {
        var ids = [];
        checks().forEach(function (c) { if (c.checked) ids.push(c.value); });
        return ids;
    }
    // Perbarui toolbar, jumlah "dipilih", dan status pilih-semua.
    function refresh() {
        var bar = q('bulkBar');
        var countEl = q('bulkCount');
        var all = q('bulkAll');
        var ids = selected();
        var n = ids.length;
        if (bar) bar.hidden = n === 0;
        if (countEl) countEl.textContent = n + ' dipilih';
        if (all) {
            var total = checks().length;
            all.checked = total > 0 && n === total;
            all.indeterminate = n > 0 && n < total;
        }
        document.querySelectorAll('#laporanTable tbody tr').forEach(function (tr) {
            var cb = tr.querySelector('.bulk-check');
            tr.classList.toggle('row-selected', cb && cb.checked);
        });
    }
    window.clearBulk = function () {
        checks().forEach(function (c) { c.checked = false; });
        var all = q('bulkAll');
        if (all) { all.checked = false; all.indeterminate = false; }
        refresh();
    };
    // Delegation sekali saja untuk checkbox baris
    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('bulk-check')) refresh();
    });
    // Pasang ulang listener setelah live search mengganti isi kartu.
    function bind() {
        var all = q('bulkAll');
        if (all && all.dataset.bulkBound !== '1') {
            all.dataset.bulkBound = '1';
            all.addEventListener('change', function () {
                var on = all.checked;
                checks().forEach(function (c) { c.checked = on; });
                refresh();
            });
        }
        var btnHapus = q('bulkHapus');
        if (btnHapus && btnHapus.dataset.bulkBound !== '1') {
            btnHapus.dataset.bulkBound = '1';
            btnHapus.addEventListener('click', function () {
                var ids = selected();
                if (!ids.length) { showToast('Pilih minimal 1 laporan dulu.', 'error'); return; }
                showConfirm('Hapus ' + ids.length + ' laporan terpilih beserta foto & tanggapan? Tidak bisa dikembalikan.', {
                    okLabel: 'Ya, hapus', cancelLabel: 'Batal', type: 'error'
                }).then(function (ok) {
                    if (!ok) return;
                    var wrap = q('bulkIds');
                    var form = q('bulkForm');
                    if (!wrap || !form) return;
                    wrap.innerHTML = '';
                    ids.forEach(function (id) {
                        var inp = document.createElement('input');
                        inp.type = 'hidden'; inp.name = 'bulk_ids[]'; inp.value = id;
                        wrap.appendChild(inp);
                    });
                    form.submit();
                });
            });
        }
        refresh();
    }
    document.addEventListener('sapa:hasil-diupdate', bind);
    bind();
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
