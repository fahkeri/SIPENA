<?php
/* ============================================================
   FILE: config/koneksi.php
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Ini "pusat" aplikasi. Semua halaman meng-require file ini
   pertama kali. Isinya:
   - menyalakan session yang aman,
   - menghubungkan PHP ke database MySQL,
   - menyediakan fungsi bantu yang dipakai banyak halaman.

   PETA ISI FILE
   01. Session & koneksi database ......... baris paling atas
   02. CSRF (token anti form palsu) ....... csrf_token(), csrf_field()
   03. Keamanan output (anti-XSS) ......... e(), waktu_lalu()
   04. Autentikasi & hak akses ............ wajib_login(), is_admin(), dll.
   05. Flash message ...................... set_flash(), get_flash()
   06. Badge status/jenis/anonim .......... badge_status(), dll.
   07. Progress & waktu tahap laporan ..... progress_status_html()
   08. Nomor tiket ........................ generate_no_tiket()
   09. Ikon SVG ........................... icon()
   10. Helper form ........................ password_field(), field_help()
   11. Logo sekolah ....................... logo_smkn7()
   12. Notifikasi dalam aplikasi .......... kirim_notifikasi(), dll.
   13. Alur proses laporan ................ catat_alur(), ambil_alur()
   14. Upload foto bukti .................. simpan_foto_bukti()
   15. Ikon kategori ...................... kategori_icon()

   KONVENSI VARIABEL YANG SERING MUNCUL
   $koneksi  = koneksi MySQL (objek mysqli)
   $stmt/$s  = prepared statement (query yang aman dari SQL injection)
   $res      = hasil query (result set)
   $row/$r   = satu baris hasil query (array asosiatif)
   $id       = primary key / id data yang diproses
   $html     = potongan HTML yang nanti di-echo
   $tipe     = jenis aksi/notifikasi (mis. success, error, validasi)
   ============================================================ */

// ============================================================
// 01. ZONA WAKTU, SESSION & KONEKSI DATABASE
// ============================================================

// Semua tanggal & jam di aplikasi memakai WIB.
// Tanpa baris ini, server hosting (yang biasanya UTC) bisa
// menampilkan jam yang beda 7 jam dari jam sekolah.
date_default_timezone_set('Asia/Jakarta');

// --- Session hardening: cookie session tidak bisa dibaca JavaScript,
//     tidak dikirim dari situs lain, dan memakai HTTPS kalau tersedia. ---
if (session_status() === PHP_SESSION_NONE) {
    $pakai_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,          // cookie hilang saat browser ditutup
        'path'     => '/',        // berlaku untuk seluruh situs
        'secure'   => $pakai_https, // hanya lewat HTTPS kalau ada
        'httponly' => true,       // tidak bisa dibaca JavaScript
        'samesite' => 'Lax'       // batasi cookie dari situs lain
    ]);
    session_start();
}
// Regenerasi periodik cegah session fixation
if (!isset($_SESSION['last_regen'])) $_SESSION['last_regen'] = time();
if (time() - $_SESSION['last_regen'] > 1800) { session_regenerate_id(true); $_SESSION['last_regen'] = time(); }

// ============================================================
// PENGATURAN DATABASE & ALAMAT WEBSITE
// ------------------------------------------------------------
// File ini OTOMATIS mendeteksi dua tempat:
//   1. LOKAL (XAMPP)  -> dibuka lewat localhost / 127.0.0.1
//   2. HOSTING        -> dibuka lewat domain (mis. sapa.freepage.cc)
// Jadi file yang sama bisa dipakai di dua tempat tanpa diedit bolak-balik.
//
// SAAT PERTAMA KALI HOSTING:
// isi 4 nilai di bagian "DATA HOSTING" di bawah. Datanya ada di
// vPanel InfinityFree > menu "MySQL Databases".
// ============================================================

$nama_host = $_SERVER['HTTP_HOST'] ?? '';
$di_lokal  = ($nama_host === ''
    || $nama_host === 'localhost'
    || $nama_host === '127.0.0.1'
    || str_starts_with($nama_host, 'localhost:')
    || str_starts_with($nama_host, '127.0.0.1:'));

