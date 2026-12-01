<?php
/* ============================================================
   FILE: includes/auth_modal.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Modal login & daftar yang muncul di atas halaman (bukan
   halaman terpisah). Dipakai di semua halaman lewat footer.php.

   ISI
   1. Bagian PHP: menentukan mode awal (login/daftar) dan
      menyiapkan soal verifikasi manusia (bot check).
   2. HTML: panel kiri (branding) + panel kanan (form login/daftar).
   3. JavaScript: menggeser panel, memuat soal bot, mengunci
      fokus di dalam modal, dan menutup dengan Esc.

   CATATAN
   Form login dikirim ke login.php, form daftar ke register.php.
   Keduanya memakai CSRF token.
   ============================================================ */
if (!sudah_login()):
// Modal auth dibuka otomatis kalau halaman diakses dengan ?auth=login|register
// (mis. setelah redirect wajib_login, setelah error, atau dari tautan lama).
$auth_awal = in_array($_GET['auth'] ?? '', ['login', 'register'], true) ? $_GET['auth'] : '';

// Cadangan tanpa JavaScript: siapkan soal verifikasi di server supaya form
// tetap bisa dikirim walau fetch() tidak jalan.
if ($auth_awal !== '' && (empty($_SESSION['botcheck_login_tanya']) || empty($_SESSION['botcheck_login_jawab']))) {
    $angka1 = random_int(1, 9);
    $angka2 = random_int(2, 9);
    $_SESSION['botcheck_login_jawab'] = (string)($angka1 + $angka2);
    $_SESSION['botcheck_login_tanya'] = "$angka1 + $angka2 = ?";
    $_SESSION['botcheck_login_time'] = time();
}
$botcheck_tanya = (string)($_SESSION['botcheck_login_tanya'] ?? '');
$is_register = $auth_awal === 'register';
?>
<!-- ============ MODAL LOGIN / DAFTAR (sliding) ============ -->
<div class="auth-modal" id="authModal"<?= $auth_awal === '' ? ' hidden' : '' ?>>
    <div class="auth-modal-backdrop" data-auth-close></div>
    <div class="auth-modal-box" role="dialog" aria-modal="true" aria-label="Login atau daftar SAPA" tabindex="-1">
        <a class="auth-modal-close" href="<?= e(BASE_URL) ?>/index.php" data-auth-close aria-label="Tutup">&times;</a>
        <div class="auth-slider<?= $is_register ? ' is-register' : '' ?>" id="authSlider">
            <aside class="auth-slide-visual auth-brand">
                <div class="auth-pattern"></div>
                <img src="<?= BASE_URL ?>/assets/img/logo-smkn7.png" alt="Logo SMKN 7 Batam" class="auth-brand-logo">
                <h2>SAPA <span>SMKN 7</span></h2>
                <p class="brand-sub">Saluran Aspirasi &amp; Penyampaian Aduan — suara kamu, langsung sampai ke sekolah.</p>
                <ul class="auth-feats">
                    <li><span class="feat-ic"><?= icon('shield', 20) ?></span><span><strong>Bisa Anonim</strong> — pilih tampil nama atau sembunyikan</span></li>
                    <li><span class="feat-ic"><?= icon('clock', 20) ?></span><span><strong>Cepat</strong> — divalidasi &amp; diproses petugas</span></li>
                    <li><span class="feat-ic"><?= icon('check-circle', 20) ?></span><span><strong>Transparan</strong> — status bisa dilacak pakai tiket</span></li>
                </ul>
                <blockquote class="auth-quote">
                    &ldquo;Sekolah yang baik mendengarkan muridnya. Di sini, setiap suara dihargai.&rdquo;
                    <cite>&mdash; Tim SAPA SMKN 7 Batam</cite>
                </blockquote>
            </aside>

            <section class="auth-slide-forms">
                <div class="auth-tabs<?= $is_register ? ' is-register' : '' ?>" role="tablist" aria-label="Masuk atau daftar" id="authTabs">
                    <a class="auth-tab" id="authTabLogin" role="tab" href="<?= e(url_auth('login')) ?>" aria-selected="<?= $is_register ? 'false' : 'true' ?>" aria-controls="authPaneLogin" data-auth-switch="login"<?= $is_register ? ' tabindex="-1"' : '' ?>>Masuk</a>
                    <a class="auth-tab" id="authTabRegister" role="tab" href="<?= e(url_auth('register')) ?>" aria-selected="<?= $is_register ? 'true' : 'false' ?>" aria-controls="authPaneRegister" data-auth-switch="register"<?= $is_register ? '' : ' tabindex="-1"' ?>>Daftar</a>
                </div>

                <div class="auth-pane" id="authPaneLogin" role="tabpanel" aria-labelledby="authTabLogin" data-auth-pane="login"<?= $is_register ? ' hidden' : '' ?>>
                    <div class="auth-header">
                        <span class="auth-icon"><?= icon('lock', 22) ?></span>
                        <h1>Masuk ke SAPA</h1>
                        <p>Login dengan NIS dan password untuk melanjutkan.</p>
                    </div>
                    <!-- Form login: NIS + password + verifikasi manusia.
                         Dikirim ke login.php (bukan diproses di file ini). -->
                    <form method="POST" action="<?= BASE_URL ?>/login.php" class="form" id="authLoginForm" autocomplete="on">
                        <?= csrf_field() ?>
                        <input type="hidden" name="next" id="authNext" value="/buat_laporan.php">
                        <div class="form-group">
                            <label for="m-nis">NIS / Username</label>
                            <input type="text" id="m-nis" name="nis" required placeholder="Masukkan NIS Anda" autocomplete="username" aria-describedby="m-nis-help">
                            <?= field_help('NIS yang terdaftar di SAPA, contoh <strong>2024001</strong>.', 'm-nis-help') ?>
                        </div>
                        <div class="form-group">
                            <label for="m-password">Password</label>
                            <?= password_field('m-password', 'password', 'Masukkan password', 'required autocomplete="current-password" aria-describedby="m-password-help"') ?>
                            <?= field_help('Minimal 8 karakter. Huruf besar dan kecil dibedakan.', 'm-password-help') ?>
                        </div>
                        <div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true">
                            <label for="m-website-url">Jangan diisi</label>
                            <input type="text" id="m-website-url" name="website_url" autocomplete="off" tabindex="-1">
                        </div>
                        <div class="form-group">
                            <label for="m-botcheck">Verifikasi manusia <span style="color:var(--danger)">*</span></label>
                            <div style="display:flex;gap:10px;align-items:center">
                                <span class="chip" id="authBotQuestion" style="font-family:monospace;font-size:1rem;white-space:nowrap"><?= $botcheck_tanya !== '' ? e($botcheck_tanya) : 'memuat...' ?></span>
                                <input type="text" id="m-botcheck" name="botcheck_jawab" required inputmode="numeric" autocomplete="off" placeholder="Jawab angka" style="max-width:160px" aria-describedby="m-botcheck-help">
                            </div>
                            <?= field_help('Isi hasil penjumlahan untuk membuktikan kamu bukan bot. Contoh: 3 + 4 → isi <strong>7</strong>.', 'm-botcheck-help') ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Login</button>
                    </form>
                    <p class="auth-switch" style="margin-top:16px"><a href="<?= BASE_URL ?>/lupa_password.php">Lupa password?</a></p>
                </div>

                <div class="auth-pane" id="authPaneRegister" role="tabpanel" aria-labelledby="authTabRegister" data-auth-pane="register"<?= $is_register ? '' : ' hidden' ?>>
                    <div class="auth-header">
                        <span class="auth-icon"><?= icon('user-plus', 22) ?></span>
                        <h1>Buat Akun Baru</h1>
                        <p>Daftar untuk mulai menyampaikan aspirasi — gratis &amp; cepat.</p>
                    </div>
                    <!-- Form daftar: akun baru masuk status pending (harus di-approve admin).
                         Dikirim ke register.php. -->
                    <form method="POST" action="<?= BASE_URL ?>/register.php" class="form" id="authRegisterForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="next" value="/dashboard.php">
                        <div class="form-group">
                            <label for="m-rnis">NIS</label>
                            <input type="text" id="m-rnis" name="nis" required maxlength="20" inputmode="numeric" pattern="[0-9]{3,20}" placeholder="Contoh: 2024001" aria-describedby="m-rnis-help">
                            <?= field_help('Hanya angka, 3–20 digit. NIS ini dipakai sebagai username saat login.', 'm-rnis-help') ?>
                        </div>
                        <div class="form-group">
                            <label for="m-rnama">Nama Lengkap</label>
                            <input type="text" id="m-rnama" name="nama" required maxlength="100" placeholder="Nama sesuai data sekolah" aria-describedby="m-rnama-help">
                            <?= field_help('3–100 karakter, sesuai nama di data sekolah.', 'm-rnama-help') ?>
                        </div>
                        <div class="form-group">
                            <label for="m-remail">Email</label>
                            <input type="email" id="m-remail" name="email" required maxlength="100" placeholder="nama@email.com" aria-describedby="m-remail-help">
                            <?= field_help('Email aktif, maksimal 100 karakter. Dipakai untuk verifikasi akun.', 'm-remail-help') ?>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="m-rpassword">Password</label>
                                <?= password_field('m-rpassword', 'password', 'Min. 8 karakter, huruf+angka', 'required minlength="8" aria-describedby="m-rpassword-help"') ?>
                                <?= field_help('Minimal 8 karakter, wajib ada huruf dan angka.', 'm-rpassword-help') ?>
                            </div>
                            <div class="form-group">
                                <label for="m-rkonfirmasi">Konfirmasi</label>
                                <?= password_field('m-rkonfirmasi', 'konfirmasi', 'Ulangi password', 'required aria-describedby="m-rkonfirmasi-help"') ?>
                                <?= field_help('Ketik ulang password yang sama.', 'm-rkonfirmasi-help') ?>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
