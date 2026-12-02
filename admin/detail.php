<?php
/* ============================================================
   FILE: admin/detail.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Halaman kerja staf untuk SATU laporan. Di sini alur status
   dijalankan: validasi -> proses -> konfirmasi -> selesai.

   ALUR STATUS (state machine)
   Menunggu Validasi --validasi--> Diproses
   Menunggu Validasi --tolak-----> Ditolak
   Diproses ----------ajukan_selesai--> Menunggu Konfirmasi
   Menunggu Konfirmasi --finalisasi--> Selesai
   Menunggu Konfirmasi --kembalikan--> Diproses
   (Admin juga bisa hapus laporan.)

   HAK AKSES / FLAG
   $boleh_validasi : petugas_validasi, admin, superadmin
   $boleh_proses   : petugas_proses, admin, superadmin
   $boleh_final    : admin, superadmin
   $lihat_internal : admin, superadmin, petugas_proses (alur internal)
   $boleh_lihat_identitas : admin, superadmin, petugas_validasi

   AKSI POST (name="_aksi")
   hapus, validasi, tolak, alur, ajukan_selesai, finalisasi,
   kembalikan, tanggapan.

   VARIABEL PENTING
   $id            : id laporan yang dibuka
   $laporan       : data laporan
   $tanggapan     : daftar tanggapan untuk pelapor
   $alur_list     : catatan alur internal (validasi/proses/dll.)
   ============================================================ */
