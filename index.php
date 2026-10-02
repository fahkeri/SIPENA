<?php
require __DIR__ . '/config/koneksi.php';

$total_laporan = $koneksi->query("SELECT COUNT(*) AS n FROM laporan")->fetch_assoc()['n'];
$laporan_selesai = $koneksi->query("SELECT COUNT(*) AS n FROM laporan WHERE status='Selesai'")->fetch_assoc()['n'];
$total_user = $koneksi->query("SELECT COUNT(*) AS n FROM users WHERE role='siswa'")->fetch_assoc()['n'];
$total_kategori = $koneksi->query("SELECT COUNT(*) AS n FROM kategori")->fetch_assoc()['n'];

$PAGE_TITLE  = 'Beranda';
$ACTIVE_MENU = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-text">
        <span class="hero-tag"><?= icon('graduation-cap', 15) ?> Suara Siswa, Didengar Sekolah</span>
        <h1>Sampaikan <span class="text-gradient">Kritik, Saran &amp; Pengaduan</span> untuk Sekolah yang Lebih Baik</h1>
        <p>
            SIPENA adalah sarana resmi SMKN Negeri 7 Batam. Setiap laporan mendapat <strong>nomor tiket</strong> untuk dilacak
            sampai <strong>Selesai</strong> — transparan & aman.
        </p>
        <div class="trust-row hero-badges">
            <span class="trust-badge"><?= icon('shield',14) ?> Privasi terjaga</span>
            <span class="trust-badge"><?= icon('clock',14) ?> Respon ≤ 3 hari kerja</span>
            <span class="trust-badge"><?= icon('check-circle',14) ?> Dilacak via tiket</span>
        </div>
        <div class="hero-actions">
            <?php if (sudah_login()): ?>
                <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary btn-lg"><?= icon('plus') ?> Buat Laporan</a>
                <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline btn-lg"><?= icon('grid') ?> Dashboard</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg"><?= icon('user-plus') ?> Daftar &amp; Lapor Sekarang</a>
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
        <p class="meta" style="margin-top:14px;text-align:center">Data real-time dari database — bukan dummy.</p>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Cara Kerja SIPENA</h2>
    <p class="section-sub">Empat langkah mudah — dari lapor sampai selesai</p>
    <div class="steps">
        <div class="step-card">
            <div class="step-num">1</div>
            <h3>Daftar / Login</h3>
            <p>Gunakan NIS. 30 detik jadi akun.</p>
        </div>
        <div class="step-card">
            <div class="step-num">2</div>
            <h3>Isi Laporan</h3>
            <p>Pilih kategori, tulis detail & lampirkan foto bila ada.</p>
        </div>
        <div class="step-card">
            <div class="step-num">3</div>
            <h3>Dapatkan Tiket</h3>
            <p>Nomor tiket unik: <code>TKT-xxxx-xxxx</code>. Simpan & bagikan.</p>
        </div>
        <div class="step-card">
            <div class="step-num">4</div>
            <h3>Pantau Status</h3>
            <p>Menunggu → Diproses → Selesai. Cek via Lacak tanpa login.</p>
        </div>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Kategori Laporan</h2>
    <p class="section-sub">Klik untuk langsung membuat laporan di kategori tersebut</p>
    <div class="kategori-grid">
        <?php
        $kats = $koneksi->query("SELECT k.id, k.nama, COUNT(l.id) AS jml FROM kategori k LEFT JOIN laporan l ON l.kategori_id = k.id GROUP BY k.id, k.nama ORDER BY k.nama");
        $tone = 0;
        while ($k = $kats->fetch_assoc()):
            $tone++;
        ?>
            <a class="kategori-card" href="<?= BASE_URL ?>/buat_laporan.php?kategori=<?= (int)$k['id'] ?>">
                <span class="kategori-icon tone-<?= ($tone % 4) + 1 ?>"><?= icon(kategori_icon($k['nama']), 24) ?></span>
                <span class="kategori-nama"><?= e($k['nama']) ?></span>
                <span class="kategori-jml"><?= (int)$k['jml'] ?> laporan</span>
            </a>
        <?php endwhile; ?>
    </div>
</section>

<section class="section">
    <div class="card cta-card">
        <h2>Siap menyuarakan perubahan?</h2>
        <p>Laporanmu didengar & ditindaklanjuti. Mulai dari hal kecil — kebersihan, fasilitas, hingga ide untuk sekolah.</p>
        <div class="success-actions" style="justify-content:center"><a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg"><?= icon('send') ?> Kirim Laporan Pertama</a><a href="<?= BASE_URL ?>/faq.php" class="btn btn-outline">Pelajari FAQ</a></div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
