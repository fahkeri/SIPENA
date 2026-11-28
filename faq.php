<?php
/* ============================================================
   FILE: faq.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Halaman FAQ (pertanyaan yang sering diajukan). Berisi daftar
   tanya-jawab statis tentang cara pakai SAPA, lalu ditampilkan
   sebagai accordion <details>.

   VARIABEL PENTING
   $faqs : array pasangan [pertanyaan, jawaban]
   ============================================================ */
require __DIR__ . '/config/koneksi.php';

$PAGE_TITLE  = 'FAQ';
$ACTIVE_MENU = 'faq';
require __DIR__ . '/includes/header.php';

// Daftar tanya-jawab. Tinggal tambah baris baru kalau ada pertanyaan lain.
$faqs = [
    ['Apa itu SAPA?',
     'SAPA (Saluran Aspirasi & Penyampaian Aduan) adalah wadah resmi SMK Negeri 7 Batam untuk menyampaikan pengaduan, kritik, dan saran. Setiap laporan mendapat nomor tiket yang bisa dilacak sampai selesai.'],
    ['Siapa yang boleh menggunakan SAPA?',
     'Seluruh warga SMK Negeri 7 Batam (siswa, guru, dan staf) dapat menggunakan SAPA dengan mendaftar menggunakan NIS/NIP.'],
    ['Apa perbedaan Pengaduan, Kritik, dan Saran?',
     'Pengaduan untuk masalah yang perlu ditindaklanjuti, misalnya AC rusak, sampah menumpuk, atau kas kelas tidak dilaporkan. Kritik untuk penilaian terhadap hal yang menurutmu kurang pas, misalnya pelayanan kantin lambat. Saran untuk usulan perbaikan atau ide baru, misalnya menambah tempat sampah terpisah. Bidang masalahnya — kebersihan, fasilitas, keamanan, kantin, akademik — dipilih di kolom Kategori.'],
    ['Apakah laporan saya bisa anonim?',
     'Bisa. Centang "Kirim sebagai anonim" saat membuat laporan — namamu tidak ditampilkan di Riwayat Laporan. Admin dan Petugas Validasi tetap bisa melihat identitas asli untuk verifikasi.'],
    ['Apakah semua laporan tampil di Riwayat Laporan?',
     'Ya. Semua laporan tampil di halaman Riwayat Laporan agar transparan. Nama pelapor hanya ditampilkan jika kamu tidak memilih anonim.'],
    ['Bagaimana alur laporan saya?',
     'Laporan masuk ke Petugas Validasi. Jika valid → Diproses oleh Petugas Proses → diajukan selesai → dikonfirmasi Admin → Selesai. Jika tidak valid, laporan Ditolak disertai alasan yang bisa kamu baca.'],
    ['Bagaimana cara melacak laporan saya?',
     'Setelah mengirim laporan, kamu mendapatkan nomor tiket. Gunakan menu "Lacak Tiket" dan masukkan nomor tersebut, tanpa perlu login.'],
    ['Berapa lama laporan saya ditanggapi?',
     'Petugas berusaha memvalidasi dan menindaklanjuti setiap laporan maksimal 3 hari kerja. Status dan tanggapan bisa kamu pantau lewat tiket atau notifikasi.'],
    ['Apakah harus melampirkan foto bukti?',
     'Tidak wajib, namun foto bukti sangat membantu petugas memverifikasi dan menindaklanjuti laporan dengan lebih cepat.'],
];
?>

<div class="page-head center">
    <div>
        <h1><?= icon('help-circle', 26) ?> Pertanyaan yang Sering Diajukan</h1>
        <p>Temukan jawaban seputar penggunaan SAPA.</p>
    </div>
</div>

<!-- Daftar FAQ. Item pertama dibuka otomatis. -->
<div class="faq-list">
    <?php foreach ($faqs as $indeks_faq => [$pertanyaan, $jawaban]): ?>
        <details class="faq-item" <?= $indeks_faq === 0 ? 'open' : '' ?>>
            <summary><?= e($pertanyaan) ?></summary>
            <p><?= e($jawaban) ?></p>
        </details>
    <?php endforeach; ?>
</div>

<!-- Ajakan kalau pertanyaan belum terjawab. -->
<div class="card cta-card">
    <h2>Masih ada pertanyaan?</h2>
    <p>Kirimkan langsung melalui laporan — kami siap membantu.</p>
    <?php if (sudah_login()): ?>
        <a href="<?= BASE_URL ?>/buat_laporan.php" class="btn btn-primary">Buat Laporan</a>
    <?php else: ?>
        <button type="button" class="btn btn-primary" data-auth-open="register">Daftar &amp; Mulai Melapor</button>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