require __DIR__ . '/../config/koneksi.php';
wajib_staf_laporan();

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor, u.nis, u.email FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE l.id=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$laporan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$laporan) {
    set_flash('error', 'Laporan tidak ditemukan.');
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$role           = role_saat_ini();
$boleh_validasi = in_array($role, ['petugas_validasi', 'admin', 'superadmin'], true);
$boleh_proses   = in_array($role, ['petugas_proses', 'admin', 'superadmin'], true);
$boleh_final    = is_admin();
$lihat_internal = in_array($role, ['admin', 'superadmin', 'petugas_proses'], true);

// Identitas pelapor: admin/superadmin/validator melihat identitas asli untuk verifikasi
$boleh_lihat_identitas = in_array($role, ['admin', 'superadmin', 'petugas_validasi'], true);
$nama_tampil = ((int)$laporan['anonim'] === 1 && !$boleh_lihat_identitas) ? 'Anonim' : $laporan['pelapor'];

$kembali_url = BASE_URL . halaman_utama_role();

// ============================================================
// AKSI POST — setiap cabang mengubah status + mencatat alur +
// mengirim notifikasi. $aksi menentukan cabang yang dijalankan.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $aksi = $_POST['_aksi'] ?? '';

    // ---------- Hapus laporan (admin/superadmin) ----------
    if ($aksi === 'hapus') {
        if (!$boleh_final) {
            set_flash('error', 'Hanya admin/superadmin yang boleh menghapus laporan.');
            header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
        }
        if (!empty($laporan['foto'])) {
            $f = __DIR__ . '/../uploads/' . basename($laporan['foto']);
            if (is_file($f)) @unlink($f);
        }
        // Hapus foto alur proses
        $alur = ambil_alur($koneksi, $id);
        foreach ($alur as $a) {
            if (!empty($a['foto'])) {
                $f = __DIR__ . '/../uploads/' . basename($a['foto']);
                if (is_file($f)) @unlink($f);
            }
        }
        $del = $koneksi->prepare('DELETE FROM laporan WHERE id=?');
        $del->bind_param('i', $id); $del->execute(); $del->close();
        $koneksi->query("DELETE FROM notifikasi WHERE link LIKE '%id=" . $id . "%' OR link LIKE '%" . $id . "'");
        set_flash('success', 'Laporan ' . $laporan['no_tiket'] . ' berhasil dihapus.');
        header('Location: ' . BASE_URL . '/admin/index.php'); exit;
    }

    // ---------- Validasi (Menunggu Validasi -> Diproses) ----------
    if ($aksi === 'validasi') {
        if (!$boleh_validasi || $laporan['status'] !== 'Menunggu Validasi') {
            set_flash('error', 'Laporan ini tidak bisa divalidasi (status atau role tidak sesuai).');
        } else {
            $catatan = trim($_POST['catatan_validasi'] ?? '');
            $catatan = mb_substr($catatan, 0, 500);
            $up = $koneksi->prepare("UPDATE laporan SET status='Diproses', alasan_tolak=NULL WHERE id=?");
            $up->bind_param('i', $id); $up->execute(); $up->close();
            catat_alur($koneksi, $id, (int)$_SESSION['user_id'], 'validasi',
                $catatan !== '' ? $catatan : 'Laporan divalidasi dan diteruskan ke Petugas Proses.');
            kirim_notifikasi($koneksi, (int)$laporan['user_id'],
                'Laporan divalidasi: ' . $laporan['no_tiket'],
                'Laporan kamu lolos validasi dan sedang diproses petugas.',
                BASE_URL . '/detail_laporan.php?id=' . $id);
            kirim_notifikasi_role($koneksi, ['petugas_proses', 'admin', 'superadmin'],
                'Laporan siap diproses: ' . $laporan['no_tiket'],
                mb_strimwidth($laporan['judul'], 0, 80, '…'),
                BASE_URL . '/admin/detail.php?id=' . $id);
            set_flash('success', 'Laporan divalidasi dan diteruskan ke Petugas Proses.');
        }
        header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
    }

    // ---------- Tolak (Menunggu Validasi -> Ditolak) ----------
    if ($aksi === 'tolak') {
        $alasan = trim($_POST['alasan_tolak'] ?? '');
        if (!$boleh_validasi || $laporan['status'] !== 'Menunggu Validasi') {
            set_flash('error', 'Laporan ini tidak bisa ditolak (status atau role tidak sesuai).');
        } elseif (mb_strlen($alasan) < 10) {
            set_flash('error', 'Alasan penolakan minimal 10 karakter agar pelapor paham.');
        } else {
            $alasan = mb_substr($alasan, 0, 1000);
            $up = $koneksi->prepare("UPDATE laporan SET status='Ditolak', alasan_tolak=? WHERE id=?");
            $up->bind_param('si', $alasan, $id); $up->execute(); $up->close();
            catat_alur($koneksi, $id, (int)$_SESSION['user_id'], 'penolakan', $alasan);
            kirim_notifikasi($koneksi, (int)$laporan['user_id'],
                'Laporan ditolak: ' . $laporan['no_tiket'],
                'Alasan: ' . mb_strimwidth($alasan, 0, 100, '…'),
                BASE_URL . '/detail_laporan.php?id=' . $id);
            set_flash('success', 'Laporan ditolak dan alasan sudah dikirim ke pelapor.');
        }
        header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
    }

    // ---------- Tambah alur proses (foto + caption) ----------
    if ($aksi === 'alur') {
        $isi_alur = trim($_POST['isi_alur'] ?? '');
        if (!$boleh_proses || $laporan['status'] !== 'Diproses') {
            set_flash('error', 'Alur proses hanya bisa ditambahkan saat status Diproses.');
        } elseif (mb_strlen($isi_alur) < 5) {
            set_flash('error', 'Catatan proses minimal 5 karakter.');
        } elseif (mb_strlen($isi_alur) > 2000) {
            set_flash('error', 'Catatan proses maksimal 2000 karakter.');
        } else {
            [$foto_alur, $err_foto] = simpan_foto_bukti($_FILES['foto_alur'] ?? [], 'alur');
            if ($err_foto) {
                set_flash('error', $err_foto);
            } else {
                catat_alur($koneksi, $id, (int)$_SESSION['user_id'], 'proses', $isi_alur, $foto_alur);
                set_flash('success', 'Catatan proses ditambahkan.');
            }
        }
        header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
    }

    // ---------- Ajukan selesai (Diproses -> Menunggu Konfirmasi) ----------
    if ($aksi === 'ajukan_selesai') {
        if (!$boleh_proses || $laporan['status'] !== 'Diproses') {
            set_flash('error', 'Pengajuan selesai hanya bisa saat status Diproses.');
        } else {
            $catatan = trim($_POST['catatan_selesai'] ?? '');
            $catatan = mb_substr($catatan, 0, 1000);
            $up = $koneksi->prepare("UPDATE laporan SET status='Menunggu Konfirmasi' WHERE id=?");
            $up->bind_param('i', $id); $up->execute(); $up->close();
            catat_alur($koneksi, $id, (int)$_SESSION['user_id'], 'ajukan_selesai',
                $catatan !== '' ? $catatan : 'Petugas proses mengajukan laporan untuk dikonfirmasi selesai.');
            kirim_notifikasi_role($koneksi, ['admin', 'superadmin'],
                'Menunggu konfirmasi: ' . $laporan['no_tiket'],
                'Petugas proses mengajukan laporan ini selesai.',
                BASE_URL . '/admin/detail.php?id=' . $id);
            kirim_notifikasi($koneksi, (int)$laporan['user_id'],
                'Laporan menunggu konfirmasi admin: ' . $laporan['no_tiket'],
                'Proses selesai — admin sedang mengonfirmasi hasilnya.',
                BASE_URL . '/detail_laporan.php?id=' . $id);
            set_flash('success', 'Laporan diajukan selesai — menunggu konfirmasi admin.');
        }
        header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
    }

    // ---------- Finalisasi (Menunggu Konfirmasi -> Selesai) ----------
    if ($aksi === 'finalisasi') {
        if (!$boleh_final || $laporan['status'] !== 'Menunggu Konfirmasi') {
            set_flash('error', 'Finalisasi hanya bisa dilakukan admin saat status Menunggu Konfirmasi.');
        } else {
            $catatan = trim($_POST['catatan_final'] ?? '');
            $catatan = mb_substr($catatan, 0, 1000);
            $up = $koneksi->prepare("UPDATE laporan SET status='Selesai' WHERE id=?");
            $up->bind_param('i', $id); $up->execute(); $up->close();
            catat_alur($koneksi, $id, (int)$_SESSION['user_id'], 'selesai',
                $catatan !== '' ? $catatan : 'Laporan dikonfirmasi selesai oleh admin.');
            kirim_notifikasi($koneksi, (int)$laporan['user_id'],
                'Laporan selesai: ' . $laporan['no_tiket'],
                'Laporan kamu sudah dikonfirmasi selesai. Terima kasih!',
                BASE_URL . '/detail_laporan.php?id=' . $id);
            set_flash('success', 'Laporan dikonfirmasi selesai.');
        }
        header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
    }

    // ---------- Kembalikan ke proses (Menunggu Konfirmasi -> Diproses) ----------
    if ($aksi === 'kembalikan') {
        $alasan = trim($_POST['alasan_kembali'] ?? '');
        if (!$boleh_final || $laporan['status'] !== 'Menunggu Konfirmasi') {
            set_flash('error', 'Pengembalian hanya bisa dilakukan admin saat status Menunggu Konfirmasi.');
        } elseif (mb_strlen($alasan) < 10) {
            set_flash('error', 'Alasan pengembalian minimal 10 karakter.');
        } else {
            $alasan = mb_substr($alasan, 0, 1000);
            $up = $koneksi->prepare("UPDATE laporan SET status='Diproses' WHERE id=?");
            $up->bind_param('i', $id); $up->execute(); $up->close();
            catat_alur($koneksi, $id, (int)$_SESSION['user_id'], 'dikembalikan', $alasan);
            kirim_notifikasi_role($koneksi, ['petugas_proses'],
                'Laporan dikembalikan: ' . $laporan['no_tiket'],
                'Alasan: ' . mb_strimwidth($alasan, 0, 100, '…'),
                BASE_URL . '/admin/detail.php?id=' . $id);
            set_flash('success', 'Laporan dikembalikan ke Petugas Proses.');
        }
        header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
    }

    // ---------- Tanggapan untuk pelapor ----------
    if ($aksi === 'tanggapan') {
        $isi = trim($_POST['isi'] ?? '');
        if ($isi === '') $error = 'Isi tanggapan wajib diisi (minimal 10 karakter).';
        elseif (mb_strlen($isi) < 10) $error = 'Tanggapan terlalu pendek, minimal 10 karakter.';
        elseif (mb_strlen($isi) > 2000) $error = 'Tanggapan maksimal 2000 karakter.';
        else {
            // bind_param() hanya menerima VARIABEL, bukan ekspresi.
            // Menulis (int)$_SESSION['user_id'] langsung di dalam bind_param
            // membuat PHP fatal: "Argument cannot be passed by reference".
            $id_admin = (int)$_SESSION['user_id'];
            $stmt = $koneksi->prepare('INSERT INTO tanggapan (laporan_id, admin_id, isi) VALUES (?,?,?)');

            if (!$stmt) {
                error_log('SAPA: prepare tanggapan gagal - ' . $koneksi->error);
                set_flash('error', 'Tanggapan gagal disimpan karena masalah database. Hubungi admin sekolah.');
            } else {
                $stmt->bind_param('iis', $id, $id_admin, $isi);
                $tersimpan = $stmt->execute();
                $pesan_db  = $stmt->error;
                $stmt->close();

                if (!$tersimpan) {
                    error_log('SAPA: insert tanggapan gagal - ' . $pesan_db);
                    set_flash('error', 'Tanggapan gagal disimpan. Coba lagi, kalau tetap gagal hubungi admin sekolah.');
                } else {
                    kirim_notifikasi($koneksi, (int)$laporan['user_id'],
                        'Tanggapan baru: ' . $laporan['no_tiket'],
                        mb_strimwidth($isi, 0, 80, '…'),
                        BASE_URL . '/detail_laporan.php?id=' . $id);
                    set_flash('success', 'Tanggapan berhasil dikirim ke pelapor.');
                }
            }

            header('Location: ' . BASE_URL . '/admin/detail.php?id=' . $id); exit;
        }
    }

    if ($error !== '') {
        // biarkan render halaman dengan pesan error
    }
}

