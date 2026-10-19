<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

if ($_SESSION['role'] === 'admin') {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit;
}

$error = '';
$tiket_baru = null;

$kategori_list = $koneksi->query("SELECT id, nama FROM kategori ORDER BY nama");
$kat_pilih = $_POST['kategori_id'] ?? $_GET['kategori'] ?? '';

// Rate limit: max 5 laporan per jam per user (anti spam)
function cek_rate_limit($koneksi, $uid) {
    $stmt = $koneksi->prepare("SELECT COUNT(*) AS n FROM laporan WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $n = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    return $n < 5;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $judul       = trim($_POST['judul'] ?? '');
    $isi         = trim($_POST['isi'] ?? '');
    $visibilitas = $_POST['visibilitas'] ?? 'privat';
    if (!in_array($visibilitas, ['privat', 'publik'], true)) $visibilitas = 'privat';
    $nama_foto   = null;

    // Validasi lebih ketat
    if ($kategori_id <= 0) {
        $error = 'Pilih kategori masalah terlebih dahulu.';
    } elseif (mb_strlen($judul) < 10) {
        $error = 'Judul minimal 10 karakter agar jelas (mis: "AC ruang XII RPL 1 mati sejak kemarin").';
    } elseif (mb_strlen($judul) > 150) {
        $error = 'Judul maksimal 150 karakter.';
    } elseif (mb_strlen($isi) < 20) {
        $error = 'Isi laporan minimal 20 karakter — jelaskan lokasi, kronologi, dan dampaknya.';
    } elseif (mb_strlen($isi) > 3000) {
        $error = 'Isi laporan maksimal 3000 karakter.';
    } else {
        // Cek kategori benar-benar ada di DB
        $cek = $koneksi->prepare("SELECT id FROM kategori WHERE id = ?");
        $cek->bind_param('i', $kategori_id);
        $cek->execute();
        if ($cek->get_result()->num_rows === 0) {
            $error = 'Kategori tidak valid.';
        }
        $cek->close();
        // Rate limit
        if ($error === '' && !cek_rate_limit($koneksi, (int)$_SESSION['user_id'])) {
            $error = 'Kamu sudah mengirim 5 laporan dalam 1 jam terakhir. Coba lagi nanti agar tidak spam.';
        }
    }

    // Proses upload foto bukti (opsional) — hardened (limit 5 MB)
    if ($error === '' && !empty($_FILES['foto']['name'])) {
        $file = $_FILES['foto'];
        $maks = 5 * 1024 * 1024; // 5 MB — cukup untuk foto HP, tetap aman untuk server
        if ($file['error'] !== UPLOAD_ERR_OK) {
            // Pesan ramah untuk error karena php.ini
            if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                $error = 'Foto terlalu besar (melebihi limit server 5 MB). Kompres dulu atau pilih foto lain.';
            } else {
                $error = 'Gagal mengunggah foto (kode error ' . (int)$file['error'] . ').';
            }
        } elseif ($file['size'] > $maks) {
            $error = 'Ukuran foto maksimal 5 MB. Foto kamu ' . round($file['size']/1024/1024,1) . ' MB — kompres dulu sebelum upload.';
        } else {
            // Validasi ekstensi
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allow_ext = ['jpg','jpeg','png','webp'];
            if (!in_array($ext, $allow_ext, true)) {
                $error = 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.';
            } else {
                // Validasi MIME asli + pastikan itu gambar beneran
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : mime_content_type($file['tmp_name']);
                if ($finfo) finfo_close($finfo);
                $allow_mime = ['image/jpeg','image/png','image/webp'];
                if (!in_array($mime, $allow_mime, true) || getimagesize($file['tmp_name']) === false) {
                    $error = 'File bukan gambar yang valid. Upload foto JPG/PNG/WebP asli.';
                } else {
                    $nama_foto = 'bukti_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $dir = __DIR__ . '/uploads';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    $tujuan = $dir . '/' . $nama_foto;
                    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
                        $error = 'Gagal menyimpan foto ke server.';
                        $nama_foto = null;
                    }
                }
            }
        }
    }

    if ($error === '') {
        $no_tiket = generate_no_tiket($koneksi);
        $uid      = (int)$_SESSION['user_id'];
        $stmt = $koneksi->prepare('INSERT INTO laporan (no_tiket, user_id, kategori_id, judul, isi, foto, visibilitas) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('siissss', $no_tiket, $uid, $kategori_id, $judul, $isi, $nama_foto, $visibilitas);
        if ($stmt->execute()) {
            $lap_id = $koneksi->insert_id;
            $stmt->close();
            // Beri tahu semua admin lewat bell notifikasi
            $adm = $koneksi->query("SELECT id FROM users WHERE role = 'admin'");
            if ($adm) {
                while ($a = $adm->fetch_assoc()) {
                    kirim_notifikasi($koneksi, (int)$a['id'],
                        'Laporan baru: ' . $no_tiket,
                        mb_strimwidth($judul, 0, 90, '…'),
                        BASE_URL . '/admin/detail.php?id=' . $lap_id);
                }
            }
            set_flash('success', 'Laporan berhasil terkirim! Tiket: ' . $no_tiket);
            header('Location: ' . BASE_URL . '/buat_laporan.php?tiket=' . urlencode($no_tiket));
            exit;
        }
        // Hapus foto orphan jika DB gagal
        if ($nama_foto && is_file(__DIR__ . '/uploads/' . $nama_foto)) unlink(__DIR__ . '/uploads/' . $nama_foto);
        $error = 'Gagal menyimpan laporan. Coba lagi.';
        $stmt->close();
    } else {
        // Jika validasi gagal tapi foto sudah ter-upload ke tmp? tidak perlu, belum dipindah
        // Jika foto sudah dipindah tapi error validasi setelahnya? sudah ditangani di atas
        if ($nama_foto && is_file(__DIR__ . '/uploads/' . $nama_foto)) unlink(__DIR__ . '/uploads/' . $nama_foto);
    }
}

