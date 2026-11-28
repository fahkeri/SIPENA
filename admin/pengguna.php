<?php
/* ============================================================
   FILE: admin/pengguna.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Kelola akun SISWA: setujui pendaftar, ban/unban, kick,
   dan hapus akun permanen. Akun staf dikelola di superadmin.

   AKSI POST (name="aksi")
   approve -> status_akun = approved
   reject  -> hapus pendaftar pending + fotonya
   ban     -> status_ban = banned + alasan
   unban   -> aktif lagi
   kick    -> kirim notifikasi agar user re-login
   hapus   -> hapus akun + semua laporan + file foto (harus ketik NIS)

   VARIABEL PENTING
   $id_target   : id user yang sedang dimoderasi
   $target      : data user target
   $daftar_pengguna : 6 user pada halaman aktif
   ============================================================ */
require __DIR__ . '/../config/koneksi.php';
wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $id_target = (int)($_POST['user_id'] ?? 0);
    $jenis_aksi = $_POST['aksi'] ?? '';
    if ($id_target === (int)($_SESSION['user_id'])) {
        set_flash('error', 'Kamu tidak bisa memoderasi akunmu sendiri.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
    }
    $t = $koneksi->prepare('SELECT id, nis, nama, role, status_ban, banned_reason, status_akun FROM users WHERE id=? LIMIT 1');
    $t->bind_param('i', $id_target);
    $t->execute();
    $target = $t->get_result()->fetch_assoc();
    $t->close();

    if (!$target) {
        set_flash('error', 'User tidak ditemukan.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
    }
    if ($target['role'] !== 'siswa') {
        set_flash('error', 'Halaman ini hanya untuk akun siswa. Akun staf dikelola superadmin.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
    }

    // AKSI: ban akun + simpan alasan (maks 200 karakter).
    if ($jenis_aksi === 'ban') {
        $alasan = trim((string)($_POST['alasan'] ?? ''));
        if (mb_strlen($alasan) > 200) $alasan = mb_substr($alasan, 0, 200);
        $stmt = $koneksi->prepare("UPDATE users SET status_ban='banned', banned_at=NOW(), banned_reason=? WHERE id=?");
        $stmt->bind_param('si', $alasan, $id_target);
        $stmt->execute(); $stmt->close();
        kirim_notifikasi($koneksi, $id_target, 'Akun kamu diban oleh admin', $alasan !== '' ? $alasan : 'Hubungi admin untuk banding.', url_auth('login'));
        set_flash('success', 'Akun ' . $target['nama'] . ' (' . $target['nis'] . ') dibanned.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;

    // AKSI: cabut ban.
    } elseif ($jenis_aksi === 'unban') {
        $stmt = $koneksi->prepare("UPDATE users SET status_ban='aktif', banned_at=NULL, banned_reason=NULL WHERE id=?");
        $stmt->bind_param('i', $id_target);
        $stmt->execute(); $stmt->close();
        kirim_notifikasi($koneksi, $id_target, 'Ban dicabut — akun aktif lagi', 'Kamu sudah bisa login kembali.', url_auth('login'));
        set_flash('success', 'Ban dicabut. ' . $target['nama'] . ' sudah bisa login lagi.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;

    // AKSI: setujui pendaftar pending.
    } elseif ($jenis_aksi === 'approve') {
        if (($target['status_akun'] ?? 'approved') !== 'pending') {
            set_flash('error', 'Akun sudah berstatus approved.');
            header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
        }
        $stmt = $koneksi->prepare("UPDATE users SET status_akun='approved' WHERE id=?");
        $stmt->bind_param('i', $id_target); $stmt->execute(); $stmt->close();
        kirim_notifikasi($koneksi, $id_target, 'Akun kamu di-approve!', 'Sekarang kamu bisa login dan membuat laporan.', url_auth('login'));
        set_flash('success', 'Akun ' . $target['nama'] . ' (' . $target['nis'] . ') di-approve. User sudah bisa login.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
    // AKSI: tolak pendaftar pending + hapus akun & fotonya.
    } elseif ($jenis_aksi === 'reject') {
        if (($target['status_akun'] ?? 'approved') !== 'pending') {
            set_flash('error', 'Hanya akun pending yang bisa di-reject.');
            header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
        }
        $fotos = $koneksi->prepare('SELECT foto FROM laporan WHERE user_id=? AND foto IS NOT NULL');
        $fotos->bind_param('i', $id_target); $fotos->execute();
        $resF = $fotos->get_result();
        $toDel = [];
        while ($r = $resF->fetch_assoc()) if (!empty($r['foto'])) $toDel[] = basename($r['foto']);
        $fotos->close();
        $koneksi->query('DELETE FROM notifikasi WHERE user_id=' . (int)$id_target);
        $del = $koneksi->prepare('DELETE FROM users WHERE id=?');
        $del->bind_param('i', $id_target); $del->execute(); $del->close();
        foreach ($toDel as $fn) { $p = __DIR__ . '/../uploads/' . $fn; if (is_file($p)) @unlink($p); }
        set_flash('success', 'Pendaftar ' . $target['nama'] . ' (' . $target['nis'] . ') di-reject & akun dihapus.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
    // AKSI: kick (paksa user login ulang lewat notifikasi).
    } elseif ($jenis_aksi === 'kick') {
        kirim_notifikasi($koneksi, $id_target, 'Kamu di-kick oleh admin', 'Sesi kamu dipaksa logout. Silakan login ulang.', url_auth('login'));
        set_flash('success', 'Kick terkirim ke ' . $target['nama'] . '. User akan dipaksa re-login di request berikutnya.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;

    // AKSI: hapus akun permanen (wajib ketik NIS sebagai konfirmasi).
    } elseif ($jenis_aksi === 'hapus') {
        $konf = trim((string)($_POST['konfirmasi'] ?? ''));
        if ($konf !== $target['nis']) {
            set_flash('error', 'Konfirmasi gagal: ketik NIS "' . $target['nis'] . '" dengan benar untuk menghapus.');
            header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
        }
        $fotos = $koneksi->prepare('SELECT foto FROM laporan WHERE user_id=? AND foto IS NOT NULL');
        $fotos->bind_param('i', $id_target); $fotos->execute();
        $resF = $fotos->get_result();
        $toDel = [];
        while ($r = $resF->fetch_assoc()) if (!empty($r['foto'])) $toDel[] = basename($r['foto']);
        $fotos->close();
        $koneksi->query('DELETE FROM notifikasi WHERE user_id=' . (int)$id_target);
        $del = $koneksi->prepare('DELETE FROM users WHERE id=?');
        $del->bind_param('i', $id_target); $del->execute(); $del->close();
        foreach ($toDel as $fn) { $p = __DIR__ . '/../uploads/' . $fn; if (is_file($p)) @unlink($p); }
        set_flash('success', 'Akun ' . $target['nama'] . ' (' . $target['nis'] . ') dihapus permanen.');
        header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
    }

    set_flash('error', 'Aksi tidak dikenali.');
    header('Location: ' . BASE_URL . '/admin/pengguna.php'); exit;
}

// ============================================================
// DAFTAR PENGGUNA: pencarian, filter status, pagination
// ============================================================
$q = trim((string)($_GET['q'] ?? ''));
$filter_ban = $_GET['ban'] ?? '';
$where = " WHERE role='siswa'";
$params = []; $types = '';
if ($q !== '') {
    $where .= " AND (u.nis LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)";
    $like = "%$q%";
    $params[] = $like; $params[] = $like; $params[] = $like; $types .= 'sss';
}
if ($filter_ban === 'banned') $where .= " AND u.status_ban='banned'";
elseif ($filter_ban === 'aktif') $where .= " AND u.status_ban='aktif'";
elseif ($filter_ban === 'pending') $where .= " AND u.status_akun='pending'";

// Pagination: 6 pengguna per halaman (grid 2 kolom jadi penuh).
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 6;
$count_sql = "SELECT COUNT(*) AS n FROM users u" . $where;
$stmt = $koneksi->prepare($count_sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_rows = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

$sql = "SELECT u.*, (SELECT COUNT(*) FROM laporan l WHERE l.user_id=u.id) AS jml_laporan,
               (SELECT MAX(l.created_at) FROM laporan l WHERE l.user_id=u.id) AS lapor_terakhir
        FROM users u" . $where;
$sql .= " ORDER BY (u.status_akun='pending') DESC, u.status_ban DESC, u.banned_at DESC, u.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';
$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$daftar_pengguna = $stmt->get_result();

function upage($p) {
    $qs = $_GET; $qs['page'] = $p;
    return '?' . http_build_query($qs);
}

$PAGE_TITLE = 'Kelola Pengguna';
$ACTIVE_MENU = 'pengguna';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('users',26) ?> Kelola Pengguna</h1>
        <p>Hanya akun siswa yang tampil di sini · akun staf dikelola superadmin</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline"><?= icon('arrow-left',16) ?> Panel Laporan</a>
        <a href="<?= BASE_URL ?>/admin/kategori.php" class="btn btn-outline"><?= icon('sliders',16) ?> Kelola Kategori</a>
    </div>
</div>

<div class="card">
    <div class="card-head wrap">
        <form method="GET" class="filter-form" aria-label="Filter pengguna">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <label class="filter-field">
                <span>Status akun</span>
                <select name="ban" onchange="this.form.submit()">
                    <option value="" <?= $filter_ban === '' ? 'selected' : '' ?>>Semua</option>
                    <option value="pending" <?= $filter_ban === 'pending' ? 'selected' : '' ?>>Menunggu Approval</option>
                    <option value="aktif" <?= $filter_ban === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="banned" <?= $filter_ban === 'banned' ? 'selected' : '' ?>>Banned</option>
                </select>
            </label>
            <noscript><button type="submit" class="btn btn-sm btn-outline">Terapkan</button></noscript>
        </form>
        <form method="GET" class="search-form">
            <?php if ($filter_ban !== ''): ?><input type="hidden" name="ban" value="<?= e($filter_ban) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari NIS / nama / email..." value="<?= e($q) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search',15) ?> Cari</button>
            <?php if ($q !== ''): ?><a href="?<?= $filter_ban ? 'ban='.urlencode($filter_ban) : '' ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <p class="meta" style="margin-bottom:14px"><?= $total_rows ?> pengguna · Halaman <?= $page ?>/<?= $total_pages ?></p>

    <?php if ($daftar_pengguna->num_rows === 0): ?>
        <div class="empty-state"><span><?= icon('users',44) ?></span><p>Tidak ada pengguna yang cocok.</p></div>
    <?php else: ?>
        <!-- GRID KARTU PENGGUNA — konsisten dengan desain card yang sudah ada -->
        <div class="user-grid">
        <?php while ($pengguna = $daftar_pengguna->fetch_assoc()):
                $isBanned = ($pengguna['status_ban'] ?? 'aktif') === 'banned';
                $isPending = ($pengguna['status_akun'] ?? 'approved') === 'pending';
            ?>
            <div class="user-card<?= $isBanned ? ' banned' : '' ?><?= $isPending ? ' pending' : '' ?>">
                <div class="user-card-head">
                    <span class="user-card-avatar"><?= e(avatar_huruf($pengguna['nama'])) ?></span>
                    <div class="user-card-name">
                        <strong><?= e($pengguna['nama']) ?></strong>
                        <small class="meta">NIS <code><?= e($pengguna['nis']) ?></code> · <?= e($pengguna['email']) ?></small>
                        <small class="meta"><?= date('d M Y', strtotime($pengguna['created_at'])) ?> · <span class="badge badge-secondary"><?= (int)$pengguna['jml_laporan'] ?> laporan</span>
                        <?php if ($pengguna['lapor_terakhir']): ?> · <?= e(waktu_lalu($pengguna['lapor_terakhir'])) ?><?php endif; ?></small>
                    </div>
                    <?php if ($isPending): ?>
                        <span class="badge badge-warning">Menunggu Approval</span>
                    <?php else: ?>
                        <span class="badge user-card-badge <?= $isBanned ? 'badge-danger' : 'badge-success' ?>"><?= $isBanned ? 'BANNED' : 'Aktif' ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($isPending): ?>
                    <div class="alert alert-warning" style="margin:12px 0 0;padding:10px 14px;font-size:.85rem">Pendaftar baru — butuh approval sebelum bisa login &amp; buat laporan.</div>
                <?php endif; ?>
                <?php if ($isBanned): ?>
                    <div class="alert <?= $isBanned ? 'alert-error' : 'alert-success' ?>" style="margin:12px 0 0;padding:10px 14px;font-size:.85rem">
                        <?php if (!empty($pengguna['banned_reason'])): ?><strong>Alasan:</strong> <?= e($pengguna['banned_reason']) ?><br><?php endif; ?>
                        <span class="meta">Di-ban <?= $pengguna['banned_at'] ? e(waktu_lalu($pengguna['banned_at'])) : '' ?></span>
                    </div>
                <?php endif; ?>

                <div class="user-actions">
                    <?php if ($isPending): ?>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Approve <?= e(addslashes($pengguna['nama'])) ?>?')">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$pengguna['id'] ?>"><input type="hidden" name="aksi" value="approve">
                            <button class="btn btn-sm btn-primary"><?= icon('check-circle',14) ?> Approve</button>
                        </form>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Reject & hapus pendaftar <?= e(addslashes($pengguna['nama'])) ?>?')">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$pengguna['id'] ?>"><input type="hidden" name="aksi" value="reject">
                            <button class="btn btn-sm btn-danger"><?= icon('x',14) ?> Reject</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$isPending): ?>
                    <?php if (!$isBanned): ?>
                        <button type="button" class="btn btn-sm btn-danger" onclick="openBanModal(<?= (int)$pengguna['id'] ?>, '<?= e(addslashes($pengguna['nama'])) ?>', '<?= e(addslashes($pengguna['nis'])) ?>')"><?= icon('shield',14) ?> Ban</button>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Kick <?= e(addslashes($pengguna['nama'])) ?>? Sesi aktif akan diminta re-login.')">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$pengguna['id'] ?>"><input type="hidden" name="aksi" value="kick">
                            <button class="btn btn-sm btn-outline"><?= icon('log-out',14) ?> Kick</button>
                        </form>
                    <?php else: ?>
                        <form method="POST" class="inline-form" onsubmit="return confirm('Cabut ban <?= e(addslashes($pengguna['nama'])) ?>?')">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$pengguna['id'] ?>"><input type="hidden" name="aksi" value="unban">
                            <button class="btn btn-sm btn-primary"><?= icon('check-circle',14) ?> Unban</button>
                        </form>
                    <?php endif; ?>
                    <?php endif; ?>

                    <button type="button" class="btn btn-sm btn-outline" style="color:var(--danger);border-color:#fecaca" onclick="openDeleteModal(<?= (int)$pengguna['id'] ?>, '<?= e(addslashes($pengguna['nama'])) ?>', '<?= e(addslashes($pengguna['nis'])) ?>')"><?= icon('trash',14) ?> Hapus Akun</button>
                </div>
            </div>
        <?php endwhile; ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(upage(max(1, $page - 1))) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>&lt; Sebelumnya</a>
            <?php for ($p = max(1, $page - 2); $p <= min($total_pages, $page + 2); $p++): ?>
                <a href="<?= e(upage($p)) ?>" class="page-num <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(upage(min($total_pages, $page + 1))) ?>" <?= $page >= $total_pages ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Selanjutnya &gt;</a>
        </div>
        <?php endif; ?>

        <p class="meta" style="margin-top:14px">Kick = paksa re-login. Hapus Akun butuh ketik NIS & tidak bisa dibatalkan (file foto ikut kehapus).</p>
    <?php endif; ?>
</div>

<!-- Modal Ban: isi alasan sebelum kirim -->
<div id="banModal" class="modal" hidden>
    <div class="modal-backdrop" onclick="closeBanModal()"></div>
    <div class="modal-box">
        <h2><?= icon('shield',20) ?> Ban Akun</h2>
        <p class="meta" id="banModalInfo">—</p>
        <form method="POST" id="banForm" class="form" style="margin-top:14px">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" id="banUid" value="">
            <input type="hidden" name="aksi" value="ban">
            <div class="form-group">
                <label for="banAlasan">Alasan ban <small>(opsional, maks 200 huruf — tampil saat user coba login)</small></label>
                <textarea id="banAlasan" name="alasan" rows="3" maxlength="200" placeholder="Contoh: spam laporan / bahasa kasar..."></textarea>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline" onclick="closeBanModal()">Batal</button>
                <button type="submit" class="btn btn-danger"><?= icon('shield',16) ?> Ya, Ban</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus Akun: konfirmasi NIS -->
<div id="delModal" class="modal" hidden>
    <div class="modal-backdrop" onclick="closeDelModal()"></div>
    <div class="modal-box modal-danger">
        <h2><?= icon('alert-triangle',20) ?> Hapus Akun Permanen</h2>
        <p class="meta" id="delModalInfo">—</p>
        <p class="alert alert-error" style="margin-top:12px">Akun + semua laporan & file fotonya ikut terhapus. Tidak bisa dibatalkan!</p>
        <form method="POST" id="delForm" class="form" style="margin-top:12px">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" id="delUid" value="">
            <input type="hidden" name="aksi" value="hapus">
            <div class="form-group">
                <label for="delKonfirmasi">Ketik NIS untuk konfirmasi</label>
                <input type="text" id="delKonfirmasi" name="konfirmasi" required autocomplete="off" placeholder="Ketik NIS di sini">
                <small class="meta" id="delHint"></small>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline" onclick="closeDelModal()">Batal</button>
                <button type="submit" class="btn btn-danger"><?= icon('trash',16) ?> Ya, Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

<script>
/* ============================================================
   JS MODAL BAN & HAPUS AKUN
   - openBanModal()  : isi id user, tampilkan modal, fokus ke alasan.
   - openDeleteModal(): isi id user, minta ketik NIS untuk konfirmasi.
   - Form hapus dicek ulang di JS supaya NIS harus sama persis.
   ============================================================ */
function openBanModal(uid, nama, nis) {
    document.getElementById('banUid').value = uid;
    document.getElementById('banModalInfo').textContent = nama + ' (' + nis + ') — tidak bisa login sampai di-unban.';
    document.getElementById('banModal').hidden = false;
    setTimeout(function(){ document.getElementById('banAlasan').focus(); }, 50);
}
function closeBanModal() { document.getElementById('banModal').hidden = true; }
// Buka modal hapus: tampilkan NIS yang harus diketik ulang.
function openDeleteModal(uid, nama, nis) {
    document.getElementById('delUid').value = uid;
    document.getElementById('delModalInfo').textContent = nama + ' (' + nis + ')';
    document.getElementById('delHint').textContent = 'Ketik persis: ' + nis;
    document.getElementById('delKonfirmasi').value = '';
    document.getElementById('delKonfirmasi').placeholder = 'Ketik NIS: ' + nis;
    document.getElementById('delModal').hidden = false;
    setTimeout(function(){ document.getElementById('delKonfirmasi').focus(); }, 50);
}
function closeDelModal() { document.getElementById('delModal').hidden = true; }
document.addEventListener('keydown', function(e){ if (e.key === 'Escape') { closeBanModal(); closeDelModal(); }});
// Cek NIS sekali lagi sebelum form hapus benar-benar dikirim.
document.getElementById('delForm').addEventListener('submit', function (e) {
    var nisTarget = document.getElementById('delHint').textContent.replace('Ketik persis: ', '').trim();
    var nisDiketik = document.getElementById('delKonfirmasi').value.trim();
    if (nisDiketik !== nisTarget) {
        e.preventDefault();
        showToast('NIS tidak cocok. Ketik persis: ' + nisTarget, 'error');
    }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
