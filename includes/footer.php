</main>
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
            <div class="footer-sosmed">
                <a href="https://www.facebook.com/share/g/19FMNAqW2N/" aria-label="Facebook SMKN 7 Batam"><?= icon('facebook', 18) ?></a>
                <a href="https://www.instagram.com/smkn7batam_official?stkn=OXJvczMwbXQ2YTU3" aria-label="Instagram SMKN 7 Batam"><?= icon('instagram', 18) ?></a>
                <a href="https://youtube.com/@smkn7batam_official?si=K7LXhAWfhg3vpmtO" aria-label="YouTube SMKN 7 Batam"><?= icon('youtube', 18) ?></a>
            </div>
        </div>
        <div>
            <h4>Menu Utama</h4>
            <ul class="footer-links">
                <?php if (sudah_login() && ($_SESSION['role'] ?? '') === 'admin'): ?>
                    <li><a href="<?= BASE_URL ?>/admin/index.php">Panel Admin</a></li>
                    <li><a href="<?= BASE_URL ?>/admin/kategori.php">Kelola Kategori</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Laporan Publik</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/notifikasi.php">Notifikasi</a></li>
                    <li><a href="<?= BASE_URL ?>/pengaturan.php">Pengaturan</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <?php elseif (sudah_login()): ?>
                    <li><a href="<?= BASE_URL ?>/dashboard.php">Dashboard</a></li>
                    <li><a href="<?= BASE_URL ?>/buat_laporan.php">Buat Laporan</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat.php">Riwayat</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Laporan Publik</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/notifikasi.php">Notifikasi</a></li>
                    <li><a href="<?= BASE_URL ?>/pengaturan.php">Pengaturan</a></li>
                    <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <?php else: ?>
                    <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                    <li><a href="<?= BASE_URL ?>/riwayat_publik.php">Laporan Publik</a></li>
                    <li><a href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                    <li><a href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
                    <li><a href="<?= BASE_URL ?>/login.php">Login</a></li>
                    <li><a href="<?= BASE_URL ?>/register.php">Daftar</a></li>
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
    </div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: 1 ?>"></script>
</body>
</html>
