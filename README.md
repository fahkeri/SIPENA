<p align="center">
  <img src="assets/img/logo-smkn7.png" alt="Logo SMK Negeri 7 Batam" width="80">
</p>

<h1 align="center">SAPA</h1>

<p align="center">
  <strong>Saluran Aspirasi &amp; Penyampaian Aduan — SMK Negeri 7 Batam</strong><br>
  Website pengaduan, kritik, dan saran siswa dengan nomor tiket yang bisa dilacak sampai selesai.
</p>

<p align="center">
  <a href="http://sapa.freepage.cc">Demo</a> ·
  <a href="#fitur">Fitur</a> ·
  <a href="#menjalankan-di-lokal">Cara Menjalankan</a> ·
  <a href="#tim">Tim</a>
</p>

---

## Tentang

SAPA adalah wadah resmi siswa SMK Negeri 7 Batam untuk menyampaikan **pengaduan, kritik, dan saran**. Setiap laporan mendapat nomor tiket (`TKT-YYMMDD-XXXX`) yang dapat dilacak tanpa login, dan dapat dikirim dengan nama atau **anonim**.

Laporan masuk ke petugas untuk divalidasi, diproses, lalu dikonfirmasi selesai oleh admin. Pelapor menerima tanggapan dan notifikasi di dalam aplikasi.

## Fitur

- **Buat laporan** — pengaduan, kritik, atau saran; pilih kategori; unggah foto bukti (JPG/PNG/WEBP, maks. 5 MB).
- **Lacak tiket** — cek status dan tanggapan hanya dengan nomor tiket.
- **Riwayat publik** — daftar laporan tanpa menampilkan identitas pelapor.
- **Pilihan anonim** — identitas disembunyikan dari petugas yang tidak berwenang.
- **Alur status jelas** — Menunggu Validasi → Diproses → Menunggu Konfirmasi → Selesai, atau Ditolak.
- **Tanggapan & notifikasi** — komunikasi dua arah antara sekolah dan pelapor.
- **Lima peran** — siswa, petugas validasi, petugas proses, admin, dan superadmin.
- **Panel admin** — validasi, proses, kategori, pengguna, ban/unban, approve akun.
- **Tema terang/gelap** — palet kuning–hitam–putih dengan kartu bergaya kaca (glassmorphism).
- **Aksesibel & responsif** — navigasi keyboard, `aria-label`, fokus terlihat, hormati `prefers-reduced-motion`.

## Teknologi

| Bagian | Dipakai |
|---|---|
| Backend | PHP 8.1+ (mysqli, session, mbstring) |
| Database | MySQL 5.7+ / MariaDB 10.4+ |
| Frontend | HTML5, CSS3 (custom properties, glassmorphism), JavaScript vanilla |
| Lainnya | Tanpa framework, tanpa build step, tanpa Composer |

## Struktur Folder

```
pengaduan-saran/
├── index.php              # Landing page + form cepat
├── buat_laporan.php       # Form laporan lengkap
├── lacak.php              # Lacak tiket tanpa login
├── riwayat_publik.php     # Riwayat laporan publik
├── detail_laporan.php     # Detail laporan milik pelapor
├── dashboard.php          # Ringkasan untuk siswa
├── notifikasi.php         # Notifikasi dalam aplikasi
├── profil.php             # Ubah nama, email, password
├── pengaturan.php         # Preferensi tema
├── faq.php, tentang.php   # Halaman informasi
├── login.php, register.php, logout.php
├── admin/                 # Validasi, proses, detail, kategori, pengguna
├── superadmin/            # Kelola akun & role
├── api/botcheck.php       # Soal verifikasi manusia
├── config/koneksi.php     # Koneksi DB, CSRF, helper, upload
├── includes/              # Header, footer, modal auth, chart
├── assets/                # CSS, JS, logo, foto tim
└── uploads/               # Foto bukti (tidak ikut git)
```

## Menjalankan di Lokal

