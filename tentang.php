<?php
/* ============================================================
   tentang.php — Halaman "Tentang Kami"
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Menampilkan profil tim pengembang SAPA, alasan proyek dibuat,
   cara tim bekerja, dan kredit sekolah/guru pembimbing.

   ISI UTAMA
   1) $tim          = daftar anggota tim (array).
   2) Bagian "Kenapa SAPA dibuat?"  = latar belakang proyek.
   3) Perulangan $tim               = cetak kartu tiap anggota.
   4) Bagian "Cara Kami Bekerja"    = tiga langkah kerja tim.

   STRUKTUR SATU ANGGOTA TIM ($tim)
   - nama    : nama lengkap
   - panggil : nama panggilan di kartu
   - peran   : jabatan di tim (Project Lead, UI/UX, dll.)
   - foto    : nama file di assets/img/team/, atau null kalau belum ada
   - bio     : penjelasan singkat kontribusi
   - tools   : daftar keahlian/tools yang dipakai

   Catatan foto: kalau 'foto' null, kartu menampilkan inisial nama
   dan tulisan "Foto menyusul" (tidak ada gambar rusak).
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

$PAGE_TITLE  = 'Tentang Kami';
$ACTIVE_MENU = '';
require __DIR__ . '/includes/header.php';

// Data tim. Foto disimpan di assets/img/team/.
$tim = [
    [
        'nama'   => 'Muhammad Fahkri Pulungan',
        'panggil'=> 'Fahkri',
        'peran'  => 'Project Lead & Backend Developer',
        'foto'   => 'fahkri.jpg',
        'bio'    => 'Merancang arsitektur aplikasi dan enam tabel database, membangun alur status dari validasi sampai selesai, serta menjaga keamanan dasar: CSRF, hash password, dan validasi upload. Mengelola repository GitHub dan memimpin pengujian sebelum rilis.',
        'tools'  => ['PHP', 'MySQL', 'Git', 'Keamanan dasar'],
    ],
    [
        'nama'   => 'Aulya Riskia',
        'panggil'=> 'Aulya',
        'peran'  => 'UI/UX Designer & Front-End Developer',
        'foto'   => 'aulya.jpg',
        'bio'    => 'Menyusun arah visual SAPA: palet kuning-hitam-putih, tipografi, dan tata letak tiap halaman. Mengubah rancangan itu menjadi CSS dan komponen antarmuka, termasuk efek kaca yang dipakai di seluruh situs.',
        'tools'  => ['UI Design', 'HTML/CSS', 'Layout', 'Canva'],
    ],
    [
        'nama'   => 'Syabila Munawadri',
        'panggil'=> 'Syabila',
        'peran'  => 'Visual Designer & Presentation',
        'foto'   => 'syabila.jpg',
        'bio'    => 'Menjaga konsistensi tampilan antar halaman: jarak, ikon, badge status, dan tampilan di layar ponsel. Menyiapkan aset visual serta materi presentasi Canva agar cerita proyek mudah diikuti.',
        'tools'  => ['Visual design', 'Ikon & aset', 'Canva', 'Mobile'],
    ],
    [
        'nama'   => 'Fatu Rizki Gabnesia',
        'panggil'=> 'Fatu',
        'peran'  => 'Feature Analyst & Tester',
        'foto'   => null,
        'bio'    => 'Mengusulkan fitur dari keluhan siswa sehari-hari, lalu menyusun alur pemakaian untuk siswa, validator, petugas proses, dan admin. Menguji tiap status laporan, mencatat temuan, dan menyesuaikan sebagian kode PHP.',
        'tools'  => ['Analisis fitur', 'Pengujian', 'PHP'],
    ],
    [
        'nama'   => 'Rifqi Naufal Fadillah',
        'panggil'=> 'Fadil',
        'peran'  => 'Product Researcher & PHP Contributor',
        'foto'   => 'fadil.jpg',
        'bio'    => 'Mengumpulkan contoh keluhan nyata di sekolah sebagai bahan kebutuhan produk, memberi kritik pada tahap konsep, dan membantu memprioritaskan fitur. Ikut menulis sebagian kode PHP dan menyiapkan data awal untuk pengujian.',
        'tools'  => ['Riset kebutuhan', 'Prioritas fitur', 'PHP'],
    ],
];
?>

<div class="page-head center">
    <div>
        <span class="hero-tag"><?= icon('users', 15) ?> Tim di Balik SAPA</span>
        <h1>Tentang Kami</h1>
        <p>Lima siswa SMKN 7 Batam yang mengembangkan SAPA — dari ide, desain, sampai kode.</p>
    </div>
</div>

<div class="about-page">
<!-- 1. Kenapa SAPA dibuat? (latar belakang proyek). -->
<section class="card about-hero">
    <div class="about-hero-text">
        <h2>Kenapa SAPA dibuat?</h2>
        <p>
            SAPA lahir dari masalah sederhana: banyak keluhan siswa yang tidak sampai ke pihak sekolah,
            atau sampai tapi tidak jelas tindak lanjutnya. Kami membuat satu tempat untuk menyampaikan
            <strong>pengaduan, kritik, dan saran</strong> — lengkap dengan nomor tiket yang bisa dilacak,
            pilihan anonim, dan alur yang transparan.
        </p>
        <blockquote class="about-quote">
            Lima orang, satu tujuan: memastikan suara siswa benar-benar didengar.
        </blockquote>
    </div>
</section>

<!-- 2. Kartu anggota tim. Data diambil dari array $tim di atas. -->
<h2 class="section-title">Tim Kami</h2>
<div class="team-grid">
    <?php foreach ($tim as $anggota): ?>
        <article class="team-card">
            <?php if (!empty($anggota['foto'])): ?>
                <div class="team-photo">
                    <img src="<?= BASE_URL ?>/assets/img/team/<?= e($anggota['foto']) ?>"
                         alt="Foto <?= e($anggota['nama']) ?>" decoding="async">
                </div>
            <?php else: ?>
                <div class="team-photo is-empty" role="img" aria-label="Foto <?= e($anggota['nama']) ?> menyusul">
                    <span class="team-initial"><?= e(avatar_huruf($anggota['nama'])) ?></span>
                    <small>Foto menyusul</small>
                </div>
            <?php endif; ?>
            <div class="team-body">
                <h3 class="team-name"><?= e($anggota['nama']) ?></h3>
                <span class="team-role"><?= e($anggota['peran']) ?></span>
                <p class="team-bio"><?= e($anggota['bio']) ?></p>
                <div class="team-tools">
                    <?php foreach ($anggota['tools'] as $tool): ?>
                        <span class="chip"><?= e($tool) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<!-- 3. Tiga langkah kerja tim: riset -> desain -> bangun/uji. -->
<h2 class="section-title">Cara Kami Bekerja</h2>
<div class="steps about-steps">
    <div class="step-card">
        <div class="step-num">1</div>
        <h3>Riset &amp; prioritas</h3>
        <p>Fatu dan Fadil mengumpulkan keluhan nyata siswa, menyusun alur pemakaian tiap peran, lalu mengurutkan fitur mana yang dikerjakan lebih dulu.</p>
    </div>
    <div class="step-card">
        <div class="step-num">2</div>
        <h3>Desain &amp; tampilan</h3>
        <p>Aulya menyusun arah visual dan tata letak halaman, Syabila menjaga konsistensi antar halaman dan menyiapkan materi presentasi Canva.</p>
    </div>
    <div class="step-card">
        <div class="step-num">3</div>
        <h3>Bangun, uji, perbaiki</h3>
        <p>Fahkri membangun aplikasi dan database, dibantu seluruh tim. Semuanya ikut menguji tiap status laporan sampai alurnya benar.</p>
    </div>
</div>

<!-- 4. Kredit sekolah & guru pembimbing. -->
<section class="card about-credit">
    <?= logo_smkn7('school', 56, 'about-credit-logo') ?>
    <div>
        <strong>Dikembangkan untuk SMK Negeri 7 Batam</strong>
        <p class="meta">SAPA — Saluran Aspirasi &amp; Penyampaian Aduan. Guru Pembimbing: Debby Fransurya, S.Kom.</p>
    </div>
</section>

<div class="about-actions">
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali ke Beranda</a>
    <?php if (sudah_login() && !is_staff()): ?>
        <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-primary"><?= icon('grid', 16) ?> Buka Dashboard</a>
    <?php endif; ?>
</div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>