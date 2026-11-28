<?php
/* ============================================================
   FILE: index.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Halaman depan (landing page) SAPA. Menjelaskan produk,
   menampilkan statistik & diagram, dan menyediakan form
   "Kirim Laporan" cepat untuk pengunjung.

   ALUR
   1. Ambil angka statistik + data diagram dari database.
   2. Tampilkan hero, form cepat, cara kerja, diagram, kategori.
   3. Form cepat menyimpan draft ke sessionStorage lalu:
      - kalau sudah login  -> pindah ke buat_laporan.php
      - kalau belum login  -> buka modal login.

   DIPANGGUNAKAN BERSAMA
   - includes/header.php & footer.php (kerangka halaman)
   - includes/charts.php (diagram)
   - assets/js/main.js (interaksi)
   ============================================================ */
require __DIR__ . '/config/koneksi.php';
require __DIR__ . '/includes/charts.php';

// --- Statistik ringkas untuk kartu di hero ---
$total_laporan   = $koneksi->query("SELECT COUNT(*) AS n FROM laporan")->fetch_assoc()['n'];
$laporan_selesai = $koneksi->query("SELECT COUNT(*) AS n FROM laporan WHERE status='Selesai'")->fetch_assoc()['n'];
$total_user      = $koneksi->query("SELECT COUNT(*) AS n FROM users WHERE role='siswa'")->fetch_assoc()['n'];
$total_kategori  = $koneksi->query("SELECT COUNT(*) AS n FROM kategori")->fetch_assoc()['n'];

// Data diagram status/jenis/tren (fungsi ada di includes/charts.php).
$data_diagram = sapa_data_diagram($koneksi);

$PAGE_TITLE  = 'Beranda';
$ACTIVE_MENU = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- ============================================================
     01. HERO — penjelasan singkat + statistik + tombol aksi
     ============================================================ -->
