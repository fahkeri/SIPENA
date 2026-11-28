<?php
/* ============================================================
   FILE: includes/auth_brand.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Panel kiri pada modal login/daftar dan halaman auth:
   logo sekolah, penjelasan singkat SAPA, tiga keunggulan,
   statistik mini, dan kutipan. Isinya murni tampilan (tanpa
   query database), supaya modal terasa menjelaskan produk.
   ============================================================ */
?>
<aside class="auth-brand">
    <div class="auth-pattern"></div>
    <img src="<?= BASE_URL ?>/assets/img/logo-smkn7.png" alt="Logo SMKN 7 Batam" class="auth-brand-logo">
    <h2>SAPA <span>SMKN 7</span></h2>
    <p class="brand-sub">Saluran Aspirasi &amp; Penyampaian Aduan — suara kamu, langsung sampai ke sekolah.</p>

    <!-- Tiga keunggulan utama SAPA. -->
    <ul class="auth-feats">
        <li><span class="feat-ic"><?= icon('shield', 20) ?></span><span><strong>Bisa Anonim</strong> — pilih tampil nama atau sembunyikan</span></li>
        <li><span class="feat-ic"><?= icon('clock', 20) ?></span><span><strong>Cepat</strong> — divalidasi &amp; diproses petugas</span></li>
        <li><span class="feat-ic"><?= icon('check-circle', 20) ?></span><span><strong>Transparan</strong> — status bisa dilacak pakai tiket</span></li>
    </ul>

    <!-- Statistik ringkas (teks tetap, bukan data database). -->
    <div class="auth-stats">
        <div><span class="num">3</span><span class="lbl">Langkah Kirim</span></div>
        <div><span class="num">24/7</span><span class="lbl">Siap Dikirim</span></div>
        <div><span class="num">100%</span><span class="lbl">Bisa Anonim</span></div>
    </div>

    <blockquote class="auth-quote">
        “Sekolah yang baik mendengarkan muridnya. Di sini, setiap suara dihargai.”
        <cite>— Tim SAPA SMKN 7 Batam</cite>
    </blockquote>
</aside>
