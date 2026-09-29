<?php
// Header bersama. Set $PAGE_TITLE dan $ACTIVE_MENU sebelum include file ini.
$PAGE_TITLE  = $PAGE_TITLE  ?? 'Sarana Pengaduan SMKN 7 Batam';
$ACTIVE_MENU = $ACTIVE_MENU ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($PAGE_TITLE) ?> | SIPENA SMKN 7 Batam</title>
    <meta name="description" content="SIPENA - Sistem Pengaduan & Aspirasi SMKN 7 Batam. Sampaikan kritik, saran & pengaduan dengan tiket yang bisa dilacak.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container nav-inner">
        <a href="<?= BASE_URL ?>/index.php" class="brand">
            <span class="brand-logo"><?= logo_smkn7('school', 34, 'brand-img') ?></span>
            <span class="brand-text">
                <strong>SIPENA</strong>
                <small>SMKN 7 Batam</small>
            </span>
        </a>
        <button class="nav-toggle" onclick="document.querySelector('.nav-menu').classList.toggle('open')"><?= icon('menu', 22) ?></button>
        <ul class="nav-menu">
            <?php if (sudah_login() && ($_SESSION['role'] ?? '') === 'admin'): ?>
                <!-- Admin: kerja utama dulu, info umum belakangan -->
                <li><a class="<?= $ACTIVE_MENU === 'admin' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/index.php">Panel Admin</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'kategori' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/kategori.php">Kelola Kategori</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php elseif (sudah_login()): ?>
                <!-- Siswa: ringkasan → aksi utama → arsip → bantuan -->
                <li><a class="<?= $ACTIVE_MENU === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/dashboard.php">Dashboard</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lapor' ? 'active' : '' ?>" href="<?= BASE_URL ?>/buat_laporan.php">Buat Laporan</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'riwayat' ? 'active' : '' ?>" href="<?= BASE_URL ?>/riwayat.php">Riwayat</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php else: ?>
                <!-- Tamu: kenal → lacak → tanya → masuk -->
                <li><a class="<?= $ACTIVE_MENU === 'home' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'lacak' ? 'active' : '' ?>" href="<?= BASE_URL ?>/lacak.php">Lacak Tiket</a></li>
                <li><a class="<?= $ACTIVE_MENU === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/faq.php">FAQ</a></li>
            <?php endif; ?>
            <?php if (sudah_login()): ?>
                <li class="nav-user">
                    <a href="<?= BASE_URL ?>/profil.php"><?= icon('user', 15) ?> <?= e($_SESSION['nama'] ?? 'User') ?></a>
                </li>
                <li><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a></li>
            <?php else: ?>
                <li><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/login.php">Login</a></li>
                <li><a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register.php">Daftar</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
<main class="container main-content">
    <?php if ($msg = get_flash('success')): ?>
        <div class="alert alert-success"><?= icon('check-circle') ?> <?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = get_flash('error')): ?>
        <div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($msg) ?></div>
    <?php endif; ?>