$stmt = $koneksi->prepare("SELECT t.*, u.nama AS nama_admin, u.role AS role_admin FROM tanggapan t JOIN users u ON u.id=t.admin_id WHERE t.laporan_id=? ORDER BY t.created_at ASC");
$stmt->bind_param('i', $id);
$stmt->execute();
$tanggapan = $stmt->get_result();

$alur_list = $lihat_internal ? ambil_alur($koneksi, $id) : [];

$PAGE_TITLE = 'Detail Laporan ' . $laporan['no_tiket'];
$ACTIVE_MENU = is_admin() ? 'admin' : (is_validator() ? 'validasi' : 'proses');
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('file-text', 26) ?> Detail Laporan</h1>
        <p>Tiket: <code class="ticket-inline"><?= e($laporan['no_tiket']) ?></code> · <?= e(waktu_lalu($laporan['created_at'])) ?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= $kembali_url ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
        <?php if ($boleh_final): ?>
            <form method="POST" onsubmit="return confirm('Hapus laporan <?= e(addslashes($laporan['no_tiket'])) ?> beserta foto & tanggapan? Tidak bisa dikembalikan.')">
                <?= csrf_field() ?>
                <input type="hidden" name="_aksi" value="hapus">
                <button type="submit" class="btn btn-danger"><?= icon('trash', 16) ?> Hapus Laporan</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div><?php endif; ?>

