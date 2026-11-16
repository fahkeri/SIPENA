<?php if (!sudah_login()): ?>
<!-- ============ MODAL LOGIN / DAFTAR (sliding) ============ -->
<div class="auth-modal" id="authModal" hidden>
    <div class="auth-modal-backdrop" data-auth-close></div>
    <div class="auth-modal-box" role="dialog" aria-modal="true" aria-label="Login atau daftar SAPA">
        <button type="button" class="auth-modal-close" data-auth-close aria-label="Tutup">&times;</button>
        <div class="auth-slider" id="authSlider">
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
                <div class="auth-tabs" role="tablist" aria-label="Masuk atau daftar" id="authTabs">
                    <button type="button" class="auth-tab" id="authTabLogin" role="tab" aria-selected="true" aria-controls="authPaneLogin" data-auth-switch="login">Masuk</button>
                    <button type="button" class="auth-tab" id="authTabRegister" role="tab" aria-selected="false" aria-controls="authPaneRegister" tabindex="-1" data-auth-switch="register">Daftar</button>
                </div>

                <div class="auth-pane" id="authPaneLogin" role="tabpanel" aria-labelledby="authTabLogin" data-auth-pane="login">
                    <div class="auth-header">
                        <span class="auth-icon"><?= icon('lock', 22) ?></span>
                        <h1>Masuk ke SAPA</h1>
                        <p>Login dengan NIS dan password untuk melanjutkan.</p>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/login.php" class="form" id="authLoginForm" autocomplete="on">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_modal" value="1">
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
                                <span class="chip" id="authBotQuestion" style="font-family:monospace;font-size:1rem;white-space:nowrap">memuat…</span>
                                <input type="text" id="m-botcheck" name="botcheck_jawab" required inputmode="numeric" autocomplete="off" placeholder="Jawab angka" style="max-width:160px" aria-describedby="m-botcheck-help">
                            </div>
                            <?= field_help('Isi hasil penjumlahan untuk membuktikan kamu bukan bot. Contoh: 3 + 4 → isi <strong>7</strong>.', 'm-botcheck-help') ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Login</button>
                    </form>
                    <p class="auth-switch" style="margin-top:16px"><a href="<?= BASE_URL ?>/lupa_password.php">Lupa password?</a></p>
                </div>

                <div class="auth-pane" id="authPaneRegister" role="tabpanel" aria-labelledby="authTabRegister" data-auth-pane="register" hidden>
                    <div class="auth-header">
                        <span class="auth-icon"><?= icon('user-plus', 22) ?></span>
                        <h1>Buat Akun Baru</h1>
                        <p>Daftar untuk mulai menyampaikan aspirasi — gratis &amp; cepat.</p>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/register.php" class="form" id="authRegisterForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_modal" value="1">
                        <div class="form-group">
                            <label for="m-rnis">NIS</label>
                            <input type="text" id="m-rnis" name="nis" required maxlength="20" pattern="[A-Za-z0-9]{3,20}" placeholder="Contoh: 2024001" aria-describedby="m-rnis-help">
                            <?= field_help('3–20 karakter, hanya huruf dan angka tanpa spasi.', 'm-rnis-help') ?>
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
(function () {
    var modal = document.getElementById('authModal');
    if (!modal) return;
    var slider = document.getElementById('authSlider');
    var panes = {
        login: modal.querySelector('[data-auth-pane="login"]'),
        register: modal.querySelector('[data-auth-pane="register"]')
    };
    var current = 'login';
    var tabBar = modal.querySelector('.auth-tabs');
    var tabButtons = tabBar ? tabBar.querySelectorAll('.auth-tab') : [];

    function sinkronTab() {
        if (tabBar) tabBar.classList.toggle('is-register', current === 'register');
        Array.prototype.forEach.call(tabButtons, function (btn) {
            var aktif = btn.getAttribute('data-auth-switch') === current;
            btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
            btn.tabIndex = aktif ? 0 : -1;
        });
    }

    function muatBotcheck() {
        var chip = document.getElementById('authBotQuestion');
        if (!chip) return;
        chip.textContent = 'memuat…';
        fetch(window.SAPA_BASE + '/api/botcheck.php', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) { chip.textContent = d.tanya || '—'; })
            .catch(function () { chip.textContent = 'gagal memuat'; });
    }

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

    window.openAuthModal = function (mode) {
        modal.hidden = false;
        document.body.classList.add('auth-modal-open');
        setMode(mode || 'login');
    };
    window.closeAuthModal = function () {
        modal.hidden = true;
        document.body.classList.remove('auth-modal-open');
    };

    if (tabBar) {
        tabBar.addEventListener('keydown', function (e) {
            if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
            e.preventDefault();
            setMode(current === 'login' ? 'register' : 'login');
            var aktif = tabBar.querySelector('.auth-tab[aria-selected="true"]');
            if (aktif) aktif.focus();
        });
    }
    sinkronTab();

    document.addEventListener('click', function (e) {
        var opener = e.target.closest ? e.target.closest('[data-auth-open]') : null;
        if (opener) {
            e.preventDefault();
            openAuthModal(opener.getAttribute('data-auth-open') || 'login');
            return;
        }
        if (e.target.closest && e.target.closest('[data-auth-close]')) {
            e.preventDefault();
            closeAuthModal();
            return;
        }
        var sw = e.target.closest ? e.target.closest('[data-auth-switch]') : null;
        if (sw) {
            e.preventDefault();
            setMode(sw.getAttribute('data-auth-switch'));
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closeAuthModal();
    });

    // Buka otomatis dari ?auth=login / ?auth=register (setelah error modal)
    try {
        var p = new URLSearchParams(window.location.search);
        var n = p.get('next');
        var nextInput = document.getElementById('authNext');
        if (n && nextInput) nextInput.value = n;
        if (p.get('auth')) openAuthModal(p.get('auth'));
    } catch (e) {}
})();
</script>
<?php endif; ?>