if ($di_lokal) {
    // ---------- DATA LOKAL (XAMPP) ----------
    $DB_HOST = 'localhost';              // server MySQL XAMPP
    $DB_USER = 'root';                   // user MySQL XAMPP
    $DB_PASS = '';                       // password MySQL XAMPP (default kosong)
    $DB_NAME = 'db_pengaduan_smkn7';     // nama database SAPA
    $BASE_URL_WEB = '/BELAJARPHP-Fahkri/pengaduan-saran'; // alamat folder di htdocs
} else {
    // ---------- DATA HOSTING (ISI DI SINI) ----------
    $DB_HOST = 'sqlXXX.infinityfree.com';    // contoh: sql123.infinityfree.com
    $DB_USER = 'if0_XXXXXXXX';               // contoh: if0_37123456
    $DB_PASS = 'PASSWORD_VPANEL_DI_SINI';    // password akun InfinityFree
    $DB_NAME = 'if0_XXXXXXXX_sapa';          // nama database yang kamu buat
    $BASE_URL_WEB = '';                      // domain root -> alamat kosong
}

// Sambungkan ke MySQL. Ditangani dua kemungkinan: PHP lama (connect_error)
// dan PHP 8.1+ yang melempar exception saat koneksi gagal.
//
// Dua hal di bawah ini penting untuk hosting:
// 1. mysqli_report(OFF) -> sejak PHP 8.1, MySQL error otomatis dilempar
//    sebagai exception. Banyak kode SAPA memakai pola lama
//    "if ($stmt->execute()) ... else ..." dan "errno === 1062".
//    Mode OFF membuat pola itu tetap berjalan seperti seharusnya.
// 2. tanda @ -> pesan warning bawaan PHP (mis. "getaddrinfo ... failed")
//    tidak ikut tercetak di halaman. Pesan aslinya tetap kita ambil
//    lewat connect_error / exception di bawah.
mysqli_report(MYSQLI_REPORT_OFF);
$error_db = '';
$koneksi  = null;
try {
    $koneksi = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    if ($koneksi->connect_error) $error_db = $koneksi->connect_error;
} catch (mysqli_sql_exception $e) {
    $koneksi = null;
    $error_db = $e->getMessage();
}

if ($error_db !== '') {
    if ($di_lokal) {
        // Di laptop: tampilkan detail supaya gampang diperbaiki.
        die('Koneksi database gagal: ' . $error_db
            . '<br><br>Pastikan MySQL XAMPP sudah aktif dan database sudah di-import.');
    }
    // Di hosting: jangan bocorkan info server ke pengunjung.
    error_log('SAPA: koneksi database gagal - ' . $error_db);
    http_response_code(500);
    die('Website sedang tidak bisa terhubung ke database. Hubungi admin sekolah.');
}

$koneksi->set_charset('utf8mb4'); // dukung huruf/emoji Indonesia dengan benar

// Samakan zona waktu MySQL dengan PHP (WIB) supaya jam laporan akurat.
$koneksi->query("SET time_zone = '+07:00'");

// URL dasar website. Dipakai untuk semua link & aset.
// Lokal  : /BELAJARPHP-Fahkri/pengaduan-saran
// Hosting: kosong (''), karena website ada di domain root.
define('BASE_URL', $BASE_URL_WEB);

// ============================================================
// 02. CSRF — mencegah form palsu dari situs lain
// ============================================================

// Buat/ambil token acak yang disimpan di session.
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

// Cetak input hidden untuk ditempel di dalam <form>.
// Semua form POST WAJIB memakai ini.
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Bandingkan token kiriman dengan token session (hash_equals = aman dari timing attack).
function csrf_verify($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

// Dipanggil di awal proses POST. Kalau token salah, hentikan request.
function csrf_check_or_die() {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        http_response_code(419);
        die('CSRF token tidak valid. Silakan refresh halaman.');
    }
}

// Pindah halaman dengan BASE_URL otomatis.
function redirect($path) { header('Location: ' . BASE_URL . $path); exit; }

// ============================================================
// 03. KEAMANAN OUTPUT & WAKTU
// ============================================================

// e() = escape. WAJIB dipakai saat menampilkan data dari user/database
// ke HTML. Mengubah < > & " ' menjadi entitas supaya tidak jadi kode HTML.
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// Ubah timestamp database menjadi teks singkat: "2 jam lalu", "3 hari lalu".
function waktu_lalu($datetime) {
    $waktu_data = strtotime($datetime);
    $selisih = time() - $waktu_data;

    if ($selisih < 60) return 'baru saja';
    if ($selisih < 3600) return floor($selisih / 60) . ' menit lalu';
    if ($selisih < 86400) return floor($selisih / 3600) . ' jam lalu';
    if ($selisih < 2592000) return floor($selisih / 86400) . ' hari lalu';
    return date('d M Y', $waktu_data);
}

// ============================================================
// 04. AUTENTIKASI & HAK AKSES
// ============================================================

