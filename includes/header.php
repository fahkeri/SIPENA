<?php
/* ============================================================
   FILE: includes/header.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Bagian atas semua halaman: <head>, CSS, latar dekoratif,
   navbar, menu sesuai role, notifikasi lonceng, avatar, dan
   penampil pesan flash (toast).

   CARA PAKAI
   Sebelum require file ini, halaman boleh mengisi:
   - $PAGE_TITLE  = judul tab browser
   - $ACTIVE_MENU = menu yang sedang aktif (home, dashboard, lapor, ...)

   VARIABEL PENTING
   $PAGE_TITLE   : judul halaman
   $ACTIVE_MENU  : penanda menu aktif untuk class "active"
   $auth_intent  : 'login'/'register' kalau modal auth harus langsung terbuka
   $nav_unread   : jumlah notifikasi belum dibaca
   $nav_notif    : 8 notifikasi terbaru untuk dropdown lonceng
   $msg          : pesan flash yang diubah menjadi toast oleh main.js
   ============================================================ */
$PAGE_TITLE  = $PAGE_TITLE  ?? 'Sarana Pengaduan SMKN 7 Batam';
$ACTIVE_MENU = $ACTIVE_MENU ?? '';

// ?auth=login|register -> modal auth dibuka langsung (dipakai redirect & bookmark).
$auth_intent = in_array($_GET['auth'] ?? '', ['login', 'register'], true) ? $_GET['auth'] : '';

