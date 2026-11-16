<?php
require __DIR__ . '/config/koneksi.php';

$PAGE_TITLE  = 'Tentang Kami';
$ACTIVE_MENU = '';
require __DIR__ . '/includes/header.php';

// Foto: simpan di assets/img/team/. Jika 'foto' kosong, tampil inisial + "Foto menyusul".
$tim = [
    [
        'nama'   => 'Muhammad Fahkri Pulungan',
        'panggil'=> 'Fahkri',
        'peran'  => 'Project Lead & Developer',
        'foto'   => 'fahkri.jpg',
        'bio'    => 'Memimpin pengembangan SAPA: menyusun struktur aplikasi dan database, membangun fitur utama, serta mengelola repository GitHub. Bekerja bersama tim menerjemahkan ide dan masukan menjadi fitur yang berjalan, lalu melakukan pengujian dan perbaikan.',
        'tools'  => ['PHP', 'MySQL', 'HTML/CSS/JS', 'Git'],
    ],
    [
        'nama'   => 'Aulya Riskia',
        'panggil'=> 'Aulya',
        'peran'  => 'UI/UX Designer & Front-End Contributor',
        'foto'   => 'aulya.jpg',
        'bio'    => 'Merancang tampilan dan tata letak halaman, menyiapkan presentasi proyek di Canva, serta membantu penyesuaian kode PHP agar desain bisa tampil di web.',
        'tools'  => ['Canva', 'UI Design', 'HTML/CSS', 'PHP'],
    ],
    [
        'nama'   => 'Syabila Munawadri',
        'panggil'=> 'Syabila',
        'peran'  => 'UI/UX Designer & Front-End Contributor',
        'foto'   => 'syabila.jpg',
        'bio'    => 'Membantu desain antarmuka dan menjaga konsistensi tata letak, menyiapkan presentasi Canva, serta ikut menyesuaikan kode PHP agar tampilan sesuai rancangan.',
        'tools'  => ['Canva', 'UI Design', 'Layout', 'PHP'],
    ],
    [
        'nama'   => 'Fatu Rizki Gabnesia',
        'panggil'=> 'Fatu',
        'peran'  => 'Feature Ideator, Tester & PHP Contributor',
        'foto'   => null,
        'bio'    => 'Menyumbang ide fitur dan masukan alur penggunaan, ikut menulis dan menyesuaikan sebagian kode PHP, lalu membantu menguji tampilan serta alur dari sudut pandang pengguna.',
        'tools'  => ['Ide fitur', 'PHP', 'Pengujian'],
    ],
    [
        'nama'   => 'Rifqi Naufal Fadillah',
        'panggil'=> 'Fadil',
        'peran'  => 'Feature Ideator, Tester & PHP Contributor',
        'foto'   => 'fadil.jpg',
        'bio'    => 'Memberi saran fitur dan kritik membangun pada tahap konsep, ikut mengerjakan sebagian kode PHP, serta membantu memprioritaskan kebutuhan pengguna.',
        'tools'  => ['Ide fitur', 'PHP', 'Kritik produk'],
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

<h2 class="section-title">Tim Kami</h2>
<div class="team-grid">
    <?php foreach ($tim as $t): ?>
        <article class="team-card">
            <?php if (!empty($t['foto'])): ?>
                <div class="team-photo">
                    <img src="<?= BASE_URL ?>/assets/img/team/<?= e($t['foto']) ?>"
                         alt="Foto <?= e($t['nama']) ?>" decoding="async">
                </div>
            <?php else: ?>
                <div class="team-photo is-empty" role="img" aria-label="Foto <?= e($t['nama']) ?> menyusul">
                    <span class="team-initial"><?= e(avatar_huruf($t['nama'])) ?></span>
                    <small>Foto menyusul</small>
                </div>
            <?php endif; ?>
            <div class="team-body">
                <h3 class="team-name"><?= e($t['nama']) ?></h3>
                <span class="team-role"><?= e($t['peran']) ?></span>
                <p class="team-bio"><?= e($t['bio']) ?></p>
                <div class="team-tools">
                    <?php foreach ($t['tools'] as $tool): ?>
                        <span class="chip"><?= e($tool) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<h2 class="section-title">Cara Kami Bekerja</h2>
<div class="steps about-steps">
    <div class="step-card">
        <div class="step-num">1</div>
        <h3>Ide &amp; masukan</h3>
        <p>Fatu dan Fadil mengumpulkan ide fitur serta kebutuhan pengguna, memberi kritik membangun, lalu ikut menulis kode PHP untuk mewujudkannya.</p>
    </div>
    <div class="step-card">
        <div class="step-num">2</div>
        <h3>Desain &amp; tata letak</h3>
        <p>Aulya dan Syabila merancang tampilan, tata letak, dan presentasi proyek di Canva, lalu menyesuaikan kode PHP agar desain tampil di web.</p>
    </div>
    <div class="step-card">
        <div class="step-num">3</div>
        <h3>Bangun &amp; uji</h3>
        <p>Fahkri memimpin pembangunan aplikasi, dibantu seluruh tim. Semuanya ikut menguji alur dan memperbaiki temuan.</p>
    </div>
</div>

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