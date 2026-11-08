<?php
require __DIR__ . '/../config/koneksi.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Soal baru tiap kali modal dibuka / gagal login
$a = random_int(1, 9);
$b = random_int(2, 9);
$_SESSION['botcheck_login_jawab'] = (string)($a + $b);
$_SESSION['botcheck_login_tanya'] = "$a + $b = ?";
$_SESSION['botcheck_login_time'] = time();

echo json_encode(['tanya' => "$a + $b = ?"]);
