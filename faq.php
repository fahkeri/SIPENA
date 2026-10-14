<?php
require __DIR__ . '/config/koneksi.php';

$PAGE_TITLE  = 'FAQ';
$ACTIVE_MENU = 'faq';
require __DIR__ . '/includes/header.php';

$faqs = [
    ['Siapa yang boleh menggunakan SIPENA?',
     'Seluruh warga SMK Negeri 7 Batam (siswa, guru, dan staf) dapat menggunakan SIPENA dengan mendaftar menggunakan NIS/NIP.'],
    ['Apakah laporan saya bersifat privasi?',
     'Secara default laporan bersifat privat — hanya Anda dan admin sekolah yang bisa melihatnya. Namun Anda bisa memilih "Publik" saat membuat laporan agar tampil di halaman Riwayat Laporan Publik (nama pelapor selalu disamarkan). Tiket tetap bisa dilacak siapa pun yang memegang nomornya.'],
    ['Apa itu Riwayat Laporan Publik?',
     'Halaman khusus berisi laporan-laporan yang ditandai publik oleh pelapornya. Identitas pelapor disembunyikan (tampil sebagai Anonim), sehingga aman untuk transparansi tanpa membuka privasi siapa pun.'],
    ['Bagaimana cara melacak laporan saya?',
     'Setelah mengirim laporan, Anda mendapatkan nomor tiket. Gunakan menu "Lacak Tiket" dan masukkan nomor tersebut, tanpa perlu login.'],
    ['Berapa lama laporan saya ditanggapi?',
     'Admin sekolah berusaha menanggapi setiap laporan maksimal 3 hari kerja. Status laporan: Menunggu → Diproses → Selesai.'],
    ['Apa saja yang boleh dilaporkan?',
     'Pengaduan fasilitas rusak, masalah kebersihan, keamanan, saran pembelajaran, dan aspirasi lainnya. Gunakan bahasa yang sopan dan faktual.'],
    ['Apakah harus melampirkan foto bukti?',
     'Tidak wajib, namun foto bukti sangat membantu pihak sekolah untuk menindaklanjuti laporan Anda dengan lebih cepat.'],
];
?>

<div class="page-head center">
    <div>
        <h1><?= icon('help-circle', 26) ?> Pertanyaan yang Sering Diajukan</h1>
        <p>Temukan jawaban seputar penggunaan SIPENA.</p>
    </div>
</div>

<div class="faq-list">
    <?php foreach ($faqs as $i => [$tanya, $jawab]): ?>
        <details class="faq-item" <?= $i === 0 ? 'open' : '' ?>>
            <summary><?= e($tanya) ?></summary>
            <p><?= e($jawab) ?></p>
        </details>
    <?php endforeach; ?>
</div>

<div class="card cta-card">
    <h2>Masih ada pertanyaan?</h2>
    <p>Kirimkan langsung melalui laporan — kami siap membantu.</p>
    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">Mulai Melapor</a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
