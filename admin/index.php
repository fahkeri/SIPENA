<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();

// Helper hapus fisik + baris laporan (dipakai hapus satuan & bulk)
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

// Aksi: aksi massal (bulk) — ubah status / hapus beberapa laporan sekaligus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_bulk'])) {
    csrf_check_or_die();
    $ids = array_map('intval', $_POST['bulk_ids'] ?? []);
    $ids = array_values(array_filter($ids, fn($v) => $v > 0));
    $aksi_bulk = $_POST['bulk_aksi'] ?? '';
    if (!$ids) {
        set_flash('error', 'Pilih minimal 1 laporan dulu.');
        header('Location: ' . BASE_URL . '/admin/index.php?' . http_build_query($_GET)); exit;
    }
    if ($aksi_bulk === 'hapus') {
        $n = hapus_laporan_ids($koneksi, $ids);
        set_flash('success', $n . ' laporan dihapus.');
        $qs = $_GET; unset($qs['page']);
        header('Location: ' . BASE_URL . '/admin/index.php' . ($qs ? '?' . http_build_query($qs) : '')); exit;
    }
    if (in_array($aksi_bulk, ['Menunggu','Diproses','Selesai'], true)) {
        $n = 0;
        foreach ($ids as $lap_id) {
            $stmt = $koneksi->prepare('UPDATE laporan SET status=? WHERE id=?');
            $stmt->bind_param('si', $aksi_bulk, $lap_id);
            $stmt->execute(); if ($stmt->affected_rows > 0) $n++; $stmt->close();
            // notif bulk (ringan): satu untuk tiap laporan biar pelapor tahu status massal
            $rk = $koneksi->prepare('SELECT user_id, no_tiket FROM laporan WHERE id=? LIMIT 1');
            $rk->bind_param('i', $lap_id); $rk->execute();
            if ($r = $rk->get_result()->fetch_assoc()) {
                kirim_notifikasi($koneksi, (int)$r['user_id'], 'Status laporan ' . $r['no_tiket'] . ' → ' . $aksi_bulk, 'Diubah admin via aksi massal.', BASE_URL . '/detail_laporan.php?id=' . $lap_id);
            }
            $rk->close();
        }
        set_flash('success', $n . ' laporan diubah ke "' . $aksi_bulk . '".');
        header('Location: ' . BASE_URL . '/admin/index.php?' . http_build_query($_GET)); exit;
    }
    set_flash('error', 'Aksi bulk tidak dikenali.');
    header('Location: ' . BASE_URL . '/admin/index.php?' . http_build_query($_GET)); exit;
}

// Aksi: hapus laporan satuan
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['laporan_id'], $_POST['status'])) {
    csrf_check_or_die();
    $status_baru = $_POST['status'];
    $laporan_id  = (int)$_POST['laporan_id'];
    if (in_array($status_baru, ['Menunggu', 'Diproses', 'Selesai'], true)) {
        $stmt = $koneksi->prepare('UPDATE laporan SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status_baru, $laporan_id);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Status diubah menjadi "' . $status_baru . '".');
    }
    header('Location: ' . BASE_URL . '/admin/index.php?' . http_build_query($_GET));
    exit;
}

$stat = $koneksi->query("SELECT COUNT(*) AS total, SUM(status='Menunggu') AS menunggu, SUM(status='Diproses') AS diproses, SUM(status='Selesai') AS selesai FROM laporan")->fetch_assoc();
$total_siswa = $koneksi->query("SELECT COUNT(*) AS n FROM users WHERE role='siswa'")->fetch_assoc()['n'];

$filter = $_GET['status'] ?? '';
$cari   = trim($_GET['q'] ?? '');
$daftar_status = ['Menunggu','Diproses','Selesai'];

// Pagination admin
$page = max(1,(int)($_GET['page']??1));
$per_page = 12;

// Hitung total untuk pagination
$cnt_sql = "SELECT COUNT(*) AS n FROM laporan l JOIN users u ON u.id=l.user_id WHERE 1=1";
$cnt_params=[]; $cnt_types='';
if (in_array($filter,$daftar_status,true)) { $cnt_sql.=" AND l.status=?"; $cnt_params[]=$filter; $cnt_types.='s'; }
if ($cari!=='') { $cnt_sql.=" AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)"; $like="%$cari%"; $cnt_params[]=$like; $cnt_params[]=$like; $cnt_params[]=$like; $cnt_types.='sss'; }
$cs=$koneksi->prepare($cnt_sql);
if($cnt_params) $cs->bind_param($cnt_types,...$cnt_params);
$cs->execute(); $total_rows=(int)$cs->get_result()->fetch_assoc()['n']; $cs->close();
$total_pages=max(1,(int)ceil($total_rows/$per_page));
if($page>$total_pages) $page=$total_pages;
$offset=($page-1)*$per_page;

