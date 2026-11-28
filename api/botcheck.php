<?php
/* ============================================================
   FILE: api/botcheck.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Memberi soal verifikasi manusia (penjumlahan) untuk modal
   login. Jawabannya disimpan di session, jadi tidak bisa
   dibaca lewat jaringan.

   DIPANGGIL OLEH
   includes/auth_modal.php lewat fetch() saat modal dibuka.

   BALASAN
   JSON: { "tanya": "3 + 4 = ?" }
   ============================================================ */
require __DIR__ . '/../config/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

// Hanya menerima GET (minta soal baru).
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Soal baru tiap kali modal dibuka / gagal login.
$angka1 = random_int(1, 9);
$angka2 = random_int(2, 9);
$_SESSION['botcheck_login_jawab'] = (string)($angka1 + $angka2);
$_SESSION['botcheck_login_tanya'] = "$angka1 + $angka2 = ?";
$_SESSION['botcheck_login_time'] = time();

echo json_encode(['tanya' => "$angka1 + $angka2 = ?"]);