<section class="hero">
    <div class="hero-text">
        <span class="hero-tag"><?= icon('graduation-cap', 15) ?> Suara Siswa, Didengar Sekolah</span>
        <h1>Sampaikan <span class="text-gradient">Pengaduan, Kritik &amp; Saran</span> untuk Sekolah yang Lebih Baik</h1>
        <p>
            <strong>SAPA</strong> adalah sarana resmi SMK Negeri 7 Batam. Pilih mau tampil dengan nama atau
            <strong>anonim</strong> — setiap laporan tetap mendapat <strong>nomor tiket</strong> untuk dilacak
            sampai <strong>Selesai</strong>.
        </p>
        <div class="trust-row hero-badges">
            <span class="trust-badge"><?= icon('shield',14) ?> Bisa anonim</span>
            <span class="trust-badge"><?= icon('clock',14) ?> Divalidasi petugas</span>
            <span class="trust-badge"><?= icon('check-circle',14) ?> Dilacak via tiket</span>
        </div>
        <div class="hero-actions">
            <?php if (sudah_login()): ?>
                <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary btn-lg"><?= icon('plus') ?> Buat Laporan</a>
                <a href="<?= BASE_URL ?>/riwayat_publik.php" class="btn btn-outline btn-lg"><?= icon('eye') ?> Riwayat Laporan</a>
            <?php else: ?>
                <button type="button" class="btn btn-primary btn-lg" data-auth-open="login"><?= icon('send') ?> Buat Laporan Sekarang</button>
                <a href="<?= BASE_URL ?>/lacak.php" class="btn btn-outline btn-lg"><?= icon('search') ?> Lacak Tiket</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-card">
        <div class="stat-grid">
            <div class="stat-item">
                <span class="stat-num"><?= (int)$total_laporan ?></span>
                <span class="stat-label">Laporan Masuk</span>
            </div>
            <div class="stat-item">
                <span class="stat-num"><?= (int)$laporan_selesai ?></span>
                <span class="stat-label">Selesai Ditangani</span>
            </div>
            <div class="stat-item">
                <span class="stat-num"><?= (int)$total_user ?></span>
                <span class="stat-label">Pengguna Terdaftar</span>
            </div>
            <div class="stat-item">
                <span class="stat-num"><?= (int)$total_kategori ?></span>
                <span class="stat-label">Kategori</span>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Kirim Laporan</h2>
    <p class="section-sub">Sampaikan laporanmu langsung dari sini. Pilih jenis, kategori, lalu tulis kejadiannya.</p>
    <!-- Form cepat: data disimpan sebagai draft, lalu diteruskan ke
         buat_laporan.php (kalau sudah login) atau modal login. -->
    <div class="card quick-report-card">
        <form id="quickReportForm" class="form" data-logged-in="<?= sudah_login() ? '1' : '0' ?>">
            <div class="form-group">
                <label for="q-jenis">Jenis laporan <span style="color:var(--danger)">*</span></label>
                <select id="q-jenis" name="jenis" required aria-describedby="q-jenis-help">
                    <option value="Pengaduan">Pengaduan — ada masalah yang perlu ditangani</option>
                    <option value="Kritik">Kritik — penilaian terhadap hal yang kurang pas</option>
                    <option value="Saran">Saran — usulan perbaikan atau ide baru</option>
                </select>
                <?= field_help('Pengaduan = ada masalah yang perlu ditangani. Kritik = penilaian terhadap hal yang kurang pas. Saran = usulan perbaikan atau ide baru. Bidang masalahnya — kebersihan, fasilitas, keamanan, kantin, akademik — dipilih di kolom <strong>Kategori</strong>.', 'q-jenis-help') ?>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="q-kategori">Kategori <span style="color:var(--danger)">*</span></label>
                    <select id="q-kategori" name="kategori_id" required aria-describedby="q-kategori-help">
                        <option value="">— Pilih kategori —</option>
                        <?php $daftar_kategori = $koneksi->query("SELECT id, nama FROM kategori ORDER BY nama");
                        while ($kategori = $daftar_kategori->fetch_assoc()): ?>
                            <option value="<?= (int)$kategori['id'] ?>"><?= e($kategori['nama']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <?= field_help('Pilih yang paling dekat dengan isi laporan.', 'q-kategori-help') ?>
                </div>
                <div class="form-group">
                    <label for="q-judul"><span id="q-label-judul">Lokasi / Judul</span> <span style="color:var(--danger)">*</span></label>
                    <input type="text" id="q-judul" name="judul" required maxlength="150"
                           aria-describedby="q-judul-help"
                           placeholder="Contoh: Kantin lantai 1, dekat wastafel">
                    <?= field_help('<span id="q-judul-help-text">Tulis lokasi kejadian — kalau bukan soal tempat, tulis pokok masalahnya. 10–150 karakter.</span>', 'q-judul-help') ?>
                </div>
            </div>
            <div class="form-group">
                <label for="q-isi">Isi <span style="color:var(--danger)">*</span></label>
                <textarea id="q-isi" name="isi" rows="4" required maxlength="3000" aria-describedby="q-isi-help" placeholder="Apa masalahnya? Di mana? Sejak kapan? Saran perbaikan?"></textarea>
                <?= field_help('20–3000 karakter. Jelaskan lokasi, waktu, kronologi, dan dampaknya.', 'q-isi-help') ?>
            </div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <button type="submit" class="btn btn-primary"><?= icon('arrow-right') ?> Lanjut Kirim Laporan</button>
                <span class="meta">Laporan akan ditinjau oleh petugas sekolah.</span>
            </div>
        </form>
    </div>
</section>

<section class="section">
    <!-- 02. Cara kerja: 4 tahap alur laporan SAPA. -->
    <h2 class="section-title">Cara Kerja SAPA</h2>
    <p class="section-sub">Setiap laporan melewati validasi dan proses sebelum dinyatakan selesai.</p>
    <div class="steps">
        <div class="step-card">
            <div class="step-num">1</div>
            <h3>Lapor</h3>
            <p>Pilih jenis: pengaduan, kritik, atau saran. Bisa anonim.</p>
        </div>
        <div class="step-card">
            <div class="step-num">2</div>
            <h3>Validasi</h3>
            <p>Petugas Validasi mengecek kebenaran laporan. Jika tidak valid, ditolak + feedback.</p>
        </div>
        <div class="step-card">
            <div class="step-num">3</div>
            <h3>Proses</h3>
            <p>Petugas Proses menindaklanjuti &amp; mencatat alur prosesnya.</p>
        </div>
        <div class="step-card">
            <div class="step-num">4</div>
            <h3>Selesai</h3>
            <p>Admin mengonfirmasi hasil proses, lalu status selesai diterima pelapor.</p>
        </div>
    </div>
</section>

<!-- 03. Transparansi: diagram status, jenis, dan tren 6 bulan.
         Digambar oleh includes/charts.php. -->
<section class="section">
    <h2 class="section-title">Transparansi Laporan</h2>
    <p class="section-sub">Lihat perkembangan laporan siswa — dari masuk, divalidasi, diproses, sampai selesai.</p>
    <?= render_diagram_laporan($data_diagram) ?>
</section>

<!-- 04. Kategori: tiap kartu menghitung jumlah laporan di kategori itu
         dan mengarah ke form laporan dengan kategori terpilih. -->
<section class="section">
    <h2 class="section-title">Kategori Laporan</h2>
    <p class="section-sub">Klik untuk langsung membuat laporan di kategori tersebut</p>
    <div class="kategori-grid">
        <?php
        $daftar_kategori = $koneksi->query("SELECT k.id, k.nama, COUNT(l.id) AS jml FROM kategori k LEFT JOIN laporan l ON l.kategori_id = k.id GROUP BY k.id, k.nama ORDER BY k.nama");
        $nomor_warna = 0;
        while ($kategori = $daftar_kategori->fetch_assoc()):
            $nomor_warna++;
        ?>
            <a class="kategori-card" href="<?= BASE_URL ?>/buat_laporan.php?kategori=<?= (int)$kategori['id'] ?>">
                <span class="kategori-icon tone-<?= ($nomor_warna % 4) + 1 ?>"><?= icon(kategori_icon($kategori['nama']), 24) ?></span>
                <span class="kategori-nama"><?= e($kategori['nama']) ?></span>
                <span class="kategori-jml"><?= (int)$kategori['jml'] ?> laporan</span>
            </a>
        <?php endwhile; ?>
    </div>
</section>

<!-- 05. Ajakan terakhir (CTA) sebelum footer. -->
<section class="section">
    <div class="card cta-card">
        <h2>Siap menyuarakan perubahan?</h2>
        <p>Laporanmu divalidasi, diproses, dan dikonfirmasi admin — bukan cuma "ditutup" tanpa tindak lanjut.</p>
        <div class="success-actions" style="justify-content:center">
            <?php if (sudah_login()): ?>
                <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary btn-lg"><?= icon('send') ?> Kirim Laporan</a>
            <?php else: ?>
                <button type="button" class="btn btn-primary btn-lg" data-auth-open="login"><?= icon('send') ?> Kirim Laporan Pertama</button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/riwayat_publik.php" class="btn btn-outline">Lihat Riwayat Laporan</a>
        </div>
    </div>
</section>

<script>
/* ============================================================
   SCRIPT 1 — LABEL DINAMIS PADA FORM CEPAT
   Kalau jenis = Pengaduan, label berubah jadi "Lokasi / Judul"
   dan contoh di placeholder menunjuk tempat. Untuk Kritik/Saran
   labelnya cukup "Judul".
   ============================================================ */
(function () {
    var form = document.getElementById('quickReportForm');
    if (!form) return;
    var label = document.getElementById('q-label-judul');
    var input = document.getElementById('q-judul');
    var help = document.getElementById('q-judul-help-text');
    if (!label || !input || !help) return;

    function perbaruiLabelJenis() {
        var pilihJenis = form.querySelector('[name="jenis"]');
        var modePengaduan = !pilihJenis || pilihJenis.value === 'Pengaduan';

        label.textContent = modePengaduan ? 'Lokasi / Judul' : 'Judul';
        input.placeholder = modePengaduan
            ? 'Contoh: Kantin lantai 1, dekat wastafel'
            : 'Contoh: Pelayanan kantin perlu lebih cepat';
        help.textContent = modePengaduan
            ? 'Tulis lokasi kejadian — kalau bukan soal tempat, tulis pokok masalahnya. 10–150 karakter.'
            : 'Tulis judul singkat 10–150 karakter.';
    }

    var pilihJenisAwal = form.querySelector('[name="jenis"]');
    if (pilihJenisAwal) pilihJenisAwal.addEventListener('change', perbaruiLabelJenis);
    perbaruiLabelJenis();
})();

/* ============================================================
   SCRIPT 2 — SIMPAN DRAFT & ARAHKAN KE FORM LENGKAP
   Isi form cepat disimpan ke sessionStorage, lalu:
   - sudah login  -> pindah ke buat_laporan.php (draft terisi otomatis).
   - belum login  -> buka modal login.
   ============================================================ */
(function () {
    var form = document.getElementById('quickReportForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var draftLaporan = {
            jenis: (form.querySelector('[name="jenis"]') || {}).value || 'Pengaduan',
            kategori_id: form.kategori_id.value,
            judul: form.judul.value.trim(),
            isi: form.isi.value.trim()
        };

        try {
            sessionStorage.setItem('sapa_draft', JSON.stringify(draftLaporan));
        } catch (kesalahan) {
            // sessionStorage diblokir: lanjut tanpa draft.
        }

        if (form.getAttribute('data-logged-in') === '1') {
            window.location.href = window.SAPA_BASE + '/buat_laporan.php';
        } else if (typeof window.openAuthModal === 'function') {
            window.openAuthModal('login');
        }
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