if (isset($_GET['tiket'])) {
    $tiket_baru = trim($_GET['tiket']);
    // Validasi tiket ada milik user
    $cek = $koneksi->prepare("SELECT id FROM laporan WHERE no_tiket = ? AND user_id = ?");
    $uid = (int)$_SESSION['user_id'];
    $cek->bind_param('si', $tiket_baru, $uid);
    $cek->execute();
    if ($cek->get_result()->num_rows === 0) $tiket_baru = null;
    $cek->close();
}

$PAGE_TITLE  = 'Buat Laporan';
$ACTIVE_MENU = 'lapor';
require __DIR__ . '/includes/header.php';
?>

<?php if ($tiket_baru): ?>
    <div class="card success-card">
        <div class="success-icon"><?= icon('check-circle', 58) ?></div>
        <h1>Laporan Berhasil Terkirim!</h1>
        <p>Simpan nomor tiket ini — gunakan untuk <a href="<?= BASE_URL ?>/lacak.php">lacak status</a> kapan saja, tanpa login.</p>
        <div class="ticket-number" id="ticket-num"><?= e($tiket_baru) ?></div>
        <button class="btn btn-outline btn-sm" onclick="salinTiket()" style="margin-bottom:18px"><?= icon('file-text',14) ?> Salin Tiket</button>
        <div class="success-actions">
            <a href="<?= BASE_URL ?>/lacak.php?tiket=<?= urlencode($tiket_baru) ?>" class="btn btn-primary"><?= icon('search') ?> Lacak Sekarang</a>
            <a href="<?= BASE_URL ?>/detail_laporan.php?id=<?= (int)($koneksi->query("SELECT id FROM laporan WHERE no_tiket='".$koneksi->real_escape_string($tiket_baru)."'")->fetch_assoc()['id'] ?? 0) ?>" class="btn btn-outline">Lihat Detail</a>
            <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-outline">Buat Laporan Lain</a>
        </div>
        <p class="meta" style="margin-top:16px">Tip: screenshot halaman ini sebagai cadangan.</p>
    </div>