$sql = "SELECT l.*, k.nama AS kategori, u.nama AS pelapor, u.nis FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE 1=1";
$params=[]; $types='';
if (in_array($filter,$daftar_status,true)) { $sql.=" AND l.status=?"; $params[]=$filter; $types.='s'; }
if ($cari!=='') { $sql.=" AND (l.judul LIKE ? OR l.no_tiket LIKE ? OR u.nama LIKE ?)"; $like="%$cari%"; $params[]=$like; $params[]=$like; $params[]=$like; $types.='sss'; }
$sql.=" ORDER BY FIELD(l.status,'Menunggu','Diproses','Selesai'), l.created_at DESC LIMIT ? OFFSET ?";
$params[]=$per_page; $params[]=$offset; $types.='ii';
$stmt=$koneksi->prepare($sql);
if($params) $stmt->bind_param($types,...$params);
$stmt->execute(); $laporan=$stmt->get_result();

function apage($p){ $qs=$_GET; $qs['page']=$p; return '?'.http_build_query($qs); }

$PAGE_TITLE='Panel Admin';
$ACTIVE_MENU='admin';
require __DIR__.'/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('tool',26) ?> Panel Admin</h1>
        <p><?= (int)$total_rows ?> laporan · Kelola & tanggapi aspirasi warga sekolah.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/admin/pengguna.php" class="btn btn-outline"><?= icon('users',16) ?> Kelola Pengguna</a>
        <a href="<?= BASE_URL ?>/admin/kategori.php" class="btn btn-outline"><?= icon('sliders',16) ?> Kelola Kategori</a>
        <button class="btn btn-primary" onclick="window.print()"><?= icon('file-text',16) ?> Cetak</button>
    </div>
</div>

<div class="stat-grid dashboard-stats">
    <div class="stat-card stat-total"><span class="stat-icon"><?= icon('file-text',22) ?></span><span class="stat-num"><?= (int)$stat['total'] ?></span><span class="stat-label">Total Laporan</span></div>
    <div class="stat-card stat-menunggu"><span class="stat-icon"><?= icon('clock',22) ?></span><span class="stat-num"><?= (int)$stat['menunggu'] ?></span><span class="stat-label">Menunggu</span></div>
    <div class="stat-card stat-diproses"><span class="stat-icon"><?= icon('refresh-cw',22) ?></span><span class="stat-num"><?= (int)$stat['diproses'] ?></span><span class="stat-label">Diproses</span></div>
    <div class="stat-card stat-selesai"><span class="stat-icon"><?= icon('users',22) ?></span><span class="stat-num"><?= (int)$total_siswa ?></span><span class="stat-label">Pengguna Siswa</span></div>
</div>