<div class="detail-grid">
    <div class="card">
        <div class="detail-header">
            <span class="chip"><?= e($laporan['kategori']) ?></span>
            <?= badge_jenis($laporan['jenis']) ?>
            <?= badge_status($laporan['status']) ?>
            <?= badge_anonim($laporan['anonim']) ?>
        </div>

        <p class="detail-kicker"><?= $laporan['jenis'] === 'Pengaduan' ? 'Lokasi / Judul' : 'Judul' ?></p>
        <h2><?= e($laporan['judul']) ?></h2>
        <p class="meta">
            Pelapor: <strong><?= e($nama_tampil) ?></strong>
            <?php if ($boleh_lihat_identitas): ?>
                (<?= e($laporan['nis']) ?>) · <?= e($laporan['email']) ?>
                <?php if ((int)$laporan['anonim'] === 1): ?>
                    <br><span class="badge badge-warning"><?= icon('eye-off', 11) ?> Anonim di publik — identitas asli hanya untuk verifikasi petugas</span>
                <?php endif; ?>
            <?php endif; ?>
            <br>Dikirim <?= date('d M Y, H:i', strtotime($laporan['created_at'])) ?> · <?= e(waktu_lalu($laporan['created_at'])) ?>
        </p>

        <div class="detail-body"><?= nl2br(e($laporan['isi'])) ?></div>

        <?php if ($laporan['foto']): ?>
            <p class="meta"><strong>Foto bukti:</strong> <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank" class="link">Buka ukuran penuh</a></p>
            <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank"><img src="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" alt="Foto bukti" class="foto-bukti" loading="lazy"></a>
        <?php endif; ?>

        <?php if ($laporan['status'] === 'Ditolak' && !empty($laporan['alasan_tolak'])): ?>
            <div class="alert alert-error" style="margin-top:16px">
                <?= icon('alert-triangle') ?>
                <strong>Alasan penolakan:</strong><br><?= nl2br(e($laporan['alasan_tolak'])) ?>
            </div>
        <?php endif; ?>

        <?= progress_status_html($laporan['status'], waktu_tahap_laporan($koneksi, (int)$laporan['id'], $laporan['created_at'])) ?>

        <?php if ($lihat_internal): ?>
            <!-- Timeline internal: validasi, proses, penolakan, dll.
                 Hanya admin/superadmin/petugas proses yang melihat. -->
            <div class="timeline-wrap" style="margin-top:26px">
                <h2 style="font-size:1.05rem;margin-bottom:14px"><?= icon('shield', 18) ?> Alur Proses Internal <span class="badge badge-secondary"><?= count($alur_list) ?></span></h2>
                <?php if (!$alur_list): ?>
                    <p class="meta">Belum ada catatan alur proses.</p>
                <?php else: ?>
                    <div class="timeline">
                        <?php
                        $map_tipe = [
                            'validasi'       => ['check-circle', 'Validasi', 'timeline-validasi'],
                            'penolakan'      => ['x', 'Penolakan', 'timeline-tolak'],
                            'proses'         => ['tool', 'Proses', 'timeline-proses'],
                            'ajukan_selesai' => ['send', 'Ajukan Selesai', 'timeline-ajukan'],
                            'dikembalikan'   => ['refresh-cw', 'Dikembalikan', 'timeline-kembali'],
                            'selesai'        => ['check-circle', 'Selesai', 'timeline-selesai'],
                            'catatan'        => ['pen', 'Catatan', 'timeline-catatan'],
                        ];
                        foreach ($alur_list as $catatan):
                            // Info tampilan per tipe alur: [ikon, label, class warna].
                            $info_tipe = $map_tipe[$catatan['tipe']] ?? ['pen', ucfirst($catatan['tipe']), 'timeline-catatan'];
                        ?>
                            <div class="timeline-item">
                                <span class="timeline-dot <?= $info_tipe[2] ?>"><?= icon($info_tipe[0], 15) ?></span>
                                <div class="timeline-body">
                                    <div class="timeline-head">
                                        <strong><?= e($catatan['nama']) ?></strong>
                                        <span class="badge badge-info"><?= e(label_role($catatan['role'])) ?></span>
                                        <span class="badge badge-secondary"><?= e($info_tipe[1]) ?></span>
                                        <small class="meta"><?= date('d M Y, H:i', strtotime($catatan['created_at'])) ?></small>
                                    </div>
                                    <?php if (!empty($catatan['isi'])): ?><p><?= nl2br(e($catatan['isi'])) ?></p><?php endif; ?>
                                    <?php if (!empty($catatan['foto'])): ?>
                                        <a href="<?= BASE_URL ?>/uploads/<?= e($catatan['foto']) ?>" target="_blank"><img src="<?= BASE_URL ?>/uploads/<?= e($catatan['foto']) ?>" alt="Foto proses" class="timeline-foto" loading="lazy"></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Kolom kanan: aksi sesuai status & role, lalu tanggapan. -->
    <div>
        <?php if ($laporan['status'] === 'Menunggu Validasi' && $boleh_validasi): ?>
            <!-- Aksi untuk Petugas Validasi: terima atau tolak. -->
            <div class="card">
                <h2><?= icon('check-circle', 20) ?> Validasi Laporan</h2>
                <p class="meta">Cek kebenaran laporan. Valid = lanjut ke Petugas Proses. Tidak valid = tolak + beri alasan.</p>
                <form method="POST" class="form" style="margin-bottom:16px"
                      onsubmit="return confirm('Validasi laporan ini dan teruskan ke Petugas Proses?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_aksi" value="validasi">
                    <div class="form-group">
                        <label for="catatan_validasi">Catatan validasi <small>(opsional)</small></label>
                        <textarea id="catatan_validasi" name="catatan_validasi" rows="2" maxlength="500" placeholder="Mis: sudah dicek ke lokasi, sesuai fakta." aria-describedby="catatan-validasi-help"></textarea>
                        <?= field_help('Opsional, maksimal 500 karakter. Catatan ini terlihat di alur proses internal.', 'catatan-validasi-help') ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?= icon('check-circle') ?> Validasi &amp; Teruskan</button>
                </form>
                <hr style="border:none;border-top:1px solid var(--line);margin:16px 0">
                <form method="POST" class="form"
                      onsubmit="return confirm('Tolak laporan ini? Alasan akan dikirim ke pelapor.')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_aksi" value="tolak">
                    <div class="form-group">
                        <label for="alasan_tolak">Alasan penolakan <span style="color:var(--danger)">*</span></label>
                        <textarea id="alasan_tolak" name="alasan_tolak" rows="3" required minlength="10" maxlength="1000" placeholder="Jelaskan kenapa laporan tidak valid, mis: bukan kewenangan sekolah / informasi tidak jelas." aria-describedby="alasan-tolak-help"></textarea>
                        <?= field_help('10–1000 karakter. Alasan akan dikirim ke pelapor.', 'alasan-tolak-help') ?>
                    </div>
                    <button type="submit" class="btn btn-danger btn-block"><?= icon('x') ?> Tolak Laporan</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($laporan['status'] === 'Diproses' && $boleh_proses): ?>
            <!-- Aksi untuk Petugas Proses: catat alur + ajukan selesai. -->
            <div class="card">
                <h2><?= icon('tool', 20) ?> Tambah Alur Proses</h2>
                <p class="meta">Catatan ini internal — hanya admin, superadmin, dan petugas proses yang melihat.</p>
                <form method="POST" class="form" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_aksi" value="alur">
                    <div class="form-group">
                        <label for="isi_alur">Catatan proses <span style="color:var(--danger)">*</span></label>
                        <textarea id="isi_alur" name="isi_alur" rows="4" required minlength="5" maxlength="2000" placeholder="Contoh: Sudah menghubungi wali kelas, jadwal perbaikan Senin." aria-describedby="isi-alur-help"></textarea>
                        <?= field_help('5–2000 karakter. Catatan ini internal, tidak tampil ke pelapor.', 'isi-alur-help') ?>
                    </div>
                    <div class="form-group">
                        <label for="foto_alur">Foto bukti proses <small>(opsional)</small></label>
                        <input type="file" id="foto_alur" name="foto_alur" accept="image/jpeg,image/png,image/webp" aria-describedby="foto-alur-help">
                        <?= field_help('JPG/PNG/WEBP, maksimal 5 MB.', 'foto-alur-help') ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?= icon('plus') ?> Simpan Catatan</button>
                </form>
                <hr style="border:none;border-top:1px solid var(--line);margin:16px 0">
                <form method="POST" class="form"
                      onsubmit="return confirm('Ajukan laporan ini selesai? Admin akan mengonfirmasi.')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_aksi" value="ajukan_selesai">
                    <div class="form-group">
                        <label for="catatan_selesai">Catatan pengajuan <small>(opsional)</small></label>
                        <textarea id="catatan_selesai" name="catatan_selesai" rows="2" maxlength="1000" placeholder="Ringkasan hasil proses untuk admin." aria-describedby="catatan-selesai-help"></textarea>
                        <?= field_help('Opsional, maksimal 1000 karakter.', 'catatan-selesai-help') ?>
                    </div>
                    <button type="submit" class="btn btn-outline btn-block"><?= icon('send') ?> Ajukan Selesai</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($laporan['status'] === 'Menunggu Konfirmasi' && $boleh_final): ?>
            <!-- Aksi untuk Admin: finalisasi selesai atau kembalikan. -->
            <div class="card">
                <h2><?= icon('shield', 20) ?> Konfirmasi Akhir</h2>
                <p class="meta">Petugas proses sudah mengajukan selesai. Cek alur proses sebelum memutuskan.</p>
                <form method="POST" class="form" style="margin-bottom:16px"
                      onsubmit="return confirm('Konfirmasi laporan ini selesai?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_aksi" value="finalisasi">
                    <div class="form-group">
                        <label for="catatan_final">Catatan final <small>(opsional)</small></label>
                        <textarea id="catatan_final" name="catatan_final" rows="2" maxlength="1000" placeholder="Mis: perbaikan sudah dicek dan berfungsi." aria-describedby="catatan-final-help"></textarea>
                        <?= field_help('Opsional, maksimal 1000 karakter.', 'catatan-final-help') ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?= icon('check-circle') ?> Konfirmasi Selesai</button>
                </form>
                <hr style="border:none;border-top:1px solid var(--line);margin:16px 0">
                <form method="POST" class="form"
                      onsubmit="return confirm('Kembalikan laporan ini ke Petugas Proses?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_aksi" value="kembalikan">
                    <div class="form-group">
                        <label for="alasan_kembali">Alasan dikembalikan <span style="color:var(--danger)">*</span></label>
                        <textarea id="alasan_kembali" name="alasan_kembali" rows="3" required minlength="10" maxlength="1000" placeholder="Jelaskan apa yang masih kurang." aria-describedby="alasan-kembali-help"></textarea>
                        <?= field_help('10–1000 karakter. Alasan dikirim ke Petugas Proses.', 'alasan-kembali-help') ?>
                    </div>
                    <button type="submit" class="btn btn-danger btn-block"><?= icon('refresh-cw') ?> Kembalikan ke Proses</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (in_array($laporan['status'], ['Selesai', 'Ditolak'], true)): ?>
            <div class="card">
                <h2><?= icon('check-circle', 20) ?> Laporan Sudah Final</h2>
                <p class="meta">Status: <strong><?= e($laporan['status']) ?></strong>. Tidak ada aksi alur lagi — tanggapan tetap bisa dikirim ke pelapor.</p>
            </div>
        <?php endif; ?>

        <!-- Tanggapan untuk pelapor (bukan catatan internal). -->
        <div class="card">
            <h2><?= icon('message-circle', 20) ?> Tanggapan Sekolah (<?= $tanggapan->num_rows ?>)</h2>
            <?php if ($tanggapan->num_rows === 0): ?>
                <p class="meta">Belum ada tanggapan untuk pelapor.</p>
            <?php else: ?>
                <div class="chat-list">
                    <?php while ($balasan = $tanggapan->fetch_assoc()): ?>
                        <div class="chat-item">
                            <div class="chat-head">
                                <strong><?= e($balasan['nama_admin']) ?></strong>
                                <span class="badge badge-info"><?= e(label_role($balasan['role_admin'])) ?></span>
                            </div>
                            <p><?= nl2br(e($balasan['isi'])) ?></p>
                            <small class="meta"><?= date('d M Y, H:i', strtotime($balasan['created_at'])) ?> · <?= e(waktu_lalu($balasan['created_at'])) ?></small>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="form" style="margin-top:16px">
                <?= csrf_field() ?>
                <input type="hidden" name="_aksi" value="tanggapan">
                <div class="form-group">
                    <label for="isi">Kirim tanggapan ke pelapor <small id="c-tanggapan" class="meta">0 / 2000</small></label>
                    <textarea id="isi" name="isi" rows="4" required minlength="10" maxlength="2000" placeholder="Tulis tindak lanjut atau penjelasan untuk pelapor..." aria-describedby="tanggapan-help"></textarea>
                    <?= field_help('10–2000 karakter. Tanggapan langsung tampil di halaman pelapor.', 'tanggapan-help') ?>
                </div>
                <button type="submit" class="btn btn-primary"><?= icon('send') ?> Kirim Tanggapan</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