<?php else: ?>
    <div class="page-head">
        <div>
            <h1>Buat Laporan</h1>
            <p>Lengkapi form di kiri — panduan ada di kanan.</p>
        </div>
    </div>

    <div class="lapor-layout">
        <div class="card" style="margin-bottom:0">
            <?php if ($error): ?>
                <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="form" id="form-laporan">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="kategori_id">Kategori <span style="color:var(--danger)">*</span></label>
                    <select id="kategori_id" name="kategori_id" required>
                        <option value="">— Pilih kategori —</option>
                        <?php $kategori_list2 = $koneksi->query("SELECT id, nama FROM kategori ORDER BY nama");
                        while ($k = $kategori_list2->fetch_assoc()): ?>
                            <option value="<?= (int)$k['id'] ?>" <?= ((string)$kat_pilih === (string)$k['id']) ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="judul">Judul <span style="color:var(--danger)">*</span> <small id="c-judul" class="meta">0 / 150</small></label>
                    <input type="text" id="judul" name="judul" required maxlength="150"
                           placeholder="Contoh: Keran wastafel kantin bocor"
                           value="<?= e($_POST['judul'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="isi">Isi Laporan <span style="color:var(--danger)">*</span> <small id="c-isi" class="meta">0 / 3000</small></label>
                    <textarea id="isi" name="isi" rows="5" required maxlength="3000"
                              placeholder="Apa masalahnya? Di mana? Sejak kapan? Saran perbaikan?"><?= e($_POST['isi'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Siapa yang boleh lihat laporan ini? <span style="color:var(--danger)">*</span></label>
                    <div class="visibilitas-opts">
                        <label class="vis-opt">
                            <input type="radio" name="visibilitas" value="privat" <?= ($visibilitas ?? 'privat') === 'privat' ? 'checked' : '' ?>>
                            <span class="vis-ic"><?= icon('lock', 20) ?></span>
                            <span><strong>Privat</strong><small>Hanya kamu &amp; admin. Tidak tampil di daftar publik.</small></span>
                        </label>
                        <label class="vis-opt">
                            <input type="radio" name="visibilitas" value="publik" <?= ($visibilitas ?? '') === 'publik' ? 'checked' : '' ?>>
                            <span class="vis-ic"><?= icon('eye', 20) ?></span>
                            <span><strong>Publik</strong><small>Tampil di Riwayat Publik (nama disamarkan).</small></span>
                        </label>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:18px">
                    <label>Foto Bukti <small>(opsional, JPG/PNG/WEBP maks. 5 MB)</small></label>
                    <div id="drop-zone" class="drop-zone" onclick="document.getElementById('foto').click()">
                        <span class="drop-icon"><?= icon('camera',28) ?></span>
                        <p><strong>Klik atau drag foto ke sini</strong></p>
                        <small class="meta">Opsional — tapi sangat membantu</small>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" hidden onchange="previewFoto(this)">
                    </div>
                    <div id="preview-wrap" class="preview-box" hidden>
                        <img id="preview-foto" class="preview-thumb" alt="Preview foto bukti">
                        <div class="preview-info">
                            <strong id="foto-nama">foto.jpg</strong>
                            <span id="foto-meta" class="meta"></span>
                            <button type="button" class="btn btn-outline btn-sm" onclick="hapusFoto()"><?= icon('trash', 14) ?> Hapus foto</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block" id="btn-kirim"><?= icon('send') ?> Kirim Laporan</button>
                <p class="meta" style="margin-top:10px;text-align:center">Dengan mengirim kamu setuju menyampaikan secara sopan &amp; faktual.</p>
            </form>
        </div>

        <div class="lapor-side">
            <div class="guide-card">
                <h3><?= icon('help-circle',18) ?> Cara menulis laporan yang bagus</h3>
                <ol class="guide-steps">
                    <li><span class="guide-num">1</span><span><strong>Pilih kategori yang pas</strong><br>Supaya langsung ke penanggung jawab.</span></li>
                    <li><span class="guide-num">2</span><span><strong>Judul jelas & spesifik</strong><br>Contoh: “AC XII RPL 1 mati” lebih baik dari “AC rusak”.</span></li>
                    <li><span class="guide-num">3</span><span><strong>Isi: lokasi + kronologi</strong><br>Di mana, sejak kapan, dampaknya apa.</span></li>
                    <li><span class="guide-num">4</span><span><strong>Lampirkan foto jika ada</strong><br>Bikin verifikasi 2× lebih cepat.</span></li>
                </ol>
            </div>

            <div class="guide-card">
                <h3><?= icon('check-circle',18) ?> Tips biar cepat ditanggapi</h3>
                <ul class="guide-tips">
                    <li><?= icon('check-circle',16) ?><span>Gunakan bahasa sopan & faktual, hindari emosi.</span></li>
                    <li><?= icon('check-circle',16) ?><span>Satu laporan = satu masalah, jangan campur.</span></li>
                    <li><?= icon('check-circle',16) ?><span>Sertakan saran perbaikan kalau ada ide.</span></li>
                </ul>
            </div>

            <div class="privasi-card">
                <?= icon('shield',20) ?>
                <div>
                    <strong>Privasi terjaga</strong>
                    <p>Laporan <strong>privat</strong> hanya terlihat oleh kamu &amp; admin. Pilih <strong>publik</strong> jika ingin tampil di Riwayat Publik — nama pelapor selalu disamarkan.</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