// Apakah pengguna sudah login? (session user_id ada)
function sudah_login() {
    return isset($_SESSION['user_id']);
}
// Tutup sesi banned yang masih nempel di cookie (dipanggil di login page sebelum tampil form)
function tendang_jika_dibanned() {
    if (!sudah_login()) return;
    global $koneksi;
    $info = detail_ban($koneksi, (int)$_SESSION['user_id']);
    if ($info && akun_dibanned($info)) {
        $reason = $info['banned_reason'] ? ' — alasan: ' . $info['banned_reason'] : '';
        session_unset();
        session_destroy();
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash_error'] = 'Akun kamu dibanned oleh admin' . $reason . '.';
    }
}

// ------------------------------------------------------------
// Login & daftar kini lewat MODAL (halaman berdiri sendiri sudah dihapus).
// Helper di bawah menyusun URL agar modal terbuka otomatis.
// ------------------------------------------------------------
// Pastikan tujuan redirect hanya path internal (mis. /dashboard.php).
// Mencegah open redirect ke situs lain lewat ?next=https://jahat...
function tujuan_aman($next) {
    $next = trim((string)$next);
    if ($next === '' || $next[0] !== '/') return '';
    if (str_starts_with($next, '//')) return ''; // //situs-lain = alamat luar
    if (!preg_match('~^/[A-Za-z0-9_\-./?=&%]*$~', $next)) return '';
    return $next;
}

// Susun URL untuk membuka modal login/daftar di index.php.
function url_auth($mode, $next = '') {
    $mode = $mode === 'register' ? 'register' : 'login';
    $next = tujuan_aman($next);
    return BASE_URL . '/index.php?auth=' . $mode . ($next !== '' ? '&next=' . rawurlencode($next) : '');
}

// Path halaman saat ini (relatif BASE_URL) supaya bisa kembali setelah login.
function path_sekarang() {
    $uri = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (BASE_URL !== '' && str_starts_with($uri, BASE_URL)) {
        $uri = substr($uri, strlen(BASE_URL));
    }
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    if ($qs !== '' && !str_contains($qs, 'auth=')) $uri .= '?' . $qs;
    return tujuan_aman($uri);
}

function wajib_login() {
    if (!sudah_login()) {
        $_SESSION['flash_error'] = 'Silakan login terlebih dahulu untuk mengakses halaman ini.';
        header('Location: ' . url_auth('login', path_sekarang()));
        exit;
    }
}