window.SAPA_BASE = <?= json_encode(BASE_URL) ?>;
/* ============================================================
   JS MODAL AUTH
   ------------------------------------------------------------
   Tugas script ini:
   1. Menyimpan elemen penting (modal, slider, panel, tab).
   2. Mengganti mode login <-> daftar (slider bergeser).
   3. Memuat soal verifikasi manusia dari api/botcheck.php.
   4. Mengunci fokus di dalam modal + inert latar belakang.
   5. Membuka/menutup modal dari tombol mana pun yang punya
      atribut data-auth-open / data-auth-close.
   ============================================================ */
(function () {
    // Elemen utama modal.
    var modal = document.getElementById('authModal');
    if (!modal) return;
    var box = modal.querySelector('.auth-modal-box');
    var slider = document.getElementById('authSlider');
    var panes = {
        login: modal.querySelector('[data-auth-pane="login"]'),
        register: modal.querySelector('[data-auth-pane="register"]')
    };
    var START = <?= json_encode($auth_awal !== '' ? $auth_awal : 'login') ?>;
    var current = 'login';
    var tabBar = modal.querySelector('.auth-tabs');
    var tabButtons = tabBar ? tabBar.querySelectorAll('.auth-tab') : [];
    var fokusSebelumnya = null;
    var latarInert = [];
    var nextInput = document.getElementById('authNext');
    var NEXT_DEFAULT = nextInput ? nextInput.value : '';

    // ?next=/halaman -> dipakai setelah login berhasil.
    try {
        var qp = new URLSearchParams(window.location.search);
        var qn = qp.get('next');
        if (qn) { NEXT_DEFAULT = qn; if (nextInput) nextInput.value = qn; }
    } catch (e) {}

    // Samakan status tab (aria-selected + urutan Tab) dengan mode aktif.
    function sinkronTab() {
        if (tabBar) tabBar.classList.toggle('is-register', current === 'register');
        Array.prototype.forEach.call(tabButtons, function (btn) {
            var aktif = btn.getAttribute('data-auth-switch') === current;
            btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
            btn.tabIndex = aktif ? 0 : -1;
        });
    }

    // Ambil soal verifikasi manusia terbaru dari server (tanpa reload).
    function muatBotcheck() {
        var chip = document.getElementById('authBotQuestion');
        if (!chip) return;
        fetch(window.SAPA_BASE + '/api/botcheck.php', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) { chip.textContent = d.tanya || '—'; })
            .catch(function () { /* biarkan soal dari server tetap tampil */ });
    }

    // Ganti panel: 'login' atau 'register'. Slider ikut bergeser.
    function setMode(mode) {
        current = mode === 'register' ? 'register' : 'login';
        slider.classList.toggle('is-register', current === 'register');
        panes.login.hidden = current !== 'login';
        panes.register.hidden = current !== 'register';
        var forms = modal.querySelector('.auth-slide-forms');
        if (forms) forms.scrollTop = 0;
        sinkronTab();
        if (current === 'login') muatBotcheck();
    }

    // Elemen latar dibuat inert supaya Tab tidak keluar dari modal.
    function kunciLatar(on) {
        var selektor = ['nav.navbar', 'main.main-content', 'footer.footer'];
        if (!on) {
            latarInert.forEach(function (el) { el.removeAttribute('inert'); });
            latarInert = [];
            return;
        }
        latarInert = [];
        selektor.forEach(function (s) {
            var el = document.querySelector(s);
            if (el && !el.hasAttribute('inert')) { el.setAttribute('inert', ''); latarInert.push(el); }
        });
    }

    function elemenFokusable() {
        var kandidat = box.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])');
        return Array.prototype.filter.call(kandidat, function (el) {
            return !el.closest('[hidden]') && el.offsetParent !== null;
        });
    }

    // Buka modal, simpan fokus asal, dan kunci latar belakang.
    function openAuthModal(mode) {
        if (modal.hidden) fokusSebelumnya = document.activeElement;
        modal.hidden = false;
        document.body.classList.add('auth-modal-open');
        kunciLatar(true);
        setMode(mode || 'login');
        if (box) { try { box.focus({ preventScroll: true }); } catch (e) { box.focus(); } }
    }
    // Tutup modal dan kembalikan fokus ke tombol yang tadi diklik.
    function closeAuthModal() {
        modal.hidden = true;
        document.body.classList.remove('auth-modal-open');
        kunciLatar(false);
        var balik = fokusSebelumnya;
        fokusSebelumnya = null;
        if (balik && document.contains(balik)) { try { balik.focus({ preventScroll: true }); } catch (e) {} }
    }
    window.openAuthModal  = openAuthModal;
    window.closeAuthModal = closeAuthModal;

    if (tabBar) {
        tabBar.addEventListener('keydown', function (e) {
            if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
            e.preventDefault();
            setMode(current === 'login' ? 'register' : 'login');
            var aktif = tabBar.querySelector('.auth-tab[aria-selected="true"]');
            if (aktif) aktif.focus();
        });
    }

    // Tab tidak boleh lari keluar modal.
    box.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab' || modal.hidden) return;
        var f = elemenFokusable();
        if (!f.length) return;
        var pertama = f[0], terakhir = f[f.length - 1];
        if (e.shiftKey && (document.activeElement === pertama || document.activeElement === box)) {
            e.preventDefault(); terakhir.focus();
        } else if (!e.shiftKey && document.activeElement === terakhir) {
            e.preventDefault(); pertama.focus();
        }
    });

    sinkronTab();

    // Halaman dibuka langsung dengan ?auth=... -> modal sudah tampil dari server.
    if (!modal.hidden) {
        kunciLatar(true);
        setMode(START);
        if (box) { try { box.focus({ preventScroll: true }); } catch (e) { box.focus(); } }
    }

    document.addEventListener('click', function (e) {
        var target = e.target;
        if (!target || !target.closest) return;
        var opener = target.closest('[data-auth-open]');
        if (opener) {
            e.preventDefault();
            // Tujuan setelah login: ambil ?next= dari link pembuka (kalau ada),
            // kalau tidak ada pakai default (mis. dari tombol CTA).
            var tujuan = NEXT_DEFAULT;
            var href = opener.getAttribute('href');
            if (href) {
                try { tujuan = new URL(href, window.location.origin).searchParams.get('next') || NEXT_DEFAULT; } catch (err) {}
            }
            if (nextInput) nextInput.value = tujuan;
            openAuthModal(opener.getAttribute('data-auth-open') || 'login');
            return;
        }
        if (target.closest('[data-auth-close]')) {
            e.preventDefault();
            closeAuthModal();
            return;
        }
        var sw = target.closest('[data-auth-switch]');
        if (sw) {
            e.preventDefault();
            setMode(sw.getAttribute('data-auth-switch'));
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closeAuthModal();
    });
})();

/* Field NIS di modal daftar hanya menerima angka.
   Huruf/simbol langsung dibuang, termasuk saat paste.
   Validasi utama tetap di register.php (server). */
(function () {
    var inputNis = document.getElementById('m-rnis');
    if (!inputNis) return;

    inputNis.addEventListener('input', function () {
        var angkaSaja = this.value.replace(/[^0-9]/g, '').slice(0, 20);
        if (this.value !== angkaSaja) this.value = angkaSaja;
    });
})();
</script>
<?php endif; ?>