<div class="card">
    <div class="card-head wrap">
        <div class="filter-tabs">
            <a href="?<?= http_build_query(array_merge($_GET,['status'=>'','page'=>1])) ?>" class="tab <?= $filter===''?'active':'' ?>">Semua (<?= (int)$total_rows ?>)</a>
            <?php foreach($daftar_status as $s): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['status'=>$s,'page'=>1])) ?>" class="tab <?= $filter===$s?'active':'' ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="GET" class="search-form">
            <?php if($filter): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari judul / tiket / nama..." value="<?= e($cari) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search',15) ?> Cari</button>
            <?php if($cari!==''): ?><a href="?<?= $filter? 'status='.urlencode($filter):'' ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <!-- Toolbar aksi massal (di luar form tabel — diisi JS) -->
    <form method="POST" id="bulkForm" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="_bulk" value="1">
        <input type="hidden" name="bulk_aksi" id="bulkAksiHidden" value="">
        <div id="bulkIds"></div>
    </form>
    <div id="bulkBar" class="bulk-bar" hidden>
        <span id="bulkCount" class="bulk-count">0 dipilih</span>
        <div class="bulk-actions">
            <select id="bulkAksi" required>
                <option value="">— Aksi massal —</option>
                <option value="Menunggu">Ubah → Menunggu</option>
                <option value="Diproses">Ubah → Diproses</option>
                <option value="Selesai">Ubah → Selesai</option>
                <option value="hapus">🗑 Hapus terpilih</option>
            </select>
            <button type="button" class="btn btn-sm btn-primary" id="bulkApply">Terapkan</button>
            <button type="button" class="btn btn-sm btn-outline" onclick="clearBulk()">Batal</button>
        </div>
    </div>

    <?php if($laporan->num_rows===0): ?>
        <div class="empty-state"><span><?= icon('inbox',44) ?></span><p>Belum ada laporan yang cocok.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="laporanTable">
                <thead><tr><th style="width:38px"><input type="checkbox" id="bulkAll" title="Pilih semua di halaman ini"></th><th>No. Tiket</th><th>Judul</th><th>Pelapor</th><th>Kategori</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while($row=$laporan->fetch_assoc()): ?>
                    <tr>
                        <td class="bulk-cell"><input type="checkbox" class="bulk-check" value="<?= (int)$row['id'] ?>" aria-label="Pilih <?= e($row['no_tiket']) ?>"></td>
                        <td><code><?= e($row['no_tiket']) ?></code><br><small class="meta"><?= e(waktu_lalu($row['created_at'])) ?></small></td>
                        <td><strong><?= e(mb_strimwidth($row['judul'],0,38,'…')) ?></strong></td>
                        <td><?= e($row['pelapor']) ?><br><small class="meta"><?= e($row['nis']) ?></small></td>
                        <td><span class="chip" style="font-size:.78rem"><?= e($row['kategori']) ?></span></td>
                        <td><?= date('d M Y',strtotime($row['created_at'])) ?></td>
                        <td><?= badge_status($row['status']) ?><br><?= badge_visibilitas($row['visibilitas'] ?? 'privat') ?></td>
                        <td>
                            <div class="aksi-stack">
                                <form method="POST" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="laporan_id" value="<?= (int)$row['id'] ?>">
                                    <select name="status" onchange="this.form.submit()" title="Ubah status cepat">
                                        <?php foreach($daftar_status as $s): ?><option value="<?= $s ?>" <?= $row['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
                                    </select>
                                </form>
                                <div class="aksi-row">
                                    <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/admin/detail.php?id=<?= (int)$row['id'] ?>"><?= icon('message-circle',14) ?> Tanggapi</a>
                                    <form method="POST" class="inline-form"
                                          onsubmit="return confirm('Hapus laporan <?= e(addslashes($row['no_tiket'])) ?> beserta foto & tanggapan? Tidak bisa dikembalikan.')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="_hapus_laporan" value="1">
                                        <input type="hidden" name="laporan_id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus laporan beserta tanggapan & foto"><?= icon('trash',14) ?> Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if($total_pages>1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(apage(max(1,$page-1))) ?>" <?= $page<=1?'style="pointer-events:none;opacity:.5"':'' ?>>‹ Sebelumnya</a>
            <?php for($p=max(1,$page-2);$p<=min($total_pages,$page+2);$p++): ?><a href="<?= e(apage($p)) ?>" class="page-num <?= $p===$page?'active':'' ?>"><?= $p ?></a><?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(apage(min($total_pages,$page+1))) ?>" <?= $page>=$total_pages?'style="pointer-events:none;opacity:.5"':'' ?>>Selanjutnya ›</a>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
(function () {
    var all = document.getElementById('bulkAll');
    var checks = function () { return document.querySelectorAll('.bulk-check'); };
    var bar = document.getElementById('bulkBar');
    var countEl = document.getElementById('bulkCount');
    var bulkForm = document.getElementById('bulkForm');
    var bulkIdsWrap = document.getElementById('bulkIds');
    var bulkAksiHidden = document.getElementById('bulkAksiHidden');
    var bulkAksi = document.getElementById('bulkAksi');
    function selected() {
        var ids = [];
        checks().forEach(function (c) { if (c.checked) ids.push(c.value); });
        return ids;
    }
    function refresh() {
        var ids = selected();
        var n = ids.length;
        bar.hidden = n === 0;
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
        if (all) { all.checked = false; all.indeterminate = false; }
        refresh();
    };
    if (all) all.addEventListener('change', function () {
        var on = all.checked;
        checks().forEach(function (c) { c.checked = on; });
        refresh();
    });
    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('bulk-check')) refresh();
    });
    var apply = document.getElementById('bulkApply');
    if (apply) apply.addEventListener('click', function () {
        var ids = selected();
        if (!ids.length) { showToast('Pilih minimal 1 laporan dulu.', 'error'); return; }
        var aksi = bulkAksi ? bulkAksi.value : '';
        if (!aksi) { showToast('Pilih aksi massal dulu.', 'error'); return; }
        var label = bulkAksi.options[bulkAksi.selectedIndex].textContent.trim();
        var msg = (aksi === 'hapus')
            ? 'Hapus ' + ids.length + ' laporan terpilih beserta foto & tanggapan? Tidak bisa dikembalikan.'
            : label + ' untuk ' + ids.length + ' laporan?';
        showConfirm(msg, { okLabel: (aksi === 'hapus' ? 'Ya, hapus' : 'Ya, terapkan'), cancelLabel: 'Batal', type: (aksi === 'hapus' ? 'error' : 'info') }).then(function (ok) {
            if (!ok) return;
            bulkIdsWrap.innerHTML = '';
            ids.forEach(function (id) {
                var inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'bulk_ids[]'; inp.value = id;
                bulkIdsWrap.appendChild(inp);
            });
            bulkAksiHidden.value = aksi;
            bulkForm.submit();
        });
    });
    refresh();
})();
</script>

<?php require __DIR__.'/../includes/footer.php'; ?>