1. Clone repositori ke folder `htdocs` XAMPP:

   ```bash
   git clone https://github.com/fahkeri/sipena.git pengaduan-saran
   ```

2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.

3. Buat database `db_pengaduan_smkn7`, lalu impor dump database yang disediakan terpisah (dump tidak disertakan di repo karena berisi data akun; minta ke tim pengembang).

   Tabel yang dibutuhkan: `users`, `kategori`, `laporan`, `tanggapan`, `notifikasi`, `alur_proses`.

4. Buka `config/koneksi.php`, sesuaikan bagian **DATA LOKAL** jika perlu:

   ```php
   $DB_HOST = 'localhost';
   $DB_USER = 'root';
   $DB_PASS = '';
   $DB_NAME = 'db_pengaduan_smkn7';
   $BASE_URL_WEB = '/BELAJARPHP-Fahkri/pengaduan-saran';
   ```

   `$BASE_URL_WEB` harus sama dengan alamat folder di `htdocs`. Kalau di-clone dengan nama `sipena`, ubah menjadi `/sipena`.

5. Pastikan folder `uploads/` dapat ditulis (writable).

6. Buka `http://localhost/BELAJARPHP-Fahkri/pengaduan-saran/`.

### Untuk hosting

Bagian **DATA HOSTING** di `config/koneksi.php` diisi 4 nilai dari vPanel (host, user, password, nama database). `$BASE_URL_WEB` dibiarkan kosong (`''`) jika website berada di domain root. File `.htaccess` di root dan di `uploads/` harus ikut ter-upload.

## Alur Status

```
Menunggu Validasi ──validasi──> Diproses ──ajukan selesai──> Menunggu Konfirmasi
        │                           ^                                   │
        └──────tolak──> Ditolak      └──────────kembalikan───────────────┤
                                                                        │
                                                          finalisasi ───┴──> Selesai
```

## Keamanan

- **CSRF** — token per sesi 32 byte, dicetak lewat `csrf_field()` dan diperiksa `csrf_check_or_die()` dengan `hash_equals()`. Token salah ditolak dengan HTTP 419.
- **SQL injection** — seluruh query yang memakai input pengguna memakai prepared statement.
- **XSS** — output di-escape lewat `e()`.
- **Session** — cookie `HttpOnly`, `SameSite=Lax`, `Secure` saat HTTPS; ID sesi diregenerasi saat login dan setiap 30 menit.
- **Upload** — hanya JPG/PNG/WEBP, maksimal 5 MB, nama file diacak, eksekusi PHP di `uploads/` diblokir `.htaccess`.
- **Akses file** — `config/`, `includes/`, dan `backupsql/` diblokir lewat `.htaccess`.
- **Hak akses** — setiap halaman memeriksa login, status akun, ban, dan role sebelum menampilkan data.

## Catatan Data

- Dump database berisi akun dan data uji. Versi terbaru repo tidak menyertakannya; dump disimpan terpisah.
- Ganti semua password akun demo sebelum dipakai di luar keperluan penilaian.
- `uploads/` di-ignore git; hanya `uploads/.htaccess` yang ikut.

## Tim

| Nama | Peran |
|---|---|
| Muhammad Fahkri Pulungan | Project Lead & Backend Developer |
| Aulya Riskia | UI/UX Designer & Front-End Developer |
| Syabila Munawadri | Visual Designer & Presentation |
| Fatu Rizki Gabnesia | Feature Analyst & Tester |
| Rifqi Naufal Fadillah | Product Researcher & PHP Contributor |

Proyek ini dibuat untuk keperluan sekolah SMK Negeri 7 Batam.

## Lisensi

Kode ini **bukan open source**. Hak cipta dipegang oleh tim pengembang SAPA.
Boleh dibaca untuk belajar, tetapi dilarang menyalin untuk dikumpulkan sebagai karya sendiri atau dipublikasikan ulang tanpa izin.

Lihat [LICENSE](LICENSE) untuk ketentuan lengkap.
