<?php
/* ============================================================
   FILE: buat_laporan.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Form untuk membuat laporan baru: pilih jenis, kategori, tulis
   judul/isi, pilih anonim, dan lampirkan foto bukti (opsional).

   ALUR
   1. Hanya siswa yang login & approved yang boleh mengakses.
   2. Saat POST: cek CSRF, validasi isian, cek kategori, cek
      rate limit (maks 5 laporan/jam), upload foto.
   3. Simpan laporan + buat nomor tiket + notifikasi ke petugas.
   4. Redirect ke halaman sukses yang menampilkan nomor tiket.

   VARIABEL PENTING
   $tiket_baru      : nomor tiket setelah berhasil (untuk halaman sukses)
   $kategori_dipilih: kategori dari form cepat / URL
   $jenis_dipilih   : Pengaduan/Kritik/Saran
   $anonim_dipilih  : true kalau pelapor memilih anonim
   $error           : pesan kesalahan validasi
   ============================================================ */
require __DIR__ . '/config/koneksi.php';
wajib_login();
wajib_approved();
wajib_tidak_dibanned();

// Staf tidak membuat laporan dari sini; mereka punya panel sendiri.
if (is_staff()) {
    header('Location: ' . BASE_URL . halaman_utama_role());
    exit;
}

$error = '';
$tiket_baru = null;

// Pilihan awal form (dari POST kalau validasi gagal, atau dari URL ?kategori=).
$kategori_dipilih = $_POST['kategori_id'] ?? $_GET['kategori'] ?? '';
$jenis_dipilih = $_POST['jenis'] ?? 'Pengaduan';
if (!in_array($jenis_dipilih, ['Pengaduan', 'Kritik', 'Saran'], true)) $jenis_dipilih = 'Pengaduan';
$anonim_dipilih = !empty($_POST['anonim']);

