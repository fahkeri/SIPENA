<?php
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

if (is_staff()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$error = '';
$tiket_baru = null;

$kategori_list = $koneksi->query("SELECT id, nama FROM kategori ORDER BY nama");
$kat_pilih = $_POST['kategori_id'] ?? $_GET['kategori'] ?? '';
$jenis_pilih = $_POST['jenis'] ?? 'Pengaduan';
if (!in_array($jenis_pilih, ['Pengaduan', 'Kritik', 'Saran'], true)) $jenis_pilih = 'Pengaduan';
$anonim_pilih = !empty($_POST['anonim']);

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
    $jenis       = $_POST['jenis'] ?? 'Pengaduan';
    $judul       = trim($_POST['judul'] ?? '');
    $isi         = trim($_POST['isi'] ?? '');
    $anonim      = !empty($_POST['anonim']) ? 1 : 0;
    $nama_foto   = null;

    if (!in_array($jenis, ['Pengaduan', 'Kritik', 'Saran'], true)) $jenis = 'Pengaduan';
    $label_judul = $jenis === 'Pengaduan' ? 'Lokasi' : 'Judul';

    // Validasi lebih ketat
    if ($kategori_id <= 0) {
        $error = 'Pilih kategori masalah terlebih dahulu.';
    } elseif (mb_strlen($judul) < 10) {
        $error = $label_judul . ' minimal 10 karakter agar jelas (mis: "AC ruang XII RPL 1 mati sejak kemarin").';
    } elseif (mb_strlen($judul) > 150) {
        $error = $label_judul . ' maksimal 150 karakter.';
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

    // Upload foto bukti (opsional) — pakai helper bersama
    if ($error === '' && !empty($_FILES['foto']['name'])) {
        [$nama_foto, $err_foto] = simpan_foto_bukti($_FILES['foto'], 'bukti');
        if ($err_foto) $error = $err_foto;
    }

    if ($error === '') {
        $no_tiket = generate_no_tiket($koneksi);
        $uid      = (int)$_SESSION['user_id'];
        $stmt = $koneksi->prepare('INSERT INTO laporan (no_tiket, user_id, kategori_id, jenis, judul, isi, foto, anonim) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('siissssi', $no_tiket, $uid, $kategori_id, $jenis, $judul, $isi, $nama_foto, $anonim);
        if ($stmt->execute()) {
            $lap_id = $koneksi->insert_id;
            $stmt->close();
            // Petugas validasi + admin memantau laporan baru
            kirim_notifikasi_role($koneksi, ['petugas_validasi', 'admin', 'superadmin'],
                'Laporan baru: ' . $no_tiket,
                $jenis . ' — ' . mb_strimwidth($judul, 0, 80, '…'),
                BASE_URL . '/admin/detail.php?id=' . $lap_id);
            set_flash('success', 'Laporan berhasil terkirim! Tiket: ' . $no_tiket);
            header('Location: ' . BASE_URL . '/buat_laporan.php?tiket=' . urlencode($no_tiket));
            exit;
        }
        // Hapus foto orphan jika DB gagal
        if ($nama_foto && is_file(__DIR__ . '/uploads/' . $nama_foto)) unlink(__DIR__ . '/uploads/' . $nama_foto);
        $error = 'Gagal menyimpan laporan. Coba lagi.';
        $stmt->close();
    } else {
        if ($nama_foto && is_file(__DIR__ . '/uploads/' . $nama_foto)) unlink(__DIR__ . '/uploads/' . $nama_foto);
    }
}

if (isset($_GET['tiket'])) {
    $tiket_baru = trim($_GET['tiket']);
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
            <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-outline">Buat Laporan Lain</a>
        </div>
        <p class="meta" style="margin-top:16px">Laporan masuk ke antrean <strong>Petugas Validasi</strong> dulu, lalu diproses petugas. Kamu akan dapat notifikasi di setiap tahap.</p>
    </div>
<?php else: ?>
    <div class="page-head">
        <div>
            <h1>Buat Laporan</h1>
            <p>Pilih jenisnya, lengkapi detail, lalu tentukan mau tampil nama atau anonim.</p>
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
                    <label>Jenis laporan <span style="color:var(--danger)">*</span></label>
                    <div class="jenis-opts">
                        <label class="vis-opt">
                            <input type="radio" name="jenis" value="Pengaduan" <?= $jenis_pilih === 'Pengaduan' ? 'checked' : '' ?>>
                            <span class="vis-ic"><?= icon('alert-triangle', 20) ?></span>
                            <span><strong>Pengaduan</strong><small>Masalah/fasilitas yang perlu ditindak.</small></span>
                        </label>
                        <label class="vis-opt">
                            <input type="radio" name="jenis" value="Kritik" <?= $jenis_pilih === 'Kritik' ? 'checked' : '' ?>>
                            <span class="vis-ic"><?= icon('message-circle', 20) ?></span>
                            <span><strong>Kritik</strong><small>Masukan terhadap kebijakan/pelayanan.</small></span>
                        </label>
                        <label class="vis-opt">
                            <input type="radio" name="jenis" value="Saran" <?= $jenis_pilih === 'Saran' ? 'checked' : '' ?>>
                            <span class="vis-ic"><?= icon('pen', 20) ?></span>
                            <span><strong>Saran</strong><small>Ide perbaikan untuk sekolah.</small></span>
                        </label>
                    </div>
                    <?= field_help('Pengaduan untuk masalah nyata, Kritik untuk masukan, Saran untuk ide perbaikan.') ?>
                </div>

                <div class="form-group">
                    <label for="kategori_id">Kategori <span style="color:var(--danger)">*</span></label>
                    <select id="kategori_id" name="kategori_id" required aria-describedby="kategori-help">
                        <option value="">— Pilih kategori —</option>
                        <?php $kategori_list2 = $koneksi->query("SELECT id, nama FROM kategori ORDER BY nama");
                        while ($k = $kategori_list2->fetch_assoc()): ?>
                            <option value="<?= (int)$k['id'] ?>" <?= ((string)$kat_pilih === (string)$k['id']) ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <?= field_help('Pilih yang paling dekat dengan isi laporan.', 'kategori-help') ?>
                </div>

                <div class="form-group">
                    <label for="judul"><span id="label-judul-text"><?= $jenis_pilih === 'Pengaduan' ? 'Lokasi' : 'Judul' ?></span> <span style="color:var(--danger)">*</span> <small id="c-judul" class="meta">0 / 150</small></label>
                    <input type="text" id="judul" name="judul" required maxlength="150"
                           aria-describedby="judul-help"
                           placeholder="<?= $jenis_pilih === 'Pengaduan' ? 'Contoh: Kantin lantai 1, dekat wastafel' : 'Contoh: Pelayanan kantin perlu lebih cepat' ?>"
                           value="<?= e($_POST['judul'] ?? '') ?>">
                    <?= field_help(
                        '<span id="judul-help-text">' . ($jenis_pilih === 'Pengaduan'
                            ? 'Tulis lokasi spesifik, 10–150 karakter. Contoh: <strong>AC ruang XII RPL 2</strong>.'
                            : 'Tulis judul singkat 10–150 karakter yang menggambarkan masukanmu.') . '</span>',
                        'judul-help'
                    ) ?>
                </div>

                <div class="form-group">
                    <label for="isi">Isi Laporan <span style="color:var(--danger)">*</span> <small id="c-isi" class="meta">0 / 3000</small></label>
                    <textarea id="isi" name="isi" rows="5" required maxlength="3000"
                              aria-describedby="isi-help"
                              placeholder="Apa masalahnya? Di mana? Sejak kapan? Saran perbaikan?"><?= e($_POST['isi'] ?? '') ?></textarea>
                    <?= field_help('20–3000 karakter. Jelaskan lokasi, waktu, kronologi, dan dampaknya.', 'isi-help') ?>
                </div>

                <div class="form-group">
                    <label>Identitas pelapor <span style="color:var(--danger)">*</span></label>
                    <label class="vis-opt">
                        <input type="checkbox" name="anonim" value="1" <?= $anonim_pilih ? 'checked' : '' ?>>
                        <span class="vis-ic"><?= icon('eye-off', 20) ?></span>
                        <span><strong>Kirim sebagai anonim</strong><small>Nama kamu tidak ditampilkan di Riwayat Laporan. Admin tetap bisa melihat identitas untuk verifikasi.</small></span>
                    </label>
                    <small class="meta">Kalau tidak dicentang, nama kamu tampil di Riwayat Laporan.</small>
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
                    <li><span class="guide-num">1</span><span><strong>Pilih jenis &amp; kategori yang pas</strong><br>Supaya langsung ke petugas yang tepat.</span></li>
                    <li><span class="guide-num">2</span><span><strong>Lokasi / judul jelas &amp; spesifik</strong><br>Contoh: “AC XII RPL 1 mati” lebih baik dari “AC rusak”.</span></li>
                    <li><span class="guide-num">3</span><span><strong>Isi: lokasi + kronologi</strong><br>Di mana, sejak kapan, dampaknya apa.</span></li>
                    <li><span class="guide-num">4</span><span><strong>Lampirkan foto jika ada</strong><br>Bikin verifikasi 2× lebih cepat.</span></li>
                </ol>
            </div>

            <div class="guide-card">
                <h3><?= icon('check-circle',18) ?> Tips biar cepat ditanggapi</h3>
                <ul class="guide-tips">
                    <li><?= icon('check-circle',16) ?><span>Gunakan bahasa sopan &amp; faktual, hindari emosi.</span></li>
                    <li><?= icon('check-circle',16) ?><span>Satu laporan = satu masalah, jangan campur.</span></li>
                    <li><?= icon('check-circle',16) ?><span>Sertakan saran perbaikan kalau ada ide.</span></li>
                </ul>
            </div>

            <div class="privasi-card">
                <?= icon('shield',20) ?>
                <div>
                    <strong>Bisa anonim</strong>
                    <p>Semua laporan tampil di <strong>Riwayat Laporan</strong>, tapi nama kamu hanya ditampilkan kalau kamu tidak memilih anonim. Admin tetap melihat identitas untuk verifikasi.</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    // Bawa isian dari form cepat di landing page
    try {
        var raw = sessionStorage.getItem('sapa_draft');
        if (!raw) return;
        sessionStorage.removeItem('sapa_draft');
        var d = JSON.parse(raw);
        if (d.jenis) {
            var j = document.querySelector('input[name="jenis"][value="' + d.jenis + '"]');
            if (j) j.checked = true;
        }
        if (d.kategori_id) {
            var k = document.getElementById('kategori_id');
            if (k) k.value = d.kategori_id;
        }
        if (d.judul) {
            var ju = document.getElementById('judul');
            if (ju) ju.value = d.judul;
        }
        if (d.isi) {
            var is = document.getElementById('isi');
            if (is) is.value = d.isi;
        }
    } catch (e) {}
})();

// Label dinamis: Pengaduan = Lokasi, Kritik/Saran = Judul
(function () {
    var form = document.getElementById('form-laporan');
    if (!form) return;
    var label = document.getElementById('label-judul-text');
    var input = document.getElementById('judul');
    var help = document.getElementById('judul-help-text');
    if (!label || !input || !help) return;

    function perbarui() {
        var dipilih = form.querySelector('input[name="jenis"]:checked');
        var jenis = dipilih ? dipilih.value : 'Pengaduan';
        var pengaduan = jenis === 'Pengaduan';
        label.textContent = pengaduan ? 'Lokasi' : 'Judul';
        input.placeholder = pengaduan
            ? 'Contoh: Kantin lantai 1, dekat wastafel'
            : 'Contoh: Pelayanan kantin perlu lebih cepat';
        help.innerHTML = pengaduan
            ? 'Tulis lokasi spesifik, 10–150 karakter. Contoh: <strong>AC ruang XII RPL 2</strong>.'
            : 'Tulis judul singkat 10–150 karakter yang menggambarkan masukanmu.';
    }

    form.querySelectorAll('input[name="jenis"]').forEach(function (r) {
        r.addEventListener('change', perbarui);
    });
    perbarui();
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
