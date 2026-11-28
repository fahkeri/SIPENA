<?php
/* ============================================================
   FILE: includes/footer.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Bagian bawah semua halaman:
   - menutup <main> yang dibuka header.php,
   - footer 3 kolom (brand, menu sesuai role, kontak sekolah),
   - tombol "kembali ke atas",
   - modal login/daftar (auth_modal.php),
   - variabel BASE_URL & status login untuk JavaScript,
   - memuat assets/js/main.js (interaksi halaman).

   CATATAN
   Menu footer mengikuti role, sama seperti menu di header.
   File ini harus di-require PALING AKHIR di setiap halaman.
   ============================================================ */
?>
</main>

<!-- ============================================================
     FOOTER — identitas sekolah, menu, kontak, kredit
     ============================================================ -->
<footer class="footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <div class="footer-brand-head">
                <?= logo_smkn7('school', 54, 'footer-logo') ?>
                <div>
                    <strong>SMK NEGERI 7 BATAM</strong>
                    <small>Sekolah Menengah Kejuruan Negeri</small>
                </div>
            </div>
            <p>SMKN 7 Batam &mdash; Sekolah Kejuruan yang mencetak generasi siap kerja, terampil, dan berdaya saing global.</p>
            <p class="meta" style="margin-top:6px"><strong>SAPA</strong> &mdash; Saluran Aspirasi &amp; Penyampaian Aduan.</p>
            <div class="footer-sosmed">
                <a href="https://www.facebook.com/share/g/19FMNAqW2N/" aria-label="Facebook SMKN 7 Batam"><?= icon('facebook', 18) ?></a>
                <a href="https://www.instagram.com/smkn7batam_official?stkn=OXJvczMwbXQ2YTU3" aria-label="Instagram SMKN 7 Batam"><?= icon('instagram', 18) ?></a>
                <a href="https://youtube.com/@smkn7batam_official?si=K7LXhAWfhg3vpmtO" aria-label="YouTube SMKN 7 Batam"><?= icon('youtube', 18) ?></a>
            </div>
        </div>
        <div>
            <h4>Menu Utama</h4>
            <ul class="footer-links">
                <?php /* Menu footer disesuaikan dengan role pengguna. */ ?>
                <?php if (sudah_login() && is_admin()): ?>
                    <li><a href="<?= BASE_URL ?>/admin/index.php">Panel Admin</a></li>
                    <li><a href="<?= BASE_URL ?>/admin/pengguna.php">Kelola Pengguna</a></li>
                    <li><a href="<?= BASE_URL ?>/admin/kategori.php">Kelola Kategori</a></li>
                    <?php if (is_superadmin()): ?><li><a href="<?= BASE_URL ?>/superadmin/index.php">Panel Superadmin</a></li><?php endif; ?>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/notifikasi.php">Notifikasi</a></li>
                    <li><a href="<?= BASE_URL ?>/pengaturan.php">Pengaturan</a></li>
                <?php elseif (sudah_login() && is_validator()): ?>
                    <li><a href="<?= BASE_URL ?>/admin/validasi.php">Validasi Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/notifikasi.php">Notifikasi</a></li>
                    <li><a href="<?= BASE_URL ?>/pengaturan.php">Pengaturan</a></li>
                <?php elseif (sudah_login() && is_processor()): ?>
                    <li><a href="<?= BASE_URL ?>/admin/proses.php">Proses Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/notifikasi.php">Notifikasi</a></li>
                    <li><a href="<?= BASE_URL ?>/pengaturan.php">Pengaturan</a></li>
                <?php elseif (sudah_login()): ?>
                    <li><a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a></li>
                    <li><a href="<?= BASE_URL ?>/buat_laporan.php">Buat Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan Publik</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/notifikasi.php">Notifikasi</a></li>
                    <li><a href="<?= BASE_URL ?>/pengaturan.php">Pengaturan</a></li>
                <?php else: ?>
                    <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= e(url_auth('login', '/dashboard.php')) ?>" data-auth-open="login">Login</a></li>
                    <li><a href="<?= e(url_auth('register', '/dashboard.php')) ?>" data-auth-open="register">Daftar</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div>
            <h4>Kontak Sekolah</h4>
            <ul class="footer-kontak">
                <li><?= icon('map-pin', 17) ?><span>Perumahan Sekawan Pemko, Kelurahan Belian, Kecamatan Batam Kota, Kota Batam, Kepulauan Riau 29463</span></li>
                <li><?= icon('phone', 17) ?><span>(0778) 4805790</span></li>
                <li><?= icon('mail', 17) ?><span>smknegeri7batam@gmail.com</span></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p class="footer-copy">&copy; <?= date('Y') ?> SMKN 7 Batam.<br>Guru Pembimbing: Debby Fransurya, S.Kom.</p>
        <a class="footer-about" href="<?= BASE_URL ?>/tentang.php">Tentang Kami</a>
    </div>
</footer>
<!-- Tombol kembali ke atas: muncul setelah scroll (diatur main.js). -->
<button type="button" class="scroll-top" id="scrollTop" aria-label="Kembali ke atas" title="Kembali ke atas">
    <?= icon('arrow-up', 22) ?>
</button>

<!-- Modal login/daftar dipakai di semua halaman (dipicu tombol Login/Daftar). -->
<?php require __DIR__ . '/auth_modal.php'; ?>

<!-- Data dari PHP untuk JavaScript. -->
<script>
window.SAPA_BASE = <?= json_encode(BASE_URL) ?>;
window.SAPA_LOGGED_IN = <?= sudah_login() ? 'true' : 'false' ?>;
</script>
<!-- Interaksi & animasi halaman. Dimuat paling akhir supaya DOM sudah siap. -->
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: 1 ?>"></script>
</body>
</html>