// Rate limit: max 5 laporan per jam per user (anti spam)
function cek_rate_limit($koneksi, $id_pengguna) {
    $stmt = $koneksi->prepare("SELECT COUNT(*) AS n FROM laporan WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmt->bind_param('i', $id_pengguna);
    $stmt->execute();
    $n = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    return $n < 5;
}

// ============================================================
// PROSES KIRIM LAPORAN (hanya saat form di-POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();

    // Ambil & bersihkan isian form.
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    $jenis       = $_POST['jenis'] ?? 'Pengaduan';
    $judul       = trim($_POST['judul'] ?? '');
    $isi         = trim($_POST['isi'] ?? '');
    $anonim      = !empty($_POST['anonim']) ? 1 : 0;
    $nama_foto   = null;

    if (!in_array($jenis, ['Pengaduan', 'Kritik', 'Saran'], true)) $jenis = 'Pengaduan';
    $label_judul = $jenis === 'Pengaduan' ? 'Lokasi / Judul' : 'Judul';

    // Validasi isian: kategori -> panjang judul -> panjang isi.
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
        $stmt_cek_kategori = $koneksi->prepare("SELECT id FROM kategori WHERE id = ?");
        $stmt_cek_kategori->bind_param('i', $kategori_id);
        $stmt_cek_kategori->execute();
        if ($stmt_cek_kategori->get_result()->num_rows === 0) {
            $error = 'Kategori tidak valid.';
        }
        $stmt_cek_kategori->close();
        // Rate limit
        if ($error === '' && !cek_rate_limit($koneksi, (int)$_SESSION['user_id'])) {
            $error = 'Kamu sudah mengirim 5 laporan dalam 1 jam terakhir. Coba lagi nanti agar tidak spam.';
        }
    }

    // Upload foto bukti (opsional). Fungsi ini juga memvalidasi
    // ukuran, ekstensi, dan isi file gambar.
    if ($error === '' && !empty($_FILES['foto']['name'])) {
        [$nama_foto, $error_foto] = simpan_foto_bukti($_FILES['foto'], 'bukti');
        if ($error_foto) $error = $error_foto;
    }

    // Semua valid -> simpan laporan, buat tiket, dan kabari petugas.
    if ($error === '') {
        $no_tiket = generate_no_tiket($koneksi);
        $id_pengguna      = (int)$_SESSION['user_id'];
        $stmt = $koneksi->prepare('INSERT INTO laporan (no_tiket, user_id, kategori_id, jenis, judul, isi, foto, anonim) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('siissssi', $no_tiket, $id_pengguna, $kategori_id, $jenis, $judul, $isi, $nama_foto, $anonim);
        if ($stmt->execute()) {
            $id_laporan_baru = $koneksi->insert_id;
            $stmt->close();
            // Petugas validasi + admin memantau laporan baru
            kirim_notifikasi_role($koneksi, ['petugas_validasi', 'admin', 'superadmin'],
                'Laporan baru: ' . $no_tiket,
                $jenis . ' — ' . mb_strimwidth($judul, 0, 80, '…'),
                BASE_URL . '/admin/detail.php?id=' . $id_laporan_baru);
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

// Kalau URL membawa ?tiket=..., tampilkan halaman sukses
// (hanya kalau tiket itu memang milik pengguna yang login).
if (isset($_GET['tiket'])) {
    $tiket_baru = trim($_GET['tiket']);
    $stmt_cek_tiket = $koneksi->prepare("SELECT id FROM laporan WHERE no_tiket = ? AND user_id = ?");
    $id_pengguna = (int)$_SESSION['user_id'];
    $stmt_cek_tiket->bind_param('si', $tiket_baru, $id_pengguna);
    $stmt_cek_tiket->execute();
    if ($stmt_cek_tiket->get_result()->num_rows === 0) $tiket_baru = null;
    $stmt_cek_tiket->close();
}

$PAGE_TITLE  = 'Buat Laporan';
$ACTIVE_MENU = 'lapor';
require __DIR__ . '/includes/header.php';
?>

<?php if ($tiket_baru): ?>
    <!-- Halaman sukses: tampilkan nomor tiket + tombol salin/lacak. -->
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

            <!-- Form laporan. enctype multipart wajib untuk upload foto. -->
            <form method="POST" enctype="multipart/form-data" class="form" id="form-laporan">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="jenis">Jenis laporan <span style="color:var(--danger)">*</span></label>
                    <select id="jenis" name="jenis" required aria-describedby="jenis-help">
                        <option value="Pengaduan" <?= $jenis_dipilih === 'Pengaduan' ? 'selected' : '' ?>>Pengaduan — ada masalah yang perlu ditangani</option>
                        <option value="Kritik" <?= $jenis_dipilih === 'Kritik' ? 'selected' : '' ?>>Kritik — penilaian terhadap hal yang kurang pas</option>
                        <option value="Saran" <?= $jenis_dipilih === 'Saran' ? 'selected' : '' ?>>Saran — usulan perbaikan atau ide baru</option>
                    </select>
                    <?= field_help('Pengaduan = ada masalah yang perlu ditangani. Kritik = penilaian terhadap hal yang kurang pas. Saran = usulan perbaikan atau ide baru. Bidang masalahnya — kebersihan, fasilitas, keamanan, kantin, akademik — dipilih di kolom <strong>Kategori</strong> di bawah.', 'jenis-help') ?>
                </div>

                <div class="form-group">
                    <label for="kategori_id">Kategori <span style="color:var(--danger)">*</span></label>
                    <select id="kategori_id" name="kategori_id" required aria-describedby="kategori-help">
                        <option value="">— Pilih kategori —</option>
                        <?php $daftar_kategori_form = $koneksi->query("SELECT id, nama FROM kategori ORDER BY nama");
                        while ($kategori = $daftar_kategori_form->fetch_assoc()): ?>
                            <option value="<?= (int)$kategori['id'] ?>" <?= ((string)$kategori_dipilih === (string)$kategori['id']) ? 'selected' : '' ?>><?= e($kategori['nama']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <?= field_help('Pilih yang paling dekat dengan isi laporan.', 'kategori-help') ?>
                </div>

                <div class="form-group">
                    <label for="judul"><span id="label-judul-text"><?= $jenis_dipilih === 'Pengaduan' ? 'Lokasi / Judul' : 'Judul' ?></span> <span style="color:var(--danger)">*</span> <small id="c-judul" class="meta">0 / 150</small></label>
                    <input type="text" id="judul" name="judul" required maxlength="150"
                           aria-describedby="judul-help"
                           placeholder="<?= $jenis_dipilih === 'Pengaduan' ? 'Contoh: AC ruang XII RPL 2 mati sejak kemarin' : 'Contoh: Pelayanan kantin perlu lebih cepat' ?>"
                           value="<?= e($_POST['judul'] ?? '') ?>">
                    <?= field_help(
                        '<span id="judul-help-text">' . ($jenis_dipilih === 'Pengaduan'
                            ? 'Tulis lokasi kejadian (contoh: <strong>AC ruang XII RPL 2</strong>). Kalau pengaduanmu bukan soal tempat, tulis pokok masalahnya (contoh: <strong>Kas kelas tidak dilaporkan</strong>). 10–150 karakter.'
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
                        <input type="checkbox" name="anonim" value="1" <?= $anonim_dipilih ? 'checked' : '' ?>>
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

        <!-- Panduan di kanan: cara menulis laporan + tips + info privasi. -->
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
/* ============================================================
   SCRIPT 1 — ISI OTOMATIS DARI FORM CEPAT
   Form di index.php menyimpan draft ke sessionStorage
   ('sapa_draft'). Script ini mengisinya ke form lengkap.
   ============================================================ */
(function () {
    try {
        var dataDraft = sessionStorage.getItem('sapa_draft');
        if (!dataDraft) return;
        sessionStorage.removeItem('sapa_draft');

        var draft = JSON.parse(dataDraft);
        if (draft.jenis) {
            var pilihJenisEl = document.getElementById('jenis');
            if (pilihJenisEl) pilihJenisEl.value = draft.jenis;
        }
        if (draft.kategori_id) {
            var pilihKategoriEl = document.getElementById('kategori_id');
            if (pilihKategoriEl) pilihKategoriEl.value = draft.kategori_id;
        }
        if (draft.judul) {
            var inputJudul = document.getElementById('judul');
            if (inputJudul) inputJudul.value = draft.judul;
        }
        if (draft.isi) {
            var inputIsi = document.getElementById('isi');
            if (inputIsi) inputIsi.value = draft.isi;
        }
    } catch (kesalahan) {
        // Draft rusak / sessionStorage diblokir: abaikan.
    }
})();

/* ============================================================
   SCRIPT 2 — LABEL DINAMIS
   Pengaduan -> "Lokasi / Judul" (contoh menunjuk tempat).
   Kritik/Saran -> "Judul".
   ============================================================ */
(function () {
    var form = document.getElementById('form-laporan');
    if (!form) return;

    var labelJudul = document.getElementById('label-judul-text');
    var inputJudul = document.getElementById('judul');
    var helpJudul = document.getElementById('judul-help-text');
    if (!labelJudul || !inputJudul || !helpJudul) return;

    function perbaruiLabelJenis() {
        var pilihJenis = form.querySelector('[name="jenis"]');
        var nilaiJenis = pilihJenis ? pilihJenis.value : 'Pengaduan';
        var modePengaduan = nilaiJenis === 'Pengaduan';

        labelJudul.textContent = modePengaduan ? 'Lokasi / Judul' : 'Judul';
        inputJudul.placeholder = modePengaduan
            ? 'Contoh: AC ruang XII RPL 2 mati sejak kemarin'
            : 'Contoh: Pelayanan kantin perlu lebih cepat';
        helpJudul.innerHTML = modePengaduan
            ? 'Tulis lokasi kejadian (contoh: <strong>AC ruang XII RPL 2</strong>). Kalau pengaduanmu bukan soal tempat, tulis pokok masalahnya (contoh: <strong>Kas kelas tidak dilaporkan</strong>). 10–150 karakter.'
            : 'Tulis judul singkat 10–150 karakter yang menggambarkan masukanmu.';
    }

    var pilihJenisAwal = form.querySelector('[name="jenis"]');
    if (pilihJenisAwal) pilihJenisAwal.addEventListener('change', perbaruiLabelJenis);
    perbaruiLabelJenis();
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