// Data navbar untuk user yang login (lonceng + avatar).
$nav_unread = 0;
$nav_notif  = [];
if (sudah_login()) {
    $nav_unread = jumlah_notif_belum_dibaca($koneksi, (int)$_SESSION['user_id']);
    $nav_notif  = ambil_notifikasi($koneksi, (int)$_SESSION['user_id'], 8);
}
?>
<!-- ============================================================
     01. HEAD — meta, judul, tema awal, dan file CSS
     ============================================================ -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($PAGE_TITLE) ?> | SAPA SMKN 7 Batam</title>
    <meta name="description" content="SAPA - Saluran Aspirasi & Penyampaian Aduan SMKN 7 Batam. Sampaikan pengaduan, kritik & saran dengan tiket yang bisa dilacak.">
    <script>
    // Terapkan tema SEBELUM CSS dimuat (cegah kedip terang-gelap).
    // Nilai: 'light' | 'dark' | 'auto' (default: auto = ikut sistem).
    try {
        var _t = localStorage.getItem('sapa-theme') || 'auto';
        var _dark = (_t === 'dark') || (_t === 'auto' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        if (_dark) document.documentElement.setAttribute('data-theme', 'dark');
    } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/glass.css?v=<?= @filemtime(__DIR__ . '/../assets/css/glass.css') ?: 1 ?>">
    <noscript><style>
        .donut-seg { stroke-dasharray: var(--seg-len) var(--circ); }
        .bar-fill { width: var(--bar-w); }
        .chart-col-bar { height: var(--col-h); }
    </style></noscript>
</head>
<body<?= $auth_intent !== '' ? ' class="auth-modal-open"' : '' ?>>
<!-- Latar glassmorphism: gradasi hangat + pita cahaya. Murni dekoratif. -->
<div class="glass-bg" aria-hidden="true">
    <span class="gb-a"></span>
    <span class="gb-b"></span>
    <span class="gb-c"></span>
    <span class="gb-bubble gb-bubble-1"></span>
    <span class="gb-bubble gb-bubble-2"></span>
    <span class="gb-ribbon"></span>
    <span class="gb-ring-1"></span>
</div>
<!-- ============================================================
     04. NAVBAR — logo, menu sesuai role, tema, notifikasi, avatar
     ============================================================ -->
<nav class="navbar">
    <div class="scroll-progress" aria-hidden="true"><span id="scroll-progress-bar"></span></div>
    <div class="container nav-inner">
        <a href="<?= BASE_URL ?>/index.php" class="brand">
            <span class="brand-logo"><?= logo_smkn7('school', 34, 'brand-img') ?></span>
            <span class="brand-text">
                <strong>SAPA</strong>
                <small>SMKN 7 Batam</small>
            </span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="nav-menu" onclick="document.querySelector('.nav-menu').classList.toggle('open')"><?= icon('menu', 22) ?></button>
        <ul class="nav-menu" id="nav-menu">
            <?php /* Menu berbeda untuk tiap role. Tujuannya supaya tugas
                     yang paling sering dipakai langsung terlihat. */ ?>
            <?php if (sudah_login() && is_admin()): ?>
                <!-- Admin/Superadmin: menu diringkas, fitur staf masuk dropdown -->
                <li><a class="<?= in_array($ACTIVE_MENU, ['admin','pengguna','kategori'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/index.php">Panel Admin</a></li>
                <li class="dropdown">
                    <button type="button" class="nav-link-btn <?= in_array($ACTIVE_MENU, ['pengguna','kategori','publik'], true) ? 'active' : '' ?>" data-dropdown-btn="admin-nav" aria-haspopup="true">Admin <?= icon('chevron-down', 13) ?></button>
                    <div class="dropdown-menu" data-dropdown-menu="admin-nav">
                        <a href="<?= BASE_URL ?>/admin/pengguna.php" class="dropdown-item <?= $ACTIVE_MENU==='pengguna'?'is-active':'' ?>"><?= icon('users', 16) ?> Kelola Pengguna</a>
                        <a href="<?= BASE_URL ?>/admin/kategori.php" class="dropdown-item <?= $ACTIVE_MENU==='kategori'?'is-active':'' ?>"><?= icon('sliders', 16) ?> Kelola Kategori</a>
                        <a href="<?= BASE_URL ?>/riwayat_publik.php" class="dropdown-item <?= $ACTIVE_MENU==='publik'?'is-active':'' ?>"><?= icon('eye', 16) ?> Riwayat Laporan</a>
                        <?php if (is_superadmin()): ?>
                            <div class="dropdown-sep"></div>
                            <a href="<?= BASE_URL ?>/superadmin/index.php" class="dropdown-item <?= $ACTIVE_MENU==='superadmin'?'is-active':'' ?>"><?= icon('shield', 16) ?> Panel Superadmin</a>
                        <?php endif; ?>
                    </div>
                </li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php elseif (sudah_login() && is_validator()): /* Petugas Validasi */ ?>
                <li><a class="<?= $ACTIVE_MENU === 'validasi' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/validasi.php">Validasi Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'publik' ? 'active' : '' ?>" href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php elseif (sudah_login() && is_processor()): /* Petugas Proses */ ?>
                <li><a class="<?= $ACTIVE_MENU === 'proses' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/proses.php">Proses Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'publik' ? 'active' : '' ?>" href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php elseif (sudah_login()): /* Siswa */ ?>
                <!-- Siswa: dashboard → aksi utama → transparansi → bantuan -->
                <li><a class="<?= $ACTIVE_MENU === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/dashboard.php">Dashboard</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lapor' ? 'active' : '' ?>" href="<?= BASE_URL ?>/buat_laporan.php">Buat Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'publik' ? 'active' : '' ?>" href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php else: ?>
                <!-- Tamu: kenal → lacak → tanya → masuk -->
                <li><a class="<?= $ACTIVE_MENU === 'home' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'publik' ? 'active' : '' ?>" href="<?= BASE_URL ?>/riwayat_publik.php">Riwayat Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php endif; ?>

            <!-- Tombol ganti tema (semua pengunjung) -->
            <li>
                <button type="button" class="nav-icon-btn" onclick="toggleTheme()" title="Ganti terang / gelap" aria-label="Ganti tema terang atau gelap">
                    <span class="ic-light"><?= icon('moon', 19) ?></span>
                    <span class="ic-dark"><?= icon('sun', 19) ?></span>
                </button>
            </li>

            <?php if (sudah_login()): ?>
                <!-- Bell notifikasi -->
                <li class="dropdown">
                    <button type="button" class="nav-icon-btn" data-dropdown-btn="notif" aria-label="Notifikasi" aria-haspopup="true" title="Notifikasi">
                        <?= icon('bell', 19) ?>
                        <?php if ($nav_unread > 0): ?>
                            <span class="notif-badge" id="nav-notif-badge"><?= $nav_unread > 9 ? '9+' : (int)$nav_unread ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu notif-menu" data-dropdown-menu="notif">
                        <div class="dropdown-head">
                            <strong>Notifikasi</strong>
                            <?php if ($nav_unread > 0): ?>
                                <a href="<?= BASE_URL ?>/notifikasi.php?baca_semua=1" class="link">Tandai dibaca</a>
                            <?php endif; ?>
                        </div>
                        <?php if (!$nav_notif): ?>
                            <p class="meta dropdown-empty">Belum ada notifikasi. Kabar terbaru soal laporanmu muncul di sini.</p>
                        <?php else: ?>
                            <div class="notif-list-scroll">
                            <?php foreach ($nav_notif as $notif): ?>
                                <a href="<?= BASE_URL ?>/notifikasi.php?baca=<?= (int)$notif['id'] ?>" class="notif-item<?= $notif['dibaca'] ? '' : ' unread' ?>">
                                    <span class="notif-dot" aria-hidden="true"></span>
                                    <span class="notif-text">
                                        <strong><?= e($notif['judul']) ?></strong>
                                        <?php if ($notif['isi'] !== '' && $notif['isi'] !== null): ?>
                                            <small><?= e($notif['isi']) ?></small>
                                        <?php endif; ?>
                                        <small class="meta"><?= e(waktu_lalu($notif['dibuat'])) ?></small>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="dropdown-foot">
                            <a href="<?= BASE_URL ?>/notifikasi.php" class="btn btn-outline btn-sm btn-block">Lihat Semua</a>
                        </div>
                    </div>
                </li>
                <!-- Avatar profil + dropdown akun -->
                <li class="dropdown">
                    <button type="button" class="nav-avatar-btn" data-dropdown-btn="akun" aria-label="Menu akun" aria-haspopup="true" title="<?= e($_SESSION['nama'] ?? 'Akun saya') ?>">
                        <span class="nav-avatar"><?= e(avatar_huruf($_SESSION['nama'] ?? '')) ?></span>
                        <span class="nav-nama"><?= e($_SESSION['nama'] ?? 'User') ?></span>
                        <?= icon('chevron-down', 15) ?>
                    </button>
                    <div class="dropdown-menu user-menu" data-dropdown-menu="akun">
                        <div class="dropdown-head user-head">
                            <span class="nav-avatar big"><?= e(avatar_huruf($_SESSION['nama'] ?? '')) ?></span>
                            <div class="user-head-text">
                                <strong><?= e($_SESSION['nama'] ?? 'User') ?></strong>
                                <small class="meta">NIS <?= e($_SESSION['nis'] ?? '-') ?> · <?= e(label_role(role_saat_ini())) ?></small>
                            </div>
                        </div>
                        <a href="<?= BASE_URL ?>/profil.php" class="dropdown-item"><?= icon('user', 17) ?> Profil Saya</a>
                        <a href="<?= BASE_URL ?>/tentang.php" class="dropdown-item"><?= icon('users', 17) ?> Tentang Kami</a>
                        <?php if (is_admin()): ?>
                            <a href="<?= BASE_URL ?>/admin/index.php" class="dropdown-item"><?= icon('grid', 17) ?> Panel Admin</a>
                            <?php if (is_superadmin()): ?>
                                <a href="<?= BASE_URL ?>/superadmin/index.php" class="dropdown-item"><?= icon('shield', 17) ?> Panel Superadmin</a>
                            <?php endif; ?>
                        <?php elseif (is_validator()): ?>
                            <a href="<?= BASE_URL ?>/admin/validasi.php" class="dropdown-item"><?= icon('check-circle', 17) ?> Validasi Laporan</a>
                        <?php elseif (is_processor()): ?>
                            <a href="<?= BASE_URL ?>/admin/proses.php" class="dropdown-item"><?= icon('tool', 17) ?> Proses Laporan</a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/dashboard.php" class="dropdown-item"><?= icon('grid', 17) ?> Dashboard</a>
                            <a href="<?= BASE_URL ?>/riwayat_publik.php" class="dropdown-item"><?= icon('eye', 17) ?> Riwayat Laporan</a>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/notifikasi.php" class="dropdown-item">
                            <?= icon('bell', 17) ?> Notifikasi Saya
                            <?php if ($nav_unread > 0): ?><span class="mini-badge"><?= $nav_unread > 9 ? '9+' : (int)$nav_unread ?></span><?php endif; ?>
                        </a>
                        <a href="<?= BASE_URL ?>/pengaturan.php" class="dropdown-item"><?= icon('settings', 17) ?> Pengaturan</a>
                        <div class="dropdown-sep"></div>
                        <a href="<?= BASE_URL ?>/logout.php" class="dropdown-item danger"><?= icon('log-out', 17) ?> Keluar</a>
                    </div>
                </li>
            <?php else: ?>
                <li><a class="btn btn-outline btn-sm" href="<?= e(url_auth('login', '/dashboard.php')) ?>" data-auth-open="login">Login</a></li>
                <li><a class="btn btn-primary btn-sm" href="<?= e(url_auth('register', '/dashboard.php')) ?>" data-auth-open="register">Daftar</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
<main class="container main-content">
    <!-- ============================================================
         05. FLASH MESSAGE — pesan sekali tampil dari session.
         main.js mengubahnya menjadi toast (bukan alert browser).
         ============================================================ -->
    <?php if ($msg = get_flash('success')): ?>
        <script>document.addEventListener('DOMContentLoaded',function(){showToast(<?= json_encode($msg) ?>,'success');});</script>
    <?php endif; ?>
    <?php if ($msg = get_flash('error')): ?>
        <script>document.addEventListener('DOMContentLoaded',function(){showToast(<?= json_encode($msg) ?>,'error');});</script>
    <?php endif; ?>