// Cek ban status dari DB (dipanggil tiap ganti session atau halaman sensitif)
function akun_dibanned($row) {
    return ($row['status_ban'] ?? 'aktif') === 'banned';
}
function detail_ban($koneksi, $user_id) {
    $s = $koneksi->prepare('SELECT status_ban, banned_at, banned_reason FROM users WHERE id=? LIMIT 1');
    $s->bind_param('i', $user_id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    return $r;
}
// Jika user lagi login tapi barusan di-ban: paksa logout + pesan jelas
function wajib_tidak_dibanned() {
    if (!sudah_login()) return;
    global $koneksi;
    $info = detail_ban($koneksi, (int)$_SESSION['user_id']);
    if ($info && akun_dibanned($info)) {
        session_unset();
        session_destroy();
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash_error'] = 'Akun kamu di-ban oleh admin'
            . ($info['banned_reason'] ? ' — alasan: ' . $info['banned_reason'] : '')
            . '. Hubungi admin untuk bantuan.';
        header('Location: ' . url_auth('login'));
        exit;
    }
}

function akun_pending($row) {
    return ($row['status_akun'] ?? 'approved') === 'pending';
}
function detail_status_akun($koneksi, $user_id) {
    $s = $koneksi->prepare('SELECT status_akun FROM users WHERE id=? LIMIT 1');
    $s->bind_param('i', $user_id); $s->execute();
    $r = $s->get_result()->fetch_assoc(); $s->close();
    return $r['status_akun'] ?? 'approved';
}
function wajib_approved() {
    if (!sudah_login()) return;
    global $koneksi;
    if (detail_status_akun($koneksi, (int)$_SESSION['user_id']) === 'pending') {
        session_unset(); session_destroy();
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash_error'] = 'Akun kamu masih menunggu persetujuan admin. Belum bisa akses fitur ini.';
        header('Location: ' . url_auth('login')); exit;
    }
}

// ============================================================
// Role bertingkat: siswa, petugas_validasi, petugas_proses,
// admin, superadmin. Helper di bawah menentukan siapa boleh apa.
// ============================================================
function role_saat_ini() { return $_SESSION['role'] ?? 'siswa'; }
function is_superadmin() { return role_saat_ini() === 'superadmin'; }
function is_admin() { return in_array(role_saat_ini(), ['admin', 'superadmin'], true); }
function is_validator() { return role_saat_ini() === 'petugas_validasi'; }
function is_processor() { return role_saat_ini() === 'petugas_proses'; }
function is_staff() { return in_array(role_saat_ini(), ['admin', 'superadmin', 'petugas_validasi', 'petugas_proses'], true); }

function halaman_utama_role($role = null) {
    $role = $role ?? role_saat_ini();
    if ($role === 'superadmin' || $role === 'admin') return '/admin/index.php';
    if ($role === 'petugas_validasi') return '/admin/validasi.php';
    if ($role === 'petugas_proses') return '/admin/proses.php';
    return '/dashboard.php';
}

function label_role($role) {
    $map = [
        'siswa'            => 'Siswa',
        'petugas_validasi' => 'Petugas Validasi',
        'petugas_proses'   => 'Petugas Proses',
        'admin'            => 'Admin',
        'superadmin'       => 'Superadmin',
    ];
    return $map[$role] ?? ucfirst((string)$role);
}

function wajib_admin() {
    wajib_login();
    wajib_approved();
    wajib_tidak_dibanned();
    if (!is_admin()) {
        header('Location: ' . BASE_URL . halaman_utama_role());
        exit;
    }
}

function wajib_superadmin() {
    wajib_login();
    wajib_approved();
    wajib_tidak_dibanned();
    if (!is_superadmin()) {
        header('Location: ' . BASE_URL . halaman_utama_role());
        exit;
    }
}

// Semua staf yang boleh membuka detail laporan (admin, superadmin, kedua petugas)
function wajib_staf_laporan() {
    wajib_login();
    wajib_approved();
    wajib_tidak_dibanned();
    if (!is_staff()) {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

function wajib_validasi() {
    wajib_login();
    wajib_approved();
    wajib_tidak_dibanned();
    if (!in_array(role_saat_ini(), ['petugas_validasi', 'admin', 'superadmin'], true)) {
        header('Location: ' . BASE_URL . halaman_utama_role());
        exit;
    }
}

function wajib_proses() {
    wajib_login();
    wajib_approved();
    wajib_tidak_dibanned();
    if (!in_array(role_saat_ini(), ['petugas_proses', 'admin', 'superadmin'], true)) {
        header('Location: ' . BASE_URL . halaman_utama_role());
        exit;
    }
}

// ============================================================
// 05. FLASH MESSAGE — pesan sekali tampil setelah redirect
// Contoh: setelah login berhasil, muncul toast "Selamat datang".
// ============================================================

// Simpan pesan ke session. $tipe = success | error.
function set_flash($tipe, $pesan) {
    $_SESSION['flash_' . $tipe] = $pesan;
}

// Ambil pesan lalu hapus dari session (supaya tidak muncul lagi).
function get_flash($tipe) {
    if (isset($_SESSION['flash_' . $tipe])) {
        $pesan = $_SESSION['flash_' . $tipe];
        unset($_SESSION['flash_' . $tipe]);
        return $pesan;
    }
    return null;
}

// ============================================================
// 06. BADGE — label kecil berwarna untuk status/jenis/anonim
// ============================================================

// Badge status laporan sesuai alur SAPA.
function badge_status($status) {
    $class = [
        'Menunggu Validasi'   => 'badge-warning',
        'Diproses'            => 'badge-info',
        'Menunggu Konfirmasi' => 'badge-secondary',
        'Selesai'             => 'badge-success',
        'Ditolak'             => 'badge-danger',
    ];
    $cls = $class[$status] ?? 'badge-secondary';
    return '<span class="badge ' . $cls . '">' . e($status) . '</span>';
}

// Badge jenis laporan (Pengaduan / Kritik / Saran).
function badge_jenis($jenis) {
    $jenis = in_array($jenis, ['Pengaduan', 'Kritik', 'Saran'], true) ? $jenis : 'Pengaduan';
    $class = [
        'Pengaduan' => 'badge-danger',
        'Kritik'    => 'badge-warning',
        'Saran'     => 'badge-info',
    ];
    return '<span class="badge ' . $class[$jenis] . '">' . e($jenis) . '</span>';
}

// Badge identitas pelapor: Anonim atau Nama Tampil.
function badge_anonim($anonim) {
    $anon = (int)$anonim === 1;
    return '<span class="badge ' . ($anon ? 'badge-secondary' : 'badge-success') . '">'
        . ($anon ? 'Anonim' : 'Nama Tampil') . '</span>';
}

// ============================================================
// 07. DURASI & PROGRESS STATUS
// ============================================================

// Lama waktu: "1 hari 3 jam", "45 menit", "kurang dari 1 menit".
function durasi_singkat($dari, $ke) {
    $a = strtotime((string)$dari);
    $b = strtotime((string)$ke);
    if (!$a || !$b || $b < $a) return '';
    $detik = $b - $a;
    if ($detik < 60) return 'kurang dari 1 menit';
    $menit = (int) floor($detik / 60);
    if ($menit < 60) return $menit . ' menit';
    $jam       = intdiv($menit, 60);
    $sisa_menit = $menit % 60;
    if ($jam < 24) return $jam . ' jam' . ($sisa_menit > 0 ? ' ' . $sisa_menit . ' menit' : '');
    $hari     = intdiv($jam, 24);
    $sisa_jam = $jam % 24;
    return $hari . ' hari' . ($sisa_jam > 0 ? ' ' . $sisa_jam . ' jam' : '');
}

// ------------------------------------------------------------
// Waktu kapan tiap tahap dicapai (diambil dari riwayat alur proses).
// Return: ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai',
//          'Ditolak', 'pertama'] — 'pertama' = aksi petugas paling awal.
// ------------------------------------------------------------
function waktu_tahap_laporan($koneksi, $laporan_id, $created_at) {
    pastikan_tabel_alur($koneksi);

    $stmt = $koneksi->prepare('SELECT tipe, MIN(created_at) AS waktu FROM alur_proses WHERE laporan_id = ? GROUP BY tipe');
    $stmt->bind_param('i', $laporan_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $semua = [];
    while ($r = $res->fetch_assoc()) {
        if ($r['waktu'] !== null) $semua[$r['tipe']] = $r['waktu'];
    }
    $stmt->close();

    $waktu = [
        'Menunggu Validasi'   => $created_at,
        'Diproses'            => $semua['validasi']       ?? ($semua['proses'] ?? null),
        'Menunggu Konfirmasi' => $semua['ajukan_selesai'] ?? null,
        'Selesai'             => $semua['selesai']        ?? null,
        'Ditolak'             => $semua['penolakan']      ?? null,
        'pertama'             => null,
    ];
    if ($semua) $waktu['pertama'] = min($semua);

    return $waktu;
}

// ------------------------------------------------------------
// Progress status laporan + waktu tiap tahap (dipakai di halaman detail).
// $waktu opsional: hasil waktu_tahap_laporan(). Kalau kosong, hanya tahapannya.
// ------------------------------------------------------------
function progress_status_html($status, $waktu = []) {
    // Urutan tahap normal. Status "Ditolak" tidak masuk urutan ini.
    $urutan  = ['Menunggu Validasi', 'Diproses', 'Menunggu Konfirmasi', 'Selesai'];
    $ditolak = ($status === 'Ditolak');

    // Cari posisi status sekarang. Laporan ditolak berhenti di tahap validasi.
    $aktif   = $ditolak ? 0 : array_search($status, $urutan, true);
    if ($aktif === false) $aktif = 0;

    $html = '<div class="progress-status">';
    foreach ($urutan as $i => $s) {
        $done = $i <= $aktif; // tahap ini sudah dilewati?
        $w    = (string)($waktu[$s] ?? ''); // waktu tahap ini tercapai
        $prev = $i > 0 ? (string)($waktu[$urutan[$i - 1]] ?? '') : '';

        $html .= '<div class="progress-step ' . ($done ? 'done' : '') . '">'
              .  '<span class="dot"></span>'
              .  '<span class="step-name">' . e($s) . '</span>'
              .  '<span class="step-time">' . ($w !== '' ? e(date('d M Y, H:i', strtotime($w))) : '—') . '</span>';

        if ($w !== '') {
            $gap = $i === 0
                ? 'laporan masuk'
                : ($prev !== '' ? 'setelah ' . durasi_singkat($prev, $w) : '');
            $html .= '<span class="step-gap">' . e($gap) . '</span>';
        }
        $html .= '</div>';
    }
    $html .= '</div>';

    $masuk = (string)($waktu['Menunggu Validasi'] ?? '');
    if ($masuk === '') return $html;

    $pertama = (string)($waktu['pertama'] ?? '');
    $selesai = (string)($waktu['Selesai'] ?? '');
    $tolak   = (string)($waktu['Ditolak'] ?? '');

    // ---- ditolak: beri kabar + berapa lama sampai diputuskan ----
    if ($ditolak) {
        $pesan = $tolak !== ''
            ? 'Laporan ini ditolak oleh Petugas Validasi pada <strong>'
              . e(date('d M Y, H:i', strtotime($tolak))) . '</strong> — '
              . e(durasi_singkat($masuk, $tolak)) . ' setelah laporan masuk.'
            : 'Laporan ini ditolak oleh Petugas Validasi. Lihat alasan penolakan di bawah.';
        return '<div class="alert alert-error" style="margin-top:18px">' . icon('alert-triangle') . ' ' . $pesan . '</div>' . $html;
    }

    // ---- ringkasan: berapa lama laporan ditanggapi ----
    $html .= '<p class="progress-meta">';
    if ($pertama !== '') {
        $html .= 'Ditanggapi pertama kali <strong>' . e(durasi_singkat($masuk, $pertama)) . '</strong> setelah laporan masuk.';
    } else {
        $html .= 'Belum ada tanggapan petugas. Laporan sudah masuk <strong>'
              . e(durasi_singkat($masuk, date('Y-m-d H:i:s'))) . '</strong> yang lalu.';
    }
    if ($selesai !== '') {
        $html .= ' Total sampai selesai: <strong>' . e(durasi_singkat($masuk, $selesai)) . '</strong>.';
    }
    return $html . '</p>';
}

// ============================================================
// 08. NOMOR TIKET
// ============================================================

// Buat nomor tiket unik, contoh: TKT-260924-5832.
// Format: TKT + tanggal (yymmdd) + 4 angka acak.
function generate_no_tiket($koneksi) {
    do {
        $tiket = 'TKT-' . date('ymd') . '-' . random_int(1000, 9999);
        $stmt  = $koneksi->prepare('SELECT id FROM laporan WHERE no_tiket = ?');
        $stmt->bind_param('s', $tiket);
        $stmt->execute();
        $ada = $stmt->get_result()->num_rows > 0;
        $stmt->close();
    } while ($ada);
    return $tiket;
}

// ============================================================
// 09. IKON SVG
// Gaya line-icon, tanpa library eksternal.
// Pemakaian: echo icon('search'); atau echo icon('user', 24);
// ============================================================
function icon($nama, $size = 18) {
    static $icons = [
        'menu'           => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'home'           => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'search'         => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'help-circle'    => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'grid'           => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'plus'           => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'user'           => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users'          => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user-plus'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        'log-out'        => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'check-circle'   => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'alert-triangle' => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'clock'          => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'refresh-cw'     => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        'inbox'          => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'send'           => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'message-circle' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
        'sliders'        => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'file-text'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'camera'         => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'arrow-left'     => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'arrow-right'    => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'arrow-up'       => '<line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>',
        'lock'           => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'eye'            => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'        => '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>',
        'key'            => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        'pen'            => '<path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"/>',
        'tool'           => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'trash'          => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'graduation-cap' => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/><path d="M22 10v6"/>',
        'school'         => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4"/><line x1="9" y1="8" x2="9" y2="8.01"/><line x1="15" y1="8" x2="15" y2="8.01"/><line x1="9" y1="12" x2="9" y2="12.01"/><line x1="15" y1="12" x2="15" y2="12.01"/>',
        'mail'           => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'map-pin'        => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'phone'          => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'calendar'       => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'facebook'       => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram'      => '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>',
        'youtube'        => '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>',
        'book-open'      => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'shield'         => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'coffee'         => '<path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/>',
        'bell'           => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'sun'            => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'moon'           => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'settings'       => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'x'              => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'chevron-down'   => '<polyline points="6 9 12 15 18 9"/>',
    ];
    $path = $icons[$nama] ?? $icons['help-circle'];
    return '<svg class="icon" width="' . (int)$size . '" height="' . (int)$size .
           '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" ' .
           'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

// ============================================================
// 10. HELPER FORM
// ============================================================

// Input password + tombol mata (lihat/sembunyi password).
// Pemakaian: password_field('password', 'password', 'Masukkan password', 'required')
function password_field($id, $name, $placeholder = '', $extra = '') {
    return '<div class="pass-wrap">'
        . '<input type="password" id="' . e($id) . '" name="' . e($name) . '"'
        . ($placeholder !== '' ? ' placeholder="' . e($placeholder) . '"' : '')
        . ($extra !== '' ? ' ' . $extra : '') . '>'
        . '<button type="button" class="pass-toggle" aria-label="Tampilkan password">'
        . '<span class="ic-on">' . icon('eye', 18) . '</span>'
        . '<span class="ic-off" hidden>' . icon('eye-off', 18) . '</span>'
        . '</button>'
        . '</div>';
}

// Teks bantuan di bawah input, supaya pengguna tahu aturan
// sebelum mengisi (bukan setelah error).
// Pemakaian: field_help('Minimal 8 karakter, wajib huruf + angka.', 'pw-help')
function field_help($text, $id = '') {
    return '<small class="field-help"' . ($id !== '' ? ' id="' . e($id) . '"' : '') . '>'
        . icon('help-circle', 14)
        . '<span>' . $text . '</span>'
        . '</small>';
}

// ============================================================
// 11. LOGO SEKOLAH
// Simpan file logo transparan di assets/img/logo-smkn7.png.
// Kalau file belum ada, otomatis pakai ikon fallback.
// ============================================================
function logo_smkn7($icon_fallback = 'school', $size = 30, $class = 'brand-img') {
    if (is_file(__DIR__ . '/../assets/img/logo-smkn7.png')) {
        return '<img src="' . BASE_URL . '/assets/img/logo-smkn7.png" alt="Logo SMK Negeri 7 Batam" class="' . e($class) . '" width="' . (int)$size . '" height="' . (int)$size . '">';
    }
    return icon($icon_fallback, $size);
}

// ============================================================
// 12. NOTIFIKASI DALAM APLIKASI (ikon lonceng di navbar)
// Tabel dibuat otomatis saat pertama dipakai.
// ============================================================
function pastikan_tabel_notifikasi($koneksi) {
    $koneksi->query("CREATE TABLE IF NOT EXISTS notifikasi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        judul VARCHAR(150) NOT NULL,
        isi VARCHAR(255) DEFAULT NULL,
        link VARCHAR(255) DEFAULT NULL,
        dibaca TINYINT(1) NOT NULL DEFAULT 0,
        dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY user_id (user_id),
        KEY dibaca (dibaca)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

// Simpan notifikasi untuk 1 user. $link = path internal, mis: /laporan... (diawali BASE_URL)
function kirim_notifikasi($koneksi, $user_id, $judul, $isi = '', $link = '') {
    pastikan_tabel_notifikasi($koneksi);
    $stmt = $koneksi->prepare('INSERT INTO notifikasi (user_id, judul, isi, link) VALUES (?, ?, ?, ?)');

    // Kalau tabel notifikasi di server beda struktur / tidak ada, prepare()
    // mengembalikan false. Jangan sampai bind_param() dipanggil pada false
    // karena itu fatal error (HTTP 500). Cukup catat di log dan lewati.
    if (!$stmt) {
        error_log('SAPA: prepare notifikasi gagal - ' . $koneksi->error);
        return false;
    }

    $stmt->bind_param('isss', $user_id, $judul, $isi, $link);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function jumlah_notif_belum_dibaca($koneksi, $user_id) {
    pastikan_tabel_notifikasi($koneksi);
    $stmt = $koneksi->prepare('SELECT COUNT(*) AS n FROM notifikasi WHERE user_id = ? AND dibaca = 0');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $n = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    return $n;
}

function ambil_notifikasi($koneksi, $user_id, $limit = 8, $offset = 0) {
    pastikan_tabel_notifikasi($koneksi);
    $limit = max(1, (int)$limit); $offset = max(0, (int)$offset);
    $stmt = $koneksi->prepare('SELECT id, judul, isi, link, dibaca, dibuat FROM notifikasi WHERE user_id = ? ORDER BY dibuat DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('iii', $user_id, $limit, $offset);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();
    return $rows;
}

// Tandai dibaca: $id = null berarti semuanya milik user
function tandai_notif_dibaca($koneksi, $user_id, $id = null) {
    pastikan_tabel_notifikasi($koneksi);
    if ($id === null) {
        $stmt = $koneksi->prepare('UPDATE notifikasi SET dibaca = 1 WHERE user_id = ?');
        $stmt->bind_param('i', $user_id);
    } else {
        $stmt = $koneksi->prepare('UPDATE notifikasi SET dibaca = 1 WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $id, $user_id);
    }
    $stmt->execute();
    $stmt->close();
}

// Huruf awal nama untuk avatar bulat
function avatar_huruf($nama) {
    $nama = trim((string)$nama);
    return $nama === '' ? '?' : strtoupper(mb_substr($nama, 0, 1));
}

// ------------------------------------------------------------
// Notifikasi massal per role
// ------------------------------------------------------------
function user_ids_by_role($koneksi, array $roles) {
    $allowed = ['siswa', 'petugas_validasi', 'petugas_proses', 'admin', 'superadmin'];
    $roles = array_values(array_intersect($roles, $allowed));
    if (!$roles) return [];
    $in = implode(',', array_map(fn($r) => "'" . $koneksi->real_escape_string($r) . "'", $roles));
    $res = $koneksi->query("SELECT id FROM users WHERE role IN ($in) AND status_ban='aktif' AND status_akun='approved'");
    $ids = [];
    if ($res) while ($r = $res->fetch_assoc()) $ids[] = (int)$r['id'];
    return $ids;
}

function kirim_notifikasi_role($koneksi, array $roles, $judul, $isi = '', $link = '') {
    foreach (user_ids_by_role($koneksi, $roles) as $uid) {
        kirim_notifikasi($koneksi, $uid, $judul, $isi, $link);
    }
}

// ============================================================
// 13. ALUR PROSES LAPORAN
// Catatan aktivitas internal: validasi, penolakan, proses,
// pengajuan selesai, catatan, foto bukti.
// Hanya staf yang boleh melihat isi alur ini.
// ============================================================
function pastikan_tabel_alur($koneksi) {
    $koneksi->query("CREATE TABLE IF NOT EXISTS alur_proses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        laporan_id INT NOT NULL,
        user_id INT NOT NULL,
        tipe ENUM('validasi','penolakan','proses','ajukan_selesai','dikembalikan','selesai','catatan') NOT NULL DEFAULT 'catatan',
        isi TEXT DEFAULT NULL,
        foto VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY laporan_id (laporan_id),
        KEY user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function catat_alur($koneksi, $laporan_id, $user_id, $tipe, $isi = '', $foto = null) {
    pastikan_tabel_alur($koneksi);
    $stmt = $koneksi->prepare('INSERT INTO alur_proses (laporan_id, user_id, tipe, isi, foto) VALUES (?, ?, ?, ?, ?)');

    // Sama seperti kirim_notifikasi(): jangan bind_param() pada false.
    if (!$stmt) {
        error_log('SAPA: prepare alur_proses gagal - ' . $koneksi->error);
        return false;
    }

    $stmt->bind_param('iisss', $laporan_id, $user_id, $tipe, $isi, $foto);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function ambil_alur($koneksi, $laporan_id) {
    pastikan_tabel_alur($koneksi);
    $stmt = $koneksi->prepare('SELECT a.*, u.nama, u.role FROM alur_proses a JOIN users u ON u.id=a.user_id WHERE a.laporan_id=? ORDER BY a.created_at ASC, a.id ASC');
    $stmt->bind_param('i', $laporan_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $stmt->close();
    return $rows;
}

// ============================================================
// 14. UPLOAD FOTO BUKTI
// Dipakai di buat_laporan.php dan alur proses admin.
// Return: [nama_file|null, error|null]
// - nama_file = nama file yang disimpan di folder uploads/
// - error     = pesan kalau upload gagal
// ============================================================
function simpan_foto_bukti(array $file, $prefix = 'bukti') {
    // Tidak ada file dipilih = bukan error; foto memang opsional.
    if (empty($file['name'])) return [null, null];

    $maks = 5 * 1024 * 1024; // 5 MB

    // 1) Cek error bawaan PHP saat upload.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'Foto terlalu besar (melebihi limit server 5 MB). Kompres dulu atau pilih foto lain.'];
        }
        return [null, 'Gagal mengunggah foto (kode error ' . (int)$file['error'] . ').'];
    }

    // 2) Cek ukuran file.
    if ($file['size'] > $maks) {
        return [null, 'Ukuran foto maksimal 5 MB. Foto kamu ' . round($file['size'] / 1024 / 1024, 1) . ' MB — kompres dulu.'];
    }

    // 3) Cek ekstensi yang diizinkan.
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return [null, 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.'];
    }

    // 4) Cek isi file benar-benar gambar (bukan file .php yang diganti nama).
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : mime_content_type($file['tmp_name']);
    if ($finfo) finfo_close($finfo);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || getimagesize($file['tmp_name']) === false) {
        return [null, 'File bukan gambar yang valid. Upload foto JPG/PNG/WebP asli.'];
    }

    // 5) Buat nama file acak supaya tidak bentrok & tidak bisa ditebak.
    $nama = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nama)) {
        return [null, 'Gagal menyimpan foto ke server.'];
    }
    return [$nama, null];
}

// ============================================================
// 15. IKON KATEGORI
// Menentukan ikon berdasarkan kata kunci di nama kategori.
// ============================================================
function kategori_icon($nama) {
    $n = strtolower((string)$nama);
    if (str_contains($n, 'akademik') || str_contains($n, 'pembelajaran')) return 'graduation-cap';
    if (str_contains($n, 'kantin')) return 'coffee';
    if (str_contains($n, 'keamanan')) return 'shield';
    if (str_contains($n, 'kebersihan')) return 'trash';
    if (str_contains($n, 'disiplin')) return 'clock';
    if (str_contains($n, 'pustaka')) return 'book-open';
    if (str_contains($n, 'sarana') || str_contains($n, 'prasarana')) return 'tool';
    return 'grid';
}
