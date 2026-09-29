<?php
require __DIR__ . '/config/koneksi.php';

// Statistik untuk landing page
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
            SIPENA adalah sarana resmi SMK Negeri 7 Batam untuk menyalurkan aspirasi.
            Setiap laporan akan mendapatkan <strong>nomor tiket</strong> agar bisa dilacak
            sampai selesai ditangani.
        </p>
        <div class="hero-actions">
            <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg"><?= icon('user-plus') ?> Daftar &amp; Lapor Sekarang</a>
            <a href="<?= BASE_URL ?>/lacak.php" class="btn btn-outline btn-lg"><?= icon('search') ?> Lacak Tiket</a>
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
    <h2 class="section-title">Cara Kerja SIPENA</h2>
    <p class="section-sub">Empat langkah mudah menyampaikan aspirasimu</p>
    <div class="steps">
        <div class="step-card">
            <div class="step-num">1</div>
            <h3>Daftar / Login</h3>
            <p>Buat akun menggunakan NIS, atau login jika sudah punya akun.</p>
        </div>
        <div class="step-card">
            <div class="step-num">2</div>
            <h3>Isi Laporan</h3>
            <p>Pilih kategori, tulis judul &amp; isi laporan, lampirkan foto bukti bila ada.</p>
        </div>
        <div class="step-card">
            <div class="step-num">3</div>
            <h3>Dapatkan Tiket</h3>
            <p>Sistem memberikan nomor tiket unik untuk setiap laporan yang terkirim.</p>
        </div>
        <div class="step-card">
            <div class="step-num">4</div>
            <h3>Pantau Status</h3>
            <p>Lacak perkembangan laporanmu: Menunggu → Diproses → Selesai.</p>
        </div>
    </div>
</section>

<section class="section">
    <h2 class="section-title">Kategori Laporan</h2>
    <p class="section-sub">Klik kategori untuk langsung membuat laporan</p>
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

<?php require __DIR__ . '/includes/footer.php'; ?>
