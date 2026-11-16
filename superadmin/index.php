<?php
require __DIR__ . '/../config/koneksi.php';
wajib_superadmin();

$staff_roles = ['petugas_validasi', 'petugas_proses', 'admin', 'superadmin'];

function jumlah_superadmin($koneksi) {
    $r = $koneksi->query("SELECT COUNT(*) AS n FROM users WHERE role='superadmin'")->fetch_assoc();
    return (int)($r['n'] ?? 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $aksi = $_POST['_aksi'] ?? '';
    $uid  = (int)($_POST['user_id'] ?? 0);
    $self = (int)$_SESSION['user_id'];

    // ---------- Tambah staf ----------
    if ($aksi === 'tambah') {
        $nis      = trim($_POST['nis'] ?? '');
        $nama     = trim($_POST['nama'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $role     = $_POST['role'] ?? '';

        if (!preg_match('/^[A-Za-z0-9]{3,20}$/', $nis)) {
            set_flash('error', 'NIS/username staf harus 3–20 huruf/angka.');
        } elseif (mb_strlen($nama) < 3) {
            set_flash('error', 'Nama minimal 3 karakter.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Email tidak valid.');
        } elseif (mb_strlen($password) < 8) {
            set_flash('error', 'Password minimal 8 karakter.');
        } elseif (!in_array($role, $staff_roles, true)) {
            set_flash('error', 'Role staf tidak valid.');
        } else {
            $cek = $koneksi->prepare("SELECT id FROM users WHERE nis=? OR email=? LIMIT 1");
            $cek->bind_param('ss', $nis, $email); $cek->execute();
            if ($cek->get_result()->num_rows > 0) {
                set_flash('error', 'NIS atau email sudah dipakai akun lain.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $koneksi->prepare("INSERT INTO users (nis, nama, email, password, role, status_akun, status_ban) VALUES (?,?,?,?,?, 'approved', 'aktif')");
                $ins->bind_param('sssss', $nis, $nama, $email, $hash, $role);
                if ($ins->execute()) set_flash('success', 'Akun staf ' . $nama . ' (' . label_role($role) . ') berhasil dibuat.');
                else set_flash('error', 'Gagal membuat akun staf.');
                $ins->close();
            }
            $cek->close();
        }
        header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
    }

    // Ambil target untuk aksi yang butuh user_id
    $t = $koneksi->prepare('SELECT id, nis, nama, role, status_ban FROM users WHERE id=? LIMIT 1');
    $t->bind_param('i', $uid); $t->execute();
    $target = $t->get_result()->fetch_assoc(); $t->close();

    if (!$target) {
        set_flash('error', 'Akun staf tidak ditemukan.');
        header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
    }

    // ---------- Ubah role ----------
    if ($aksi === 'ubah_role') {
        $role_baru = $_POST['role'] ?? '';
        if ($uid === $self) {
            set_flash('error', 'Kamu tidak bisa mengubah role akunmu sendiri.');
        } elseif (!in_array($role_baru, $staff_roles, true)) {
            set_flash('error', 'Role baru tidak valid.');
        } elseif ($target['role'] === 'superadmin' && $role_baru !== 'superadmin' && jumlah_superadmin($koneksi) <= 1) {
            set_flash('error', 'Tidak bisa menurunkan superadmin terakhir.');
        } else {
            $up = $koneksi->prepare('UPDATE users SET role=? WHERE id=?');
            $up->bind_param('si', $role_baru, $uid); $up->execute(); $up->close();
            kirim_notifikasi($koneksi, $uid, 'Role akun kamu diubah',
                'Role baru: ' . label_role($role_baru) . '.', BASE_URL . halaman_utama_role($role_baru));
            set_flash('success', 'Role ' . $target['nama'] . ' diubah menjadi ' . label_role($role_baru) . '.');
        }
        header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
    }

    // ---------- Reset password ----------
    if ($aksi === 'reset_password') {
        $baru = (string)($_POST['password_baru'] ?? '');
        if (mb_strlen($baru) < 8) {
            set_flash('error', 'Password baru minimal 8 karakter.');
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $up = $koneksi->prepare('UPDATE users SET password=? WHERE id=?');
            $up->bind_param('si', $hash, $uid); $up->execute(); $up->close();
            kirim_notifikasi($koneksi, $uid, 'Password akun kamu direset',
                'Superadmin mereset password akunmu. Segera login dan ganti password.', BASE_URL . '/login.php');
            set_flash('success', 'Password ' . $target['nama'] . ' berhasil direset.');
        }
        header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
    }

    // ---------- Ban / unban ----------
    if ($aksi === 'ban') {
        $alasan = trim((string)($_POST['alasan'] ?? ''));
        if (mb_strlen($alasan) > 200) $alasan = mb_substr($alasan, 0, 200);
        if ($uid === $self) {
            set_flash('error', 'Kamu tidak bisa memban akunmu sendiri.');
        } elseif ($target['role'] === 'superadmin') {
            set_flash('error', 'Akun superadmin tidak bisa dibanned. Turunkan role-nya dulu.');
        } else {
            $up = $koneksi->prepare("UPDATE users SET status_ban='banned', banned_at=NOW(), banned_reason=? WHERE id=?");
            $up->bind_param('si', $alasan, $uid); $up->execute(); $up->close();
            kirim_notifikasi($koneksi, $uid, 'Akun staf kamu dibanned',
                $alasan !== '' ? $alasan : 'Hubungi superadmin untuk banding.', BASE_URL . '/login.php');
            set_flash('success', 'Akun ' . $target['nama'] . ' dibanned.');
        }
        header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
    }

    if ($aksi === 'unban') {
        $up = $koneksi->prepare("UPDATE users SET status_ban='aktif', banned_at=NULL, banned_reason=NULL WHERE id=?");
        $up->bind_param('i', $uid); $up->execute(); $up->close();
        kirim_notifikasi($koneksi, $uid, 'Ban dicabut — akun aktif lagi', 'Kamu sudah bisa login kembali.', BASE_URL . '/login.php');
        set_flash('success', 'Ban ' . $target['nama'] . ' dicabut.');
        header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
    }

    // ---------- Hapus akun staf ----------
    if ($aksi === 'hapus') {
        $konf = trim((string)($_POST['konfirmasi'] ?? ''));
        if ($uid === $self) {
            set_flash('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        } elseif ($target['role'] === 'superadmin' && jumlah_superadmin($koneksi) <= 1) {
            set_flash('error', 'Tidak bisa menghapus superadmin terakhir.');
        } elseif ($konf !== $target['nis']) {
            set_flash('error', 'Konfirmasi gagal: ketik NIS "' . $target['nis'] . '" dengan benar.');
        } else {
            // Bersihkan jejak yang menghalangi FK (riwayat internal & tanggapan staf ini)
            $d1 = $koneksi->prepare('DELETE FROM alur_proses WHERE user_id=?');
            $d1->bind_param('i', $uid); $d1->execute(); $d1->close();
            $d2 = $koneksi->prepare('DELETE FROM tanggapan WHERE admin_id=?');
            $d2->bind_param('i', $uid); $d2->execute(); $d2->close();
            $d3 = $koneksi->prepare('DELETE FROM notifikasi WHERE user_id=?');
            $d3->bind_param('i', $uid); $d3->execute(); $d3->close();
            $del = $koneksi->prepare('DELETE FROM users WHERE id=?');
            $del->bind_param('i', $uid); $del->execute(); $del->close();
            set_flash('success', 'Akun staf ' . $target['nama'] . ' (' . $target['nis'] . ') dihapus permanen.');
        }
        header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
    }

    set_flash('error', 'Aksi tidak dikenali.');
    header('Location: ' . BASE_URL . '/superadmin/index.php'); exit;
}

$q = trim((string)($_GET['q'] ?? ''));
$filter_role = $_GET['role'] ?? '';

$where = " WHERE u.role IN ('petugas_validasi','petugas_proses','admin','superadmin')";
$params = []; $types = '';
if ($q !== '') {
    $where .= " AND (u.nis LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)";
    $like = "%$q%"; $params = [$like, $like, $like]; $types = 'sss';
}
if (in_array($filter_role, $staff_roles, true)) {
    $where .= " AND u.role=?";
    $params[] = $filter_role; $types .= 's';
}

// Pagination: 5 akun staf per halaman
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;
$stmt = $koneksi->prepare("SELECT COUNT(*) AS n FROM users u" . $where);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_rows = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

$sql = "SELECT u.* FROM users u" . $where;
$sql .= " ORDER BY FIELD(u.role,'superadmin','admin','petugas_validasi','petugas_proses'), u.nama ASC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset; $types .= 'ii';
$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$staff = $stmt->get_result();

function spage($p) {
    $qs = $_GET; $qs['page'] = $p;
    return '?' . http_build_query($qs);
}

$total_superadmin = jumlah_superadmin($koneksi);

$PAGE_TITLE = 'Panel Superadmin';
$ACTIVE_MENU = 'superadmin';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('shield', 26) ?> Panel Superadmin</h1>
        <p>Kelola akun staf: petugas validasi, petugas proses, admin, dan superadmin.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline"><?= icon('grid', 16) ?> Panel Laporan</a>
        <a href="<?= BASE_URL ?>/admin/pengguna.php" class="btn btn-outline"><?= icon('users', 16) ?> Kelola Siswa</a>
    </div>
</div>

<div class="alert alert-info" style="margin-bottom:16px">
    <?= icon('shield') ?>
    <span>Hanya <strong>superadmin</strong> yang bisa membuat/mengubah akun staf. Admin biasa hanya mengelola akun siswa.</span>
</div>

<div class="card">
    <div class="card-head"><h2><?= icon('user-plus', 20) ?> Tambah Akun Staf</h2></div>
    <form method="POST" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="_aksi" value="tambah">
        <div class="form-row">
            <div class="form-group">
                <label for="s-nis">NIS / Username <span style="color:var(--danger)">*</span></label>
                <input type="text" id="s-nis" name="nis" required maxlength="20" pattern="[A-Za-z0-9]{3,20}" placeholder="Contoh: petugas01" aria-describedby="s-nis-help">
                <?= field_help('3–20 karakter, hanya huruf dan angka tanpa spasi.', 's-nis-help') ?>
            </div>
            <div class="form-group">
                <label for="s-nama">Nama Lengkap <span style="color:var(--danger)">*</span></label>
                <input type="text" id="s-nama" name="nama" required maxlength="100" placeholder="Nama staf" aria-describedby="s-nama-help">
                <?= field_help('3–100 karakter.', 's-nama-help') ?>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="s-email">Email <span style="color:var(--danger)">*</span></label>
                <input type="email" id="s-email" name="email" required maxlength="100" placeholder="staf@smkn7batam.sch.id" aria-describedby="s-email-help">
                <?= field_help('Email aktif dan belum dipakai akun lain.', 's-email-help') ?>
            </div>
            <div class="form-group">
                <label for="s-password">Password Awal <span style="color:var(--danger)">*</span></label>
                <input type="password" id="s-password" name="password" required minlength="8" autocomplete="new-password" placeholder="Min. 8 karakter" aria-describedby="s-password-help">
                <?= field_help('Minimal 8 karakter. Sampaikan ke staf setelah akun dibuat.', 's-password-help') ?>
            </div>
        </div>
        <div class="form-group">
            <label for="s-role">Role <span style="color:var(--danger)">*</span></label>
            <select id="s-role" name="role" required aria-describedby="s-role-help">
                <option value="petugas_validasi">Petugas Validasi — cek &amp; validasi laporan</option>
                <option value="petugas_proses">Petugas Proses — tindak lanjut &amp; ajukan selesai</option>
                <option value="admin">Admin — konfirmasi akhir &amp; kelola siswa</option>
                <option value="superadmin">Superadmin — kelola seluruh staf</option>
            </select>
            <?= field_help('Akun staf langsung aktif tanpa approval. Pilih role sesuai tugasnya.', 's-role-help') ?>
        </div>
        <button type="submit" class="btn btn-primary"><?= icon('plus') ?> Buat Akun Staf</button>
    </form>
</div>

<div class="card">
    <div class="card-head wrap">
        <form method="GET" class="filter-form" aria-label="Filter akun staf">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <label class="filter-field">
                <span>Role</span>
                <select name="role" onchange="this.form.submit()">
                    <option value="">Semua staf</option>
                    <?php foreach ($staff_roles as $r): ?>
                        <option value="<?= e($r) ?>" <?= $filter_role === $r ? 'selected' : '' ?>><?= e(label_role($r)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <noscript><button type="submit" class="btn btn-sm btn-outline">Terapkan</button></noscript>
        </form>
        <form method="GET" class="search-form">
            <?php if ($filter_role): ?><input type="hidden" name="role" value="<?= e($filter_role) ?>"><?php endif; ?>
            <input type="text" name="q" placeholder="Cari NIS / nama / email..." value="<?= e($q) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?= icon('search', 15) ?> Cari</button>
            <?php if ($q !== ''): ?><a href="?<?= $filter_role ? 'role=' . urlencode($filter_role) : '' ?>" class="btn btn-sm btn-outline">Reset</a><?php endif; ?>
        </form>
    </div>

    <p class="meta" style="margin-bottom:14px"><?= $total_rows ?> akun staf · <?= $total_superadmin ?> superadmin aktif · Halaman <?= $page ?>/<?= $total_pages ?></p>

    <?php if ($staff->num_rows === 0): ?>
        <div class="empty-state"><span><?= icon('users', 44) ?></span><p>Tidak ada akun staf yang cocok.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Staf</th><th>Role</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while ($u = $staff->fetch_assoc()): $isBanned = ($u['status_ban'] ?? 'aktif') === 'banned'; $isSelf = (int)$u['id'] === (int)$_SESSION['user_id']; ?>
                    <tr>
                        <td>
                            <strong><?= e($u['nama']) ?></strong>
                            <?php if ($isSelf): ?><span class="badge badge-info">Kamu</span><?php endif; ?>
                            <br><small class="meta">NIS <code><?= e($u['nis']) ?></code> · <?= e($u['email']) ?></small>
                        </td>
                        <td>
                            <?php if ($isSelf): ?>
                                <span class="badge badge-info"><?= e(label_role($u['role'])) ?></span>
                            <?php else: ?>
                                <form method="POST" class="inline-form"
                                      onsubmit="return confirm('Ubah role <?= e(addslashes($u['nama'])) ?>?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_aksi" value="ubah_role">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <select name="role" style="padding:6px 8px;border-radius:8px;border:1.5px solid var(--line);background:var(--card);font:inherit;font-size:.82rem">
                                        <?php foreach ($staff_roles as $r): ?>
                                            <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= e(label_role($r)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline"><?= icon('check-circle', 13) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isBanned): ?>
                                <span class="badge badge-danger">Banned</span>
                                <?php if (!empty($u['banned_reason'])): ?><br><small class="meta"><?= e($u['banned_reason']) ?></small><?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-success">Aktif</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <div class="aksi-row">
                                <button type="button" class="btn btn-sm btn-outline" onclick="openResetModal(<?= (int)$u['id'] ?>, '<?= e(addslashes($u['nama'])) ?>')"><?= icon('lock', 13) ?> Reset</button>
                                <?php if (!$isSelf): ?>
                                    <?php if ($isBanned): ?>
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Cabut ban <?= e(addslashes($u['nama'])) ?>?')">
                                            <?= csrf_field() ?><input type="hidden" name="_aksi" value="unban"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <button class="btn btn-sm btn-primary"><?= icon('check-circle', 13) ?> Unban</button>
                                        </form>
                                    <?php elseif ($u['role'] !== 'superadmin'): ?>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="openBanModal(<?= (int)$u['id'] ?>, '<?= e(addslashes($u['nama'])) ?>', '<?= e(addslashes($u['nis'])) ?>')"><?= icon('shield', 13) ?> Ban</button>
                                    <?php endif; ?>
                                    <?php if ($u['role'] !== 'superadmin' || $total_superadmin > 1): ?>
                                        <button type="button" class="btn btn-sm btn-outline" style="color:var(--danger);border-color:#fecaca" onclick="openHapusModal(<?= (int)$u['id'] ?>, '<?= e(addslashes($u['nama'])) ?>', '<?= e(addslashes($u['nis'])) ?>')"><?= icon('trash', 13) ?></button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(spage(max(1, $page - 1))) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>&lt; Sebelumnya</a>
            <?php for ($p = max(1, $page - 2); $p <= min($total_pages, $page + 2); $p++): ?>
                <a href="<?= e(spage($p)) ?>" class="page-num <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(spage(min($total_pages, $page + 1))) ?>" <?= $page >= $total_pages ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Selanjutnya &gt;</a>
        </div>
        <?php endif; ?>

        <p class="meta" style="margin-top:14px">Menghapus akun staf juga menghapus riwayat tanggapan &amp; catatan alur prosesnya. Untuk menonaktifkan sementara, pakai <strong>Ban</strong>.</p>
    <?php endif; ?>
</div>

<!-- Modal reset password -->
<div id="resetModal" class="modal" hidden>
    <div class="modal-backdrop" onclick="closeResetModal()"></div>
    <div class="modal-box">
        <h2><?= icon('lock', 20) ?> Reset Password</h2>
        <p class="meta" id="resetModalInfo">—</p>
        <form method="POST" class="form" style="margin-top:14px">
            <?= csrf_field() ?>
            <input type="hidden" name="_aksi" value="reset_password">
            <input type="hidden" name="user_id" id="resetUid" value="">
            <div class="form-group">
                <label for="resetPass">Password baru <span style="color:var(--danger)">*</span></label>
                <input type="password" id="resetPass" name="password_baru" required minlength="8" autocomplete="new-password" placeholder="Min. 8 karakter" aria-describedby="reset-pass-help">
                <?= field_help('Minimal 8 karakter. Staf harus login ulang dengan password ini.', 'reset-pass-help') ?>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline" onclick="closeResetModal()">Batal</button>
                <button type="submit" class="btn btn-primary"><?= icon('check-circle') ?> Simpan Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal ban -->
<div id="banModal" class="modal" hidden>
    <div class="modal-backdrop" onclick="closeBanModal()"></div>
    <div class="modal-box">
        <h2><?= icon('shield', 20) ?> Ban Akun Staf</h2>
        <p class="meta" id="banModalInfo">—</p>
        <form method="POST" class="form" style="margin-top:14px">
            <?= csrf_field() ?>
            <input type="hidden" name="_aksi" value="ban">
            <input type="hidden" name="user_id" id="banUid" value="">
            <div class="form-group">
                <label for="banAlasan">Alasan ban <small>(opsional)</small></label>
                <textarea id="banAlasan" name="alasan" rows="3" maxlength="200" placeholder="Contoh: melanggar SOP / tidak aktif..." aria-describedby="ban-alasan-help"></textarea>
                <?= field_help('Maksimal 200 karakter. Alasan dikirim ke akun yang dibanned.', 'ban-alasan-help') ?>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline" onclick="closeBanModal()">Batal</button>
                <button type="submit" class="btn btn-danger"><?= icon('shield') ?> Ya, Ban</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal hapus akun staf -->
<div id="hapusModal" class="modal" hidden>
    <div class="modal-backdrop" onclick="closeHapusModal()"></div>
    <div class="modal-box modal-danger">
        <h2><?= icon('alert-triangle', 20) ?> Hapus Akun Staf</h2>
        <p class="meta" id="hapusModalInfo">—</p>
        <p class="alert alert-error" style="margin-top:12px">Akun staf + riwayat tanggapan &amp; catatan alur prosesnya ikut terhapus. Tidak bisa dibatalkan!</p>
        <form method="POST" class="form" style="margin-top:12px" id="hapusForm">
            <?= csrf_field() ?>
            <input type="hidden" name="_aksi" value="hapus">
            <input type="hidden" name="user_id" id="hapusUid" value="">
            <div class="form-group">
                <label for="hapusKonfirmasi">Ketik NIS untuk konfirmasi</label>
                <input type="text" id="hapusKonfirmasi" name="konfirmasi" required autocomplete="off" placeholder="Ketik NIS di sini">
                <small class="meta" id="hapusHint"></small>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline" onclick="closeHapusModal()">Batal</button>
                <button type="submit" class="btn btn-danger"><?= icon('trash') ?> Ya, Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetModal(uid, nama) {
    document.getElementById('resetUid').value = uid;
    document.getElementById('resetModalInfo').textContent = 'Reset password untuk ' + nama + '.';
    document.getElementById('resetPass').value = '';
    document.getElementById('resetModal').hidden = false;
    setTimeout(function () { document.getElementById('resetPass').focus(); }, 50);
}
function closeResetModal() { document.getElementById('resetModal').hidden = true; }
function openBanModal(uid, nama, nis) {
    document.getElementById('banUid').value = uid;
    document.getElementById('banModalInfo').textContent = nama + ' (' + nis + ') — tidak bisa login sampai di-unban.';
    document.getElementById('banAlasan').value = '';
    document.getElementById('banModal').hidden = false;
    setTimeout(function () { document.getElementById('banAlasan').focus(); }, 50);
}
function closeBanModal() { document.getElementById('banModal').hidden = true; }
function openHapusModal(uid, nama, nis) {
    document.getElementById('hapusUid').value = uid;
    document.getElementById('hapusModalInfo').textContent = nama + ' (' + nis + ')';
    document.getElementById('hapusHint').textContent = 'Ketik persis: ' + nis;
    document.getElementById('hapusKonfirmasi').value = '';
    document.getElementById('hapusKonfirmasi').placeholder = 'Ketik NIS: ' + nis;
    document.getElementById('hapusModal').hidden = false;
    setTimeout(function () { document.getElementById('hapusKonfirmasi').focus(); }, 50);
}
function closeHapusModal() { document.getElementById('hapusModal').hidden = true; }
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeResetModal(); closeBanModal(); closeHapusModal(); }
});
document.getElementById('hapusForm').addEventListener('submit', function (e) {
    var nis = document.getElementById('hapusHint').textContent.replace('Ketik persis: ', '').trim();
    var val = document.getElementById('hapusKonfirmasi').value.trim();
    if (val !== nis) { e.preventDefault(); showToast('NIS tidak cocok. Ketik persis: ' + nis, 'error'); }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
