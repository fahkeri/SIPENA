<?php
// ------------------------------------------------------------
// Layout halaman login & daftar (satu slider, dua panel).
// Dipakai oleh login.php dan register.php.
// Variabel:
//   $auth_mode      : 'login' | 'register' (panel aktif saat load)
//   $login_error    : pesan error login (string)
//   $register_error : pesan error daftar (string)
//   $login_next     : tujuan setelah login (opsional)
// ------------------------------------------------------------
$auth_mode      = (($auth_mode ?? 'login') === 'register') ? 'register' : 'login';
$login_error    = $login_error ?? '';
$register_error = $register_error ?? '';
$login_next     = $login_next ?? '';
?>
<div class="auth-wrapper">
    <div class="auth-split<?= $auth_mode === 'register' ? ' is-register' : '' ?>" id="authSplit" data-auth-mode="<?= e($auth_mode) ?>">

        <?php require __DIR__ . '/auth_brand.php'; ?>

        <section class="auth-form-side">
            <div class="auth-card">
                <nav class="auth-tabs" aria-label="Masuk atau daftar">
                    <a href="<?= BASE_URL ?>/login.php" class="auth-tab" data-auth-mode="login"<?= $auth_mode === 'login' ? ' aria-current="page"' : '' ?>>Masuk</a>
                    <a href="<?= BASE_URL ?>/register.php" class="auth-tab" data-auth-mode="register"<?= $auth_mode === 'register' ? ' aria-current="page"' : '' ?>>Daftar</a>
                </nav>

                <!-- Panel: Masuk -->
                <div class="auth-pane" data-auth-pane="login"<?= $auth_mode === 'register' ? ' hidden' : '' ?>>
                    <div class="auth-header">
                        <span class="auth-icon"><?= icon('lock', 24) ?></span>
                        <h1>Masuk ke SAPA</h1>
                        <p>Login dengan NIS dan password untuk melanjutkan.</p>
                    </div>

                    <?php if ($login_error !== ''): ?>
                        <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($login_error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="<?= BASE_URL ?>/login.php" class="form" autocomplete="on">
                        <?= csrf_field() ?>
                        <input type="hidden" name="next" value="<?= e($login_next) ?>">
                        <div class="form-group">
                            <label for="l-nis">NIS / Username</label>
                            <input type="text" id="l-nis" name="nis" required<?= $auth_mode === 'login' ? ' autofocus' : '' ?>
                                   aria-describedby="l-nis-help"
                                   placeholder="Masukkan NIS Anda" value="<?= e($auth_mode === 'login' ? ($_POST['nis'] ?? '') : '') ?>" autocomplete="username">
                            <?= field_help('NIS yang terdaftar di SAPA, contoh <strong>2024001</strong>.', 'l-nis-help') ?>
                        </div>
                        <div class="form-group">
                            <label for="l-password">Password</label>
                            <?= password_field('l-password', 'password', 'Masukkan password', 'required autocomplete="current-password" aria-describedby="l-password-help"') ?>
                            <?= field_help('Minimal 8 karakter. Huruf besar dan kecil dibedakan.', 'l-password-help') ?>
                        </div>

                        <div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true">
                            <label for="l-website-url">Jangan diisi</label>
                            <input type="text" id="l-website-url" name="website_url" autocomplete="off" tabindex="-1" value="<?= e($auth_mode === 'login' ? ($_POST['website_url'] ?? '') : '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="l-botcheck">Verifikasi manusia <span style="color:var(--danger)">*</span></label>
                            <div style="display:flex;gap:10px;align-items:center">
                                <span class="chip" style="font-family:monospace;font-size:1rem;white-space:nowrap"><?= e($_SESSION['botcheck_login_tanya'] ?? '') ?></span>
                                <input type="text" id="l-botcheck" name="botcheck_jawab" required inputmode="numeric" autocomplete="off"
                                       aria-describedby="l-botcheck-help"
                                       placeholder="Jawab angka" value="<?= e($auth_mode === 'login' ? ($_POST['botcheck_jawab'] ?? '') : '') ?>" style="max-width:160px">
                            </div>
                            <?= field_help('Isi hasil penjumlahan untuk membuktikan kamu bukan bot. Contoh: 3 + 4 → isi <strong>7</strong>.', 'l-botcheck-help') ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block" id="btn-login">Login</button>
                    </form>

                    <p class="auth-switch" style="margin-top:16px"><a href="<?= BASE_URL ?>/lupa_password.php">Lupa password?</a></p>
                </div>

                <!-- Panel: Daftar -->
                <div class="auth-pane" data-auth-pane="register"<?= $auth_mode === 'login' ? ' hidden' : '' ?>>
                    <div class="auth-header">
                        <span class="auth-icon"><?= icon('user-plus', 24) ?></span>
                        <h1>Buat Akun Baru</h1>
                        <p>Daftar untuk mulai menyampaikan aspirasi — gratis &amp; cepat.</p>
                    </div>

                    <?php if ($register_error !== ''): ?>
                        <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($register_error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="<?= BASE_URL ?>/register.php" class="form" id="form-register">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="nis">NIS (Nomor Induk Siswa)</label>
                            <input type="text" id="nis" name="nis" required maxlength="20" pattern="[A-Za-z0-9]{3,20}"
                                   title="3-20 karakter huruf/angka tanpa spasi" placeholder="Contoh: 2024001"<?= $auth_mode === 'register' ? ' autofocus' : '' ?>
                                   aria-describedby="nis-help"
                                   value="<?= e($auth_mode === 'register' ? ($_POST['nis'] ?? '') : '') ?>">
                            <?= field_help('3–20 karakter, hanya huruf dan angka tanpa spasi.', 'nis-help') ?>
                        </div>
                        <div class="form-group">
                            <label for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" required maxlength="100"
                                   aria-describedby="nama-help"
                                   placeholder="Nama sesuai data sekolah" value="<?= e($auth_mode === 'register' ? ($_POST['nama'] ?? '') : '') ?>">
                            <?= field_help('3–100 karakter, sesuai nama di data sekolah.', 'nama-help') ?>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required maxlength="100"
                                   aria-describedby="email-help"
                                   placeholder="nama@email.com" value="<?= e($auth_mode === 'register' ? ($_POST['email'] ?? '') : '') ?>">
                            <?= field_help('Email aktif, maksimal 100 karakter. Dipakai untuk verifikasi akun.', 'email-help') ?>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">Password <small id="pw-strength" class="meta"></small></label>
                                <?= password_field('password', 'password', 'Min. 8 karakter, huruf+angka', 'required minlength="8" aria-describedby="password-help"') ?>
                                <?= field_help('Minimal 8 karakter, wajib ada huruf dan angka.', 'password-help') ?>
                            </div>
                            <div class="form-group">
                                <label for="konfirmasi">Konfirmasi Password</label>
                                <?= password_field('konfirmasi', 'konfirmasi', 'Ulangi password', 'required aria-describedby="konfirmasi-help"') ?>
                                <?= field_help('Ketik ulang password yang sama.', 'konfirmasi-help') ?>
                            </div>
                        </div>
                        <div id="pw-bar" class="pw-bar" aria-hidden="true"><span></span></div>
                        <button type="submit" class="btn btn-primary btn-block" id="btn-daftar">Daftar Sekarang</button>
                    </form>
                </div>
            </div>
        </section>

    </div>
</div>

<script>
(function () {
    var split = document.getElementById('authSplit');
    if (!split) return;
    var panes = {
        login: split.querySelector('[data-auth-pane="login"]'),
        register: split.querySelector('[data-auth-pane="register"]')
    };
    var tabs = split.querySelectorAll('.auth-tabs .auth-tab');
    var base = <?= json_encode(BASE_URL) ?>;

    function urlUntuk(mode) {
        return base + (mode === 'register' ? '/register.php' : '/login.php');
    }

    function terapkan(mode, dorong) {
        mode = mode === 'register' ? 'register' : 'login';
        split.classList.toggle('is-register', mode === 'register');
        split.setAttribute('data-auth-mode', mode);
        panes.login.hidden = mode !== 'login';
        panes.register.hidden = mode !== 'register';
        document.title = (mode === 'register' ? 'Daftar Akun' : 'Login') + ' | SAPA SMKN 7 Batam';
        Array.prototype.forEach.call(tabs, function (a) {
            if (a.getAttribute('data-auth-mode') === mode) a.setAttribute('aria-current', 'page');
            else a.removeAttribute('aria-current');
        });
        if (dorong && window.history && history.pushState && window.location.pathname !== urlUntuk(mode)) {
            history.pushState({ auth: mode }, '', urlUntuk(mode));
        }
    }

    Array.prototype.forEach.call(tabs, function (a) {
        a.addEventListener('click', function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            if (a.target && a.target !== '_self') return;
            e.preventDefault();
            var mode = a.getAttribute('data-auth-mode');
            terapkan(mode, true);
            var fokus = panes[mode].querySelector('input:not([type="hidden"])');
            if (fokus) fokus.focus();
        });
    });

    window.addEventListener('popstate', function () {
        terapkan(/register\.php$/.test(window.location.pathname) ? 'register' : 'login', false);
    });
})();
</script>
