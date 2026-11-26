/* ============================================================
   SAPA — assets/js/main.js
   ------------------------------------------------------------
   FILE INI UNTUK APA?
   Mengatur semua interaksi yang terjadi di browser: notifikasi
   toast, pratinjau foto, dialog konfirmasi, tema terang/gelap,
   pencarian langsung, dropdown <select> kaca, dan animasi UI.

   File ini dimuat paling bawah (includes/footer.php), setelah
   HTML selesai dibaca. Jadi elemen seperti #foto atau .navbar
   sudah ada saat kode di sini berjalan.

   PETA ISI FILE
   01. Alat bantu umum ............... jalankanSaatDOMSiap()
   02. Toast .......................... showToast()
   03. Pratinjau foto laporan ......... previewFoto(), hapusFoto()
   04. Tombol lihat password .......... .pass-toggle
   05. Penghitung karakter & password . #c-judul, #c-isi, .pw-bar
   06. Status tombol saat kirim ....... form POST
   07. Salin tiket .................... salinTiket(), salinTeks()
   08. Dialog konfirmasi .............. showConfirm()
   09. Dialog isian teks .............. showPrompt()
   10. Ubah nama kategori ............. form.js-ubah-kategori
   11. Ubah confirm() bawaan .......... form & link
   12. Dropdown navbar ................ lonceng & avatar
   13. Tema terang/gelap/auto ......... setTheme(), toggleTheme()
   14. Tombol kembali ke atas ......... #scrollTop
   15. Diagram laporan ................ [data-chart]
   16. Animasi global ................. reveal, counter, ripple, FAQ
   17. Pemulihan posisi scroll ........ pagination & filter
   18. Pencarian langsung ............. form.search-form
   19. Dropdown kaca untuk <select> ... .gs / .gs-panel

   CATATAN PENTING
   Fungsi yang dipanggil langsung dari atribut HTML/PHP TIDAK
   boleh diganti namanya tanpa mengubah PHP-nya:
   showToast, showConfirm, showPrompt, previewFoto, hapusFoto,
   salinTiket, salinTeks, toggleTheme, toggleBadgePref.

   Konvensi nama:
   - "elemen..."  = elemen HTML yang sedang diolah
   - "tombol..."  = tombol yang diklik pengguna
   - "formulir..."= <form> yang sedang dikirim
   - "kartu..."   = kotak/panel yang terlihat di layar
   - "status..."  = data sementara di JavaScript
   ============================================================ */

/* ============================================================
   01. ALAT BANTU UMUM
   ============================================================ */

/**
 * Jalankan fungsi setelah DOM siap.
 * Kalau file ini dimuat terlambat (DOM sudah siap), fungsi langsung
 * dijalankan supaya tidak ada kode yang menunggu selamanya.
 *
 * @param {Function} fungsiYangDijalankan
 */
function jalankanSaatDOMSiap(fungsiYangDijalankan) {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fungsiYangDijalankan, { once: true });
    } else {
        fungsiYangDijalankan();
    }
}

/* ============================================================
   02. TOAST — pengganti alert() bawaan browser
   ------------------------------------------------------------
   Dipanggil dari PHP: showToast('pesan', 'success').
   Jenis yang dikenal: success (hijau), error (merah), info (biru).
   ============================================================ */

/**
 * Tampilkan notifikasi kecil di pojok layar.
 *
 * @param {string} pesan     Teks yang dibaca pengguna.
 * @param {string} jenis     'success' | 'error' | 'info'.
 * @param {number|null} durasi  Lama tampil dalam milidetik (opsional).
 */
function showToast(pesan, jenis = 'info', durasi = null) {
    const teksPesan = String(pesan == null ? '' : pesan);
    const jenisAman = ['success', 'error', 'info'].indexOf(jenis) !== -1 ? jenis : 'info';

    if (durasi === null) {
        // Makin panjang pesan, makin lama dibaca. Dibatasi 3–10 detik
        // supaya toast tidak menutupi layar terlalu lama.
        durasi = Math.min(10000, Math.max(3000, 3200 + teksPesan.length * 18));
    }

    // Satu wadah untuk semua toast. Dibuat sekali, lalu dipakai ulang.
    let wadahToast = document.querySelector('.toast-container');
    if (!wadahToast) {
        wadahToast = document.createElement('div');
        wadahToast.className = 'toast-container';
        // aria-live membuat pembaca layar membacakan toast baru.
        wadahToast.setAttribute('role', 'status');
        wadahToast.setAttribute('aria-live', 'polite');
        document.body.appendChild(wadahToast);
    }

    // Maksimal 3 toast biasa di layar. Yang paling lama dibuang lebih dulu.
    // Toast konfirmasi tidak ikut dibuang karena masih menunggu jawaban
    // pengguna (Promise-nya bisa menggantung kalau elemennya hilang).
    const toastBiasa = wadahToast.querySelectorAll('.toast:not(.toast-confirm)');
    if (toastBiasa.length >= 3) {
        toastBiasa[0].remove();
    }

    const kartuToast = document.createElement('div');
    kartuToast.className = 'toast toast-' + jenisAman;

    const ikonToast = document.createElement('span');
    ikonToast.style.fontSize = '1.2rem';
    ikonToast.setAttribute('aria-hidden', 'true');
    ikonToast.textContent = { success: '✓', error: '✕', info: 'ℹ' }[jenisAman] || 'ℹ';

    const isiToast = document.createElement('span');
    // textContent (bukan innerHTML) supaya pesan dari server tidak bisa
    // menyisipkan tag HTML ke halaman.
    isiToast.textContent = teksPesan;

    const tombolTutup = document.createElement('button');
    tombolTutup.type = 'button';
    tombolTutup.className = 'toast-close';
    tombolTutup.setAttribute('aria-label', 'Tutup notifikasi');
    tombolTutup.textContent = '×';

    let sudahDitutup = false;

    /** Tutup toast sekali saja; aman kalau dipanggil berkali-kali. */
    function tutupToast() {
        if (sudahDitutup) return;
        sudahDitutup = true;
        kartuToast.classList.add('toast-out');
        window.setTimeout(function () {
            kartuToast.remove();
        }, 300);
    }

    tombolTutup.addEventListener('click', function (e) {
        e.stopPropagation();
        tutupToast();
    });

    // Klik di mana saja pada toast (selain tombol tutup) juga menutup.
    kartuToast.addEventListener('click', function (e) {
        if (!e.target.closest || !e.target.closest('.toast-close')) tutupToast();
    });

    kartuToast.appendChild(ikonToast);
    kartuToast.appendChild(isiToast);
    kartuToast.appendChild(tombolTutup);
    wadahToast.appendChild(kartuToast);

    window.setTimeout(tutupToast, durasi);
}

/* ============================================================
   03. PRATINJAU FOTO LAPORAN
   ------------------------------------------------------------
   Dipakai di buat_laporan.php:
   - input#foto     : file yang dipilih
   - #drop-zone     : kotak tempat menjatuhkan file
   - #preview-wrap  : kartu pratinjau (disembunyikan kalau kosong)
   - #preview-foto  : <img> hasil pratinjau
   ============================================================ */

const UKURAN_MAKS_FOTO = 5 * 1024 * 1024; // 5 MB
const FORMAT_FOTO_DIIZINKAN = ['image/jpeg', 'image/png', 'image/webp'];

// URL sementara dari URL.createObjectURL(). Harus dicabut lagi supaya
// memori browser tidak menumpuk saat pengguna mengganti foto berkali-kali.
let urlPratinjauFoto = null;

/** Sembunyikan kartu pratinjau dan lepaskan URL gambar sementara. */
function sembunyikanPratinjauFoto() {
    const kotakPratinjau = document.getElementById('preview-wrap');
    const zonaUnggah = document.getElementById('drop-zone');

    if (kotakPratinjau) kotakPratinjau.hidden = true;
    if (zonaUnggah) zonaUnggah.style.borderColor = '';

    if (urlPratinjauFoto) {
        URL.revokeObjectURL(urlPratinjauFoto);
        urlPratinjauFoto = null;
    }
}

/**
 * Tampilkan foto yang baru dipilih sebelum dikirim ke server.
 * Dipanggil dari onchange="previewFoto(this)" di buat_laporan.php.
 *
 * @param {HTMLInputElement} inputFoto
 */
function previewFoto(inputFoto) {
    const kotakPratinjau = document.getElementById('preview-wrap');
    const gambarPratinjau = document.getElementById('preview-foto');
    const namaFoto = document.getElementById('foto-nama');
    const metaFoto = document.getElementById('foto-meta');
    const zonaUnggah = document.getElementById('drop-zone');

    if (!kotakPratinjau || !gambarPratinjau) return;

    if (!inputFoto.files || !inputFoto.files[0]) {
        sembunyikanPratinjauFoto();
        return;
    }

    const berkasFoto = inputFoto.files[0];

    // Validasi ukuran: server juga memeriksa, ini hanya agar pengguna
    // tahu lebih cepat sebelum menekan Kirim.
    if (berkasFoto.size > UKURAN_MAKS_FOTO) {
        showToast(
            'Foto kebesaran (' + (berkasFoto.size / 1024 / 1024).toFixed(1) + ' MB). Maksimal 5 MB — kompres dulu ya.',
            'error',
            4000
        );
        inputFoto.value = '';
        sembunyikanPratinjauFoto();
        return;
    }

    // Validasi jenis file. Sebagian browser mengosongkan file.type,
    // jadi pemeriksaan tipe hanya dilakukan kalau informasinya ada.
    if (berkasFoto.type && FORMAT_FOTO_DIIZINKAN.indexOf(berkasFoto.type) === -1) {
        showToast('Format foto harus JPG, PNG, atau WEBP.', 'error');
        inputFoto.value = '';
        sembunyikanPratinjauFoto();
        return;
    }

    if (urlPratinjauFoto) URL.revokeObjectURL(urlPratinjauFoto);
    urlPratinjauFoto = URL.createObjectURL(berkasFoto);
    gambarPratinjau.src = urlPratinjauFoto;

    if (namaFoto) namaFoto.textContent = berkasFoto.name;
    if (metaFoto) metaFoto.textContent = (berkasFoto.size / 1024).toFixed(0) + ' KB • siap diunggah';

    kotakPratinjau.hidden = false;
    if (zonaUnggah) zonaUnggah.style.borderColor = 'var(--success)';

    showToast('Foto terpasang. Klik Kirim Laporan kalau sudah yakin.', 'success');
}

/** Hapus foto yang sudah dipilih. Dipanggil dari tombol "Hapus foto". */
function hapusFoto() {
    const inputFoto = document.getElementById('foto');
    if (inputFoto) inputFoto.value = '';
    sembunyikanPratinjauFoto();
    showToast('Foto dihapus.', 'info');
}

// Drag & drop foto ke kotak unggah.
jalankanSaatDOMSiap(function siapkanZonaUnggahFoto() {
    const zonaUnggah = document.getElementById('drop-zone');
    const inputFoto = document.getElementById('foto');
    if (!zonaUnggah || !inputFoto) return;

    // Saat file masuk ke kotak: beri garis sorotan.
    ['dragenter', 'dragover'].forEach(function (namaEvent) {
        zonaUnggah.addEventListener(namaEvent, function (e) {
            e.preventDefault();
            zonaUnggah.classList.add('dragover');
        });
    });

    // Saat file keluar / dijatuhkan: hilangkan sorotan.
    ['dragleave', 'drop'].forEach(function (namaEvent) {
        zonaUnggah.addEventListener(namaEvent, function (e) {
            e.preventDefault();
            zonaUnggah.classList.remove('dragover');
        });
    });

    zonaUnggah.addEventListener('drop', function (e) {
        const berkasDijatuhkan = e.dataTransfer && e.dataTransfer.files[0];
        if (!berkasDijatuhkan) return;

        // Pindahkan file hasil drag ke input asli, lalu pakai alur
        // pratinjau yang sama seperti memilih lewat tombol.
        try {
            inputFoto.files = e.dataTransfer.files;
        } catch (kesalahan) {
            showToast('Browser ini tidak mendukung unggah lewat drag & drop. Klik kotaknya.', 'error');
            return;
        }
        previewFoto(inputFoto);
    });
});

/* ============================================================
   04. TOMBOL LIHAT / SEMBUNYIKAN PASSWORD
   ------------------------------------------------------------
   Struktur HTML: .pass-wrap > input + button.pass-toggle
   Ikon mata memakai .ic-on (mata terbuka) dan .ic-off (mata coret).
   ============================================================ */

document.addEventListener('click', function tanganiKlikTombolPassword(e) {
    const tombolMata = e.target.closest ? e.target.closest('.pass-toggle') : null;
    if (!tombolMata) return;

    const pembungkusPassword = tombolMata.closest('.pass-wrap');
    const inputPassword = pembungkusPassword ? pembungkusPassword.querySelector('input') : null;
    if (!inputPassword) return;

    const akanDitampilkan = inputPassword.type === 'password';
    inputPassword.type = akanDitampilkan ? 'text' : 'password';

    tombolMata.setAttribute('aria-label', akanDitampilkan ? 'Sembunyikan password' : 'Tampilkan password');
    tombolMata.setAttribute('aria-pressed', akanDitampilkan ? 'true' : 'false');

    const ikonMataTerbuka = tombolMata.querySelector('.ic-on');
    const ikonMataCoret = tombolMata.querySelector('.ic-off');
    if (ikonMataTerbuka) ikonMataTerbuka.hidden = akanDitampilkan;
    if (ikonMataCoret) ikonMataCoret.hidden = !akanDitampilkan;
});

/* ============================================================
   05. PENGHITUNG KARAKTER & KEKUATAN PASSWORD
   ------------------------------------------------------------
   - #judul      -> #c-judul       (maks 150 karakter)
   - #isi        -> #c-isi         (maks 3000 karakter)
   - #isi        -> #c-tanggapan   (maks 2000 karakter, halaman admin)
   - #pw-bar     -> indikator kekuatan password (lupa_password.php)
   - #pw-bar2    -> indikator kekuatan password (profil.php)
   ============================================================ */

const WARNA_KEKUATAN_PASSWORD = {
    lemah: '#ef4444',
    sedang: '#f59e0b',
    kuat: '#16a34a'
};

/** Hitung skor kekuatan password: 0–4. */
function hitungSkorKekuatanPassword(nilaiPassword) {
    let skor = 0;
    if (nilaiPassword.length >= 8) skor++;
    if (/[A-Z]/.test(nilaiPassword)) skor++;
    if (/[0-9]/.test(nilaiPassword)) skor++;
    if (/[^A-Za-z0-9]/.test(nilaiPassword)) skor++;
    return skor;
}

/**
 * Hubungkan satu kolom input dengan satu teks penghitung.
 *
 * @param {HTMLInputElement|HTMLTextAreaElement|null} inputTeks
 * @param {HTMLElement|null} teksPenghitung
 * @param {number} batasMaksimal
 */
function hubungkanPenghitungKarakter(inputTeks, teksPenghitung, batasMaksimal) {
    if (!inputTeks || !teksPenghitung) return;

    function perbaruiPenghitung() {
        const jumlahKarakter = inputTeks.value.length;
        const hampirPenuh = jumlahKarakter > batasMaksimal * 0.9 ? ' • hampir penuh' : '';
        teksPenghitung.textContent = jumlahKarakter + ' / ' + batasMaksimal + hampirPenuh;
    }

    inputTeks.addEventListener('input', perbaruiPenghitung);
    perbaruiPenghitung();
}

/** Pasang semua penghitung karakter yang ada di halaman ini. */
function siapkanPenghitungKarakter() {
    const inputJudul = document.getElementById('judul');
    const inputIsi = document.getElementById('isi');
    const penghitungJudul = document.getElementById('c-judul');
    const penghitungIsi = document.getElementById('c-isi');
    const penghitungTanggapan = document.getElementById('c-tanggapan');

    hubungkanPenghitungKarakter(inputJudul, penghitungJudul, 150);
    hubungkanPenghitungKarakter(inputIsi, penghitungIsi, 3000);

    // Halaman admin/detail memakai id "isi" yang sama untuk kolom tanggapan,
    // tetapi batasnya 2000 karakter. Penghitungnya berbeda (#c-tanggapan).
    if (penghitungTanggapan && inputIsi) {
        hubungkanPenghitungKarakter(inputIsi, penghitungTanggapan, 2000);
    }
}

/**
 * Pasang indikator kekuatan untuk satu kolom password.
 *
 * @param {string} idInputPassword
 * @param {string} idBarKekuatan
 * @param {string} idLabelKekuatan
 */
function pasangIndikatorKekuatanPassword(idInputPassword, idBarKekuatan, idLabelKekuatan) {
    const inputPassword = document.getElementById(idInputPassword);
    const barKekuatan = document.getElementById(idBarKekuatan);
    const labelKekuatan = document.getElementById(idLabelKekuatan);

    // Halaman yang tidak punya kolom/bar ini akan dilewati.
    if (!inputPassword || !barKekuatan) return;

    inputPassword.addEventListener('input', function perbaruiKekuatanPassword() {
        const nilaiPassword = inputPassword.value;
        barKekuatan.className = 'pw-bar';

        if (nilaiPassword.length === 0) {
            if (labelKekuatan) {
                labelKekuatan.textContent = '';
                labelKekuatan.style.color = '';
            }
            return;
        }

        const skor = hitungSkorKekuatanPassword(nilaiPassword);
        if (skor <= 1) {
            barKekuatan.classList.add('weak');
            if (labelKekuatan) {
                labelKekuatan.textContent = ' • lemah';
                labelKekuatan.style.color = WARNA_KEKUATAN_PASSWORD.lemah;
            }
        } else if (skor === 2) {
            barKekuatan.classList.add('medium');
            if (labelKekuatan) {
                labelKekuatan.textContent = ' • sedang';
                labelKekuatan.style.color = WARNA_KEKUATAN_PASSWORD.sedang;
            }
        } else {
            barKekuatan.classList.add('strong');
            if (labelKekuatan) {
                labelKekuatan.textContent = ' • kuat';
                labelKekuatan.style.color = WARNA_KEKUATAN_PASSWORD.kuat;
            }
        }
    });
}

/** Pasang indikator kekuatan password di semua halaman yang memilikinya. */
function siapkanIndikatorKekuatanPassword() {
    // lupa_password.php memakai id password_baru + #pw-bar,
    // profil.php memakai id password_baru + #pw-bar2.
    // Keduanya didaftarkan; yang tidak ada di halaman akan dilewati.
    pasangIndikatorKekuatanPassword('password', 'pw-bar', 'pw-strength');
    pasangIndikatorKekuatanPassword('password_baru', 'pw-bar', 'pw-strength');
    pasangIndikatorKekuatanPassword('password_baru', 'pw-bar2', 'pw-strength2');
}

/**
 * Sinkronkan kartu pilihan jenis laporan (Pengaduan/Kritik/Saran).
 * Radio asli tetap dipakai; kelas .active hanya untuk tampilan.
 */
function siapkanPilihanJenisLaporan() {
    const semuaGrupJenis = document.querySelectorAll('.jenis-opts');
    if (!semuaGrupJenis.length) return;

    function sinkronkanPilihanJenis() {
        Array.prototype.forEach.call(semuaGrupJenis, function (grup) {
            Array.prototype.forEach.call(grup.querySelectorAll('.vis-opt'), function (labelPilihan) {
                const radioJenis = labelPilihan.querySelector('input[type="radio"]');
                labelPilihan.classList.toggle('active', !!(radioJenis && radioJenis.checked));
            });
        });
    }

    Array.prototype.forEach.call(document.querySelectorAll('.jenis-opts input[type="radio"]'), function (radio) {
        radio.addEventListener('change', sinkronkanPilihanJenis);
    });
    sinkronkanPilihanJenis();
}

// Jalankan alat-alat formulir setelah DOM siap.
jalankanSaatDOMSiap(function siapkanAlatFormulir() {
    siapkanPenghitungKarakter();
    siapkanIndikatorKekuatanPassword();
    siapkanPilihanJenisLaporan();
});

/* ============================================================
   06. STATUS TOMBOL SAAT FORM DIKIRIM
   ------------------------------------------------------------
   Tujuan:
   1) Tombol berubah menjadi "Memproses…" supaya pengguna tahu
      kliknya sedang diproses.
   2) Tombol dikunci sementara supaya klik ganda tidak mengirim
      dua laporan.
   3) Tombol TIDAK dibuka lagi dengan timer. Kalau server lambat,
      timer justru membuka tombol dan laporan bisa masuk dua kali.
      Tombol hanya dipulihkan saat halaman kembali dari cache.
   ============================================================ */

const JEDA_CEGAH_KIRIM_GANDA_MS = 10000; // 10 detik

function siapkanStatusTombolKirim() {
    document.addEventListener('submit', function tanganiFormDikirim(e) {
        const formulir = e.target;
        if (!(formulir instanceof HTMLFormElement)) return;
        if (e.defaultPrevented) return;

        // Hanya form POST. Form GET (mis. pencarian) tidak perlu spinner.
        if ((formulir.getAttribute('method') || 'get').toLowerCase() !== 'post') return;

        // Kalau form yang sama dikirim lagi dalam 10 detik, tolak.
        const waktuKirimTerakhir = parseInt(formulir.dataset.waktuKirim || '0', 10);
        if (waktuKirimTerakhir > 0 && (Date.now() - waktuKirimTerakhir) < JEDA_CEGAH_KIRIM_GANDA_MS) {
            e.preventDefault();
            return;
        }
        formulir.dataset.waktuKirim = String(Date.now());

        // e.submitter = tombol yang benar-benar diklik. Ini penting untuk
        // form dengan dua tombol submit (mis. "Tampilkan nama" / "Sembunyikan nama").
        const tombolKirim = (e.submitter && e.submitter.type === 'submit')
            ? e.submitter
            : formulir.querySelector('button[type="submit"]');
        if (!tombolKirim) return;

        // Simpan isi tombol asli supaya bisa dipulihkan dari cache browser.
        if (tombolKirim.dataset.labelAwal === undefined) {
            tombolKirim.dataset.labelAwal = tombolKirim.innerHTML;
        }

        // Tunda satu tick: nilai tombol yang diklik harus tetap ikut terkirim
        // sebelum tombolnya dinonaktifkan.
        window.setTimeout(function () {
            tombolKirim.classList.add('is-loading');
            tombolKirim.disabled = true;
            tombolKirim.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> Memproses…';
        }, 0);
    });
}
siapkanStatusTombolKirim();

// Kembali dari cache browser (tombol Back/Forward): jangan biarkan tombol
// menggantung dalam keadaan "Memproses…".
window.addEventListener('pageshow', function pulihkanTombolSetelahCache(e) {
    const adaTombolMemproses = document.querySelector('button.is-loading');
    if (!e.persisted && !adaTombolMemproses) return;

    Array.prototype.forEach.call(document.querySelectorAll('form[data-waktu-kirim]'), function (formulir) {
        formulir.removeAttribute('data-waktu-kirim');
    });

    Array.prototype.forEach.call(document.querySelectorAll('button.is-loading'), function (tombol) {
        tombol.classList.remove('is-loading');
        tombol.disabled = false;
        if (tombol.dataset.labelAwal !== undefined) {
            tombol.innerHTML = tombol.dataset.labelAwal;
        }
    });
});

/* ============================================================
   07. SALIN TIKET / TEKS
   ------------------------------------------------------------
   Dipakai di halaman sukses buat laporan dan detail laporan.
   ============================================================ */

/**
 * Salin teks ke clipboard. Kalau Clipboard API tidak tersedia
 * (mis. situs dibuka lewat HTTP biasa), pakai textarea sementara.
 *
 * @param {string} teks
 * @returns {Promise<void>}
 */
function salinKeClipboard(teks) {
    function salinDenganTextarea() {
        return new Promise(function (resolve, reject) {
            const areaSementara = document.createElement('textarea');
            areaSementara.value = teks;
            areaSementara.setAttribute('readonly', '');
            areaSementara.style.position = 'fixed';
            areaSementara.style.top = '0';
            areaSementara.style.left = '0';
            areaSementara.style.opacity = '0';
            document.body.appendChild(areaSementara);

            areaSementara.select();
            areaSementara.setSelectionRange(0, areaSementara.value.length);

            let berhasil = false;
            try {
                berhasil = document.execCommand && document.execCommand('copy');
            } catch (kesalahan) {
                berhasil = false;
            }
            areaSementara.remove();

            if (berhasil) resolve();
            else reject(new Error('Penyalinan tidak didukung browser.'));
        });
    }

    if (navigator.clipboard && navigator.clipboard.writeText) {
        return navigator.clipboard.writeText(teks).catch(salinDenganTextarea);
    }
    return salinDenganTextarea();
}

/**
 * Salin nomor tiket dari elemen tertentu.
 * Dipanggil dari tombol "Salin Tiket" (onclick="salinTiket()").
 *
 * @param {string} idElemenTiket  id elemen yang berisi nomor tiket.
 */
function salinTiket(idElemenTiket = 'ticket-num') {
    const elemenTiket = document.getElementById(idElemenTiket);
    const teksTiket = elemenTiket ? elemenTiket.innerText.trim() : '';

    if (!teksTiket) {
        showToast('Tiket tidak ditemukan.', 'error');
        return;
    }

    salinKeClipboard(teksTiket)
        .then(function () {
            showToast('Tiket disalin: ' + teksTiket, 'success');
        })
        .catch(function () {
            showToast('Gagal menyalin tiket.', 'error');
        });
}

/**
 * Salin teks apa pun (dipakai untuk tautan/laporan).
 *
 * @param {string} teks
 */
function salinTeks(teks) {
    const isiTeks = String(teks == null ? '' : teks);
    if (!isiTeks) {
        showToast('Tidak ada teks untuk disalin.', 'error');
        return;
    }

    salinKeClipboard(isiTeks)
        .then(function () {
            showToast('Disalin: ' + isiTeks, 'success');
        })
        .catch(function () {
            showToast('Gagal menyalin.', 'error');
        });
}

/* ============================================================
   08. DIALOG KONFIRMASI — pengganti confirm() bawaan browser
   ------------------------------------------------------------
   Muncul sebagai toast di kanan atas dengan dua tombol.
   Mengembalikan Promise<boolean>:
   - true  = pengguna memilih tombol "Ya"
   - false = pengguna memilih "Batal", klik di luar, atau Esc
   ============================================================ */

let nomorUrutKonfirmasi = 0;

/**
 * Tampilkan konfirmasi tanpa memblokir halaman.
 *
 * @param {string} pesan
 * @param {{okLabel?:string, cancelLabel?:string, type?:string}} opsi
 * @returns {Promise<boolean>}
 */
function showConfirm(pesan, opsi) {
    const pilihan = opsi || {};
    const labelYa = pilihan.okLabel || 'Ya, lanjutkan';
    const labelBatal = pilihan.cancelLabel || 'Batal';
    const jenis = pilihan.type || 'info';

    let wadahToast = document.querySelector('.toast-container');
    if (!wadahToast) {
        wadahToast = document.createElement('div');
        wadahToast.className = 'toast-container';
        wadahToast.setAttribute('role', 'status');
        wadahToast.setAttribute('aria-live', 'polite');
        document.body.appendChild(wadahToast);
    }

    return new Promise(function (resolve) {
        const fokusSebelumnya = document.activeElement;
        let sudahSelesai = false;

        nomorUrutKonfirmasi += 1;
        const idPesanKonfirmasi = 'toast-konfirmasi-pesan-' + nomorUrutKonfirmasi;

        const kartuKonfirmasi = document.createElement('div');
        kartuKonfirmasi.className = 'toast toast-' + jenis + ' toast-confirm';
        kartuKonfirmasi.setAttribute('role', 'alertdialog');
        kartuKonfirmasi.setAttribute('aria-label', 'Konfirmasi tindakan');

        const isiPesan = document.createElement('span');
        isiPesan.id = idPesanKonfirmasi;
        isiPesan.textContent = String(pesan == null ? '' : pesan);
        kartuKonfirmasi.setAttribute('aria-describedby', idPesanKonfirmasi);

        const wadahTombol = document.createElement('span');
        wadahTombol.className = 'toast-confirm-actions';

        const tombolBatal = document.createElement('button');
        tombolBatal.type = 'button';
        tombolBatal.className = 'btn btn-sm btn-outline toast-confirm-cancel';
        tombolBatal.textContent = labelBatal;

        const tombolYa = document.createElement('button');
        tombolYa.type = 'button';
        tombolYa.className = 'btn btn-sm btn-primary toast-confirm-ok';
        tombolYa.textContent = labelYa;

        wadahTombol.appendChild(tombolBatal);
        wadahTombol.appendChild(tombolYa);
        kartuKonfirmasi.appendChild(isiPesan);
        kartuKonfirmasi.appendChild(wadahTombol);

        /**
         * Selesaikan dialog satu kali saja, lepas semua listener,
         * lalu kembalikan fokus ke elemen yang diklik sebelumnya.
         */
        function selesaikanKonfirmasi(hasil) {
            if (sudahSelesai) return;
            sudahSelesai = true;

            // Listener Esc WAJIB dilepas. Kalau tidak, listener menumpuk
            // setiap kali dialog dibuka dan tetap hidup setelah dialog hilang.
            document.removeEventListener('keydown', saatTombolDitekan, true);
            tombolYa.removeEventListener('click', saatSetuju);
            tombolBatal.removeEventListener('click', saatBatal);

            kartuKonfirmasi.classList.add('toast-out');
            window.setTimeout(function () {
                kartuKonfirmasi.remove();
            }, 300);

            if (fokusSebelumnya && typeof fokusSebelumnya.focus === 'function') {
                fokusSebelumnya.focus();
            }
            resolve(hasil);
        }

        function saatSetuju() {
            selesaikanKonfirmasi(true);
        }

        function saatBatal() {
            selesaikanKonfirmasi(false);
        }

        function saatTombolDitekan(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                selesaikanKonfirmasi(false);
            }
        }

        tombolYa.addEventListener('click', saatSetuju);
        tombolBatal.addEventListener('click', saatBatal);

        // Klik di area toast selain tombol = batal (tidak mengirim apa pun).
        kartuKonfirmasi.addEventListener('click', function (e) {
            if (!e.target.closest || !e.target.closest('button')) saatBatal();
        });

        // Esc = batal. Ditangkap lebih dulu supaya tidak bentrok dengan
        // dropdown/menu lain di halaman.
        document.addEventListener('keydown', saatTombolDitekan, true);

        wadahToast.appendChild(kartuKonfirmasi);
        tombolYa.focus();
    });
}

/* ============================================================
   09. DIALOG ISIAN TEKS — pengganti prompt() bawaan browser
   ------------------------------------------------------------
   Mengembalikan Promise<string|null>:
   - string = teks yang disimpan
   - null   = dibatalkan
   ============================================================ */

let nomorUrutPrompt = 0;

/**
 * Tampilkan dialog isian teks.
 *
 * @param {string} judulPrompt
 * @param {string|null} nilaiAwal
 * @param {{maxlength?:number, okLabel?:string, cancelLabel?:string}} opsi
 * @returns {Promise<string|null>}
 */
function showPrompt(judulPrompt, nilaiAwal, opsi) {
    const pilihan = opsi || {};
    const batasKarakter = Number(pilihan.maxlength) || 60;
    const labelSimpan = pilihan.okLabel || 'Simpan';
    const labelBatal = pilihan.cancelLabel || 'Batal';

    return new Promise(function (resolve) {
        nomorUrutPrompt += 1;
        const idJudulPrompt = 'prompt-judul-' + nomorUrutPrompt;

        const pembungkusPrompt = document.createElement('div');
        pembungkusPrompt.className = 'prompt-modal';
        pembungkusPrompt.innerHTML =
            '<div class="prompt-modal-backdrop" data-prompt-batal></div>' +
            '<div class="prompt-modal-box" role="dialog" aria-modal="true" aria-labelledby="' + idJudulPrompt + '">' +
                '<h3 class="prompt-modal-title" id="' + idJudulPrompt + '"></h3>' +
                '<input type="text" class="prompt-modal-input" autocomplete="off">' +
                '<div class="prompt-modal-actions">' +
                    '<button type="button" class="btn btn-outline btn-sm prompt-modal-cancel" data-prompt-batal></button>' +
                    '<button type="button" class="btn btn-primary btn-sm prompt-modal-ok" data-prompt-ok></button>' +
                '</div>' +
            '</div>';

        const kotakPrompt = pembungkusPrompt.querySelector('.prompt-modal-box');
        const inputPrompt = pembungkusPrompt.querySelector('.prompt-modal-input');
        const judulPromptEl = pembungkusPrompt.querySelector('.prompt-modal-title');
        const tombolBatal = pembungkusPrompt.querySelector('.prompt-modal-cancel');
        const tombolSimpan = pembungkusPrompt.querySelector('.prompt-modal-ok');

        judulPromptEl.textContent = String(judulPrompt == null ? '' : judulPrompt);
        tombolBatal.textContent = labelBatal;
        tombolSimpan.textContent = labelSimpan;

        inputPrompt.value = nilaiAwal == null ? '' : String(nilaiAwal);
        inputPrompt.maxLength = batasKarakter;
        // Dialog sudah punya judul, tetapi input butuh nama sendiri
        // supaya pembaca layar tahu kolom ini untuk apa.
        inputPrompt.setAttribute('aria-label', judulPromptEl.textContent);

        const fokusSebelumnya = document.activeElement;
        let sudahSelesai = false;

        /**
         * Tutup dialog satu kali, lepas listener, kembalikan fokus.
         *
         * @param {string|null} hasil
         */
        function tutupPrompt(hasil) {
            if (sudahSelesai) return;
            sudahSelesai = true;

            document.removeEventListener('keydown', saatTombolPromptDitekan, true);
            pembungkusPrompt.remove();

            if (fokusSebelumnya && typeof fokusSebelumnya.focus === 'function') {
                fokusSebelumnya.focus();
            }
            resolve(hasil);
        }

        function simpanPrompt() {
            const teksBaru = inputPrompt.value.trim();
            if (teksBaru === '') {
                inputPrompt.focus();
                return;
            }
            tutupPrompt(teksBaru);
        }

        function saatTombolPromptDitekan(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                tutupPrompt(null);
                return;
            }

            if (e.key === 'Enter' && e.target === inputPrompt) {
                e.preventDefault();
                simpanPrompt();
                return;
            }

            // Fokus dikurung di dalam dialog selama dialog terbuka.
            if (e.key === 'Tab') {
                const daftarFokus = kotakPrompt.querySelectorAll('input, button');
                const fokusPertama = daftarFokus[0];
                const fokusTerakhir = daftarFokus[daftarFokus.length - 1];

                if (e.shiftKey && document.activeElement === fokusPertama) {
                    e.preventDefault();
                    fokusTerakhir.focus();
                } else if (!e.shiftKey && document.activeElement === fokusTerakhir) {
                    e.preventDefault();
                    fokusPertama.focus();
                }
            }
        }

        pembungkusPrompt.addEventListener('click', function (e) {
            if (e.target.closest('[data-prompt-ok]')) simpanPrompt();
            else if (e.target.closest('[data-prompt-batal]')) tutupPrompt(null);
        });

        document.addEventListener('keydown', saatTombolPromptDitekan, true);
        document.body.appendChild(pembungkusPrompt);
        inputPrompt.focus();
        inputPrompt.select();
    });
}

/* ============================================================
   10. UBAH NAMA KATEGORI (form.js-ubah-kategori)
   ------------------------------------------------------------
   Dulu memakai prompt() bawaan browser. Sekarang memakai
   showPrompt() supaya tampilannya sama dengan dialog lain.
   Form asli tetap dikirim setelah nama baru diisi.
   ============================================================ */

document.addEventListener('submit', function tanganiUbahKategori(e) {
    const formulir = e.target;
    if (!(formulir instanceof HTMLFormElement)) return;
    if (!formulir.classList.contains('js-ubah-kategori')) return;

    e.preventDefault();

    const inputNamaKategori = formulir.querySelector('[name="nama"]');
    if (!inputNamaKategori) return;

    showPrompt('Nama kategori baru', formulir.getAttribute('data-nama') || '', { maxlength: 60 })
        .then(function (namaBaru) {
            if (namaBaru === null) return;

            inputNamaKategori.value = namaBaru;

            // Hapus penanda supaya form tidak memunculkan dialog lagi
            // saat dikirim ulang.
            formulir.classList.remove('js-ubah-kategori');

            if (typeof formulir.requestSubmit === 'function') formulir.requestSubmit();
            else formulir.submit();
        });
}, true);

/* ============================================================
   11. UBAH confirm() BAWAAN PADA FORM & LINK
   ------------------------------------------------------------
   Banyak halaman lama masih memakai:
     onsubmit="return confirm('...')"
     onclick="return confirm('...')"
   Kode di bawah menangkap event tersebut, menampilkan showConfirm(),
   lalu mengirim form / membuka link hanya jika pengguna setuju.
   ============================================================ */

document.addEventListener('submit', function ubahKonfirmasiFormKeToast(e) {
    const formulir = e.target;
    if (!(formulir instanceof HTMLFormElement)) return;

    // Submit kedua saat dialog masih terbuka: tahan, jangan kirim dua kali.
    if (formulir.dataset.konfirmasiTerbuka === '1') {
        e.preventDefault();
        return;
    }

    // Submit lanjutan setelah pengguna menekan "Ya": izinkan lewat.
    if (formulir.dataset.konfirmasiDisetujui === '1') {
        delete formulir.dataset.konfirmasiDisetujui;
        return;
    }

    const atributOnsubmit = formulir.getAttribute('onsubmit');
    if (!atributOnsubmit || atributOnsubmit.indexOf('confirm(') === -1) return;

    // Ambil pesan dari dalam confirm('...') atau confirm("...").
    const cocokPesan = atributOnsubmit.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
    const pesanKonfirmasi = cocokPesan
        ? cocokPesan[2].replace(/\\'/g, "'").replace(/\\"/g, '"')
        : 'Yakin lanjutkan?';

    // Simpan tombol yang benar-benar diklik. requestSubmit() tanpa argumen
    // tidak membawa name/value tombol, padahal beberapa form mengandalkannya
    // (mis. tombol "Anonim" di detail laporan).
    const tombolYangDiklik = (e.submitter && e.submitter.type === 'submit') ? e.submitter : null;

    e.preventDefault();
    formulir.dataset.konfirmasiTerbuka = '1';

    // Atribut onsubmit harus dilepas SEBELUM event sampai ke form.
    // Kalau tidak, confirm() bawaan browser ikut muncul di belakang toast.
    formulir.removeAttribute('onsubmit');

    showConfirm(pesanKonfirmasi, { okLabel: 'Ya', cancelLabel: 'Batal', type: 'error' })
        .then(function (setuju) {
            delete formulir.dataset.konfirmasiTerbuka;

            if (!setuju) {
                // Batal: kembalikan handler, form tidak dikirim.
                formulir.setAttribute('onsubmit', atributOnsubmit);
                return;
            }

            // Izinkan satu submit berikutnya melewati pemeriksaan konfirmasi.
            formulir.dataset.konfirmasiDisetujui = '1';

            if (typeof formulir.requestSubmit === 'function') {
                // Kalau isian ternyata tidak valid, requestSubmit() tidak
                // mengirim form. Batalkan izin submit & pasang lagi handler
                // konfirmasi supaya percobaan berikutnya tetap aman.
                formulir.addEventListener('invalid', function pulihkanHandlerJikaValidasiGagal() {
                    delete formulir.dataset.konfirmasiDisetujui;
                    formulir.setAttribute('onsubmit', atributOnsubmit);
                }, { once: true, capture: true });

                formulir.requestSubmit(tombolYangDiklik || undefined);

                // Jaring aman kalau browser tidak memicu event 'invalid'.
                window.setTimeout(function () {
                    if (!document.contains(formulir)) return;
                    if (formulir.dataset.konfirmasiDisetujui !== '1') return;
                    delete formulir.dataset.konfirmasiDisetujui;
                    formulir.setAttribute('onsubmit', atributOnsubmit);
                }, 800);
            } else {
                delete formulir.dataset.konfirmasiDisetujui;
                formulir.submit();
            }
        });
}, true);

document.addEventListener('click', function ubahKonfirmasiLinkKeToast(e) {
    // Klik kedua pada link yang konfirmasinya masih terbuka:
    // tahan dulu, jangan langsung membuka tujuannya.
    const tautanSedangDikonfirmasi = e.target.closest
        ? e.target.closest('a[data-konfirmasi-terbuka="1"]')
        : null;
    if (tautanSedangDikonfirmasi) {
        e.preventDefault();
        return;
    }

    const tautan = e.target.closest ? e.target.closest('a[onclick*="confirm("]') : null;
    if (!tautan) return;

    const atributOnclick = tautan.getAttribute('onclick');
    if (!atributOnclick || atributOnclick.indexOf('confirm(') === -1) return;

    e.preventDefault();

    const cocokPesan = atributOnclick.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
    const pesanKonfirmasi = cocokPesan
        ? cocokPesan[2].replace(/\\'/g, "'").replace(/\\"/g, '"')
        : 'Yakin lanjutkan?';

    const alamatTujuan = tautan.getAttribute('href');

    // Lepas onclick SEBELUM event sampai ke link, supaya confirm()
    // bawaan browser tidak muncul di belakang toast.
    tautan.removeAttribute('onclick');
    tautan.dataset.konfirmasiTerbuka = '1';

    showConfirm(pesanKonfirmasi, { okLabel: 'Ya', cancelLabel: 'Batal', type: 'error' })
        .then(function (setuju) {
            delete tautan.dataset.konfirmasiTerbuka;

            // Pasang lagi onclick-nya lebih dulu. Kalau navigasi gagal
            // atau link tidak punya tujuan, klik berikutnya tetap aman.
            tautan.setAttribute('onclick', atributOnclick);

            if (setuju && alamatTujuan && alamatTujuan !== '#') {
                window.location.href = alamatTujuan;
            }
        });
}, true);

/* ============================================================
   12. DROPDOWN NAVBAR (lonceng notifikasi & avatar)
   ------------------------------------------------------------
   Tombol membawa data-dropdown-btn="nama".
   Menu membawa data-dropdown-menu="nama" dan kelas .open.
   ============================================================ */

/**
 * Tutup semua dropdown yang sedang terbuka.
 *
 * @param {HTMLElement|null} dropdownDikecualikan
 */
function tutupSemuaDropdown(dropdownDikecualikan) {
    Array.prototype.forEach.call(document.querySelectorAll('.dropdown-menu.open'), function (menu) {
        if (menu !== dropdownDikecualikan) menu.classList.remove('open');
    });
}

document.addEventListener('click', function tanganiKlikDropdown(e) {
    const tombolDropdown = e.target.closest ? e.target.closest('[data-dropdown-btn]') : null;

    if (tombolDropdown) {
        const namaDropdown = tombolDropdown.getAttribute('data-dropdown-btn');
        const menuDropdown = document.querySelector('[data-dropdown-menu="' + namaDropdown + '"]');
        if (!menuDropdown) return;

        const sedangTerbuka = menuDropdown.classList.contains('open');
        tutupSemuaDropdown();

        // Kalau sebelumnya tertutup, buka. Kalau terbuka, biarkan tertutup.
        if (!sedangTerbuka) menuDropdown.classList.add('open');
        return;
    }

    // Klik di luar menu = tutup semua.
    if (!e.target.closest || !e.target.closest('.dropdown-menu')) {
        tutupSemuaDropdown();
    }
});

document.addEventListener('keydown', function tanganiEscDropdown(e) {
    if (e.key === 'Escape') tutupSemuaDropdown();
});

/* ============================================================
   13. TEMA TERANG / GELAP / AUTO
   ------------------------------------------------------------
   Disimpan di localStorage dengan nama 'sapa-theme':
   - 'light' = selalu terang
   - 'dark'  = selalu gelap
   - 'auto'  = ikut pengaturan sistem perangkat
   ============================================================ */

/** Ambil tema pilihan pengguna dari localStorage. */
function temaAktif() {
    try {
        return localStorage.getItem('sapa-theme') || 'auto';
    } catch (kesalahan) {
        return 'auto';
    }
}

/**
 * Tentukan tema yang benar-benar dipakai.
 * Kalau pilihan 'auto', baca preferensi sistem.
 */
function temaEfektif() {
    const temaPilihan = temaAktif();
    if (temaPilihan === 'dark') return 'dark';
    if (temaPilihan === 'light') return 'light';

    return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
        ? 'dark'
        : 'light';
}

/** Terapkan tema ke <html data-theme="...">. */
function terapkanTema() {
    document.documentElement.setAttribute('data-theme', temaEfektif());
}

/**
 * Simpan pilihan tema, lalu terapkan.
 *
 * @param {string} mode 'light' | 'dark' | 'auto'
 * @param {boolean} animasi Apakah transisi halus dipakai?
 */
function setTheme(mode, animasi) {
    if (['light', 'dark', 'auto'].indexOf(mode) === -1) mode = 'auto';

    try {
        localStorage.setItem('sapa-theme', mode);
    } catch (kesalahan) {
        // Mode privat / localStorage diblokir: tema tetap diterapkan
        // untuk halaman ini, hanya tidak tersimpan.
    }

    function terapkanDanSinkronkan() {
        terapkanTema();
        sinkronkanPilihanTema();
    }

    const kurangiGerakan = window.matchMedia
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (animasi && !kurangiGerakan && typeof document.startViewTransition === 'function') {
        let sudahDiterapkan = false;
        function terapkanSekali() {
            if (sudahDiterapkan) return;
            sudahDiterapkan = true;
            terapkanDanSinkronkan();
        }

        document.startViewTransition(terapkanSekali);

        // Jaring aman: kalau callback transisi tertunda, tema tetap berganti.
        window.setTimeout(terapkanSekali, 150);
    } else {
        terapkanDanSinkronkan();
    }
}

/** Tombol matahari/bulan di navbar: ganti terang <-> gelap. */
function toggleTheme() {
    setTheme(temaEfektif() === 'dark' ? 'light' : 'dark', true);
}

/** Tandai kartu tema yang aktif di halaman Pengaturan. */
function sinkronkanPilihanTema() {
    const temaSekarang = temaAktif();
    Array.prototype.forEach.call(document.querySelectorAll('[data-theme-opt]'), function (pilihan) {
        pilihan.classList.toggle('active', pilihan.getAttribute('data-theme-opt') === temaSekarang);
    });
}

/** Tampilkan/sembunyikan angka merah di lonceng notifikasi. */
function sinkronkanBadgeNotifikasi() {
    let tampilkanBadge = true;
    try {
        tampilkanBadge = localStorage.getItem('sapa-show-badge') !== '0';
    } catch (kesalahan) {
        tampilkanBadge = true;
    }

    const badgeNotifikasi = document.getElementById('nav-notif-badge');
    if (badgeNotifikasi) badgeNotifikasi.style.display = tampilkanBadge ? '' : 'none';

    const saklarPreferensi = document.getElementById('pref-badge');
    if (saklarPreferensi) saklarPreferensi.checked = tampilkanBadge;
}

/**
 * Simpan preferensi badge dari checkbox di halaman Pengaturan.
 * Dipanggil dari onchange="toggleBadgePref(this)".
 *
 * @param {HTMLInputElement} checkbox
 */
function toggleBadgePref(checkbox) {
    try {
        localStorage.setItem('sapa-show-badge', checkbox.checked ? '1' : '0');
    } catch (kesalahan) {
        // localStorage diblokir: preferensi hanya berlaku di halaman ini.
    }
    sinkronkanBadgeNotifikasi();
}

jalankanSaatDOMSiap(function siapkanTemaDanPreferensi() {
    terapkanTema();
    sinkronkanPilihanTema();
    sinkronkanBadgeNotifikasi();

    // Kalau pilihan 'auto', ikuti perubahan tema sistem secara langsung.
    if (window.matchMedia) {
        const mediaPreferensiGelap = window.matchMedia('(prefers-color-scheme: dark)');
        const saatPreferensiBerubah = function () {
            if (temaAktif() === 'auto') terapkanTema();
        };

        if (mediaPreferensiGelap.addEventListener) {
            mediaPreferensiGelap.addEventListener('change', saatPreferensiBerubah);
        } else if (mediaPreferensiGelap.addListener) {
            // Browser lama (Safari < 14).
            mediaPreferensiGelap.addListener(saatPreferensiBerubah);
        }
    }

    // Klik kartu pilihan tema di halaman Pengaturan.
    Array.prototype.forEach.call(document.querySelectorAll('[data-theme-opt]'), function (pilihan) {
        pilihan.addEventListener('click', function () {
            setTheme(pilihan.getAttribute('data-theme-opt'), true);
        });
    });
});

/* ============================================================
   14. TOMBOL KEMBALI KE ATAS
   ------------------------------------------------------------
   Tombol #scrollTop muncul setelah pengguna menggulir 320 px,
   lalu menggulir halus ke atas saat diklik.
   ============================================================ */

jalankanSaatDOMSiap(function siapkanTombolKembaliKeAtas() {
    const tombolKeAtas = document.getElementById('scrollTop');
    if (!tombolKeAtas) return;

    let sedangMenungguFrame = false;

    function perbaruiVisibilitasTombol() {
        tombolKeAtas.classList.toggle('show', window.scrollY > 320);
        sedangMenungguFrame = false;
    }

    // Scroll bisa memicu puluhan event per detik. requestAnimationFrame
    // membuat pembacaan scroll hanya dilakukan sekali per frame.
    window.addEventListener('scroll', function () {
        if (sedangMenungguFrame) return;
        window.requestAnimationFrame(perbaruiVisibilitasTombol);
        sedangMenungguFrame = true;
    }, { passive: true });

    perbaruiVisibilitasTombol();

    tombolKeAtas.addEventListener('click', function () {
        const kurangiGerakan = window.matchMedia
            && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        window.scrollTo({
            top: 0,
            behavior: kurangiGerakan ? 'auto' : 'smooth'
        });
    });
});

/* ============================================================
   15. DIAGRAM LAPORAN
   ------------------------------------------------------------
   HTML diagram membawa:
   - data-chart           = wadah diagram
   - data-chart-tip       = batang/titik yang bisa disorot
   - data-label           = nama kategori
   - data-value           = jumlah laporan
   - data-pct             = persentase

   Fungsi di sini:
   - menampilkan tooltip saat hover / fokus keyboard
   - memilih batang saat diklik / Enter / Spasi
   - menandai diagram sudah terlihat supaya animasi CSS berjalan
   ============================================================ */

jalankanSaatDOMSiap(function siapkanDiagramLaporan() {
    const semuaDiagram = document.querySelectorAll('[data-chart]');
    if (!semuaDiagram.length) return;

    const kurangiGerakan = window.matchMedia
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Satu tooltip dipakai ulang oleh semua diagram.
    const kotakTooltip = document.createElement('div');
    kotakTooltip.className = 'chart-tooltip';
    kotakTooltip.setAttribute('role', 'status');
    kotakTooltip.setAttribute('aria-live', 'polite');
    document.body.appendChild(kotakTooltip);

    /**
     * Isi tooltip dari data-* pada batang/titik.
     *
     * @param {HTMLElement} titikDiagram
     */
    function isiTooltip(titikDiagram) {
        kotakTooltip.textContent = '';

        const labelKategori = document.createElement('strong');
        labelKategori.textContent = titikDiagram.getAttribute('data-label') || '';

        const jumlahLaporan = document.createTextNode(
            ' · ' + (titikDiagram.getAttribute('data-value') || '0') + ' laporan'
        );

        const persentase = document.createElement('span');
        persentase.className = 'tip-pct';
        persentase.textContent = '(' + (titikDiagram.getAttribute('data-pct') || '0') + '%)';

        kotakTooltip.appendChild(labelKategori);
        kotakTooltip.appendChild(jumlahLaporan);
        kotakTooltip.appendChild(persentase);
    }

    /**
     * Letakkan tooltip di dekat kursor, tanpa keluar layar.
     *
     * @param {number} posisiX
     * @param {number} posisiY
     */
    function posisikanTooltip(posisiX, posisiY) {
        const jarakTepi = 8;
        const lebarTooltip = kotakTooltip.offsetWidth;
        const tinggiTooltip = kotakTooltip.offsetHeight;

        const kiri = Math.min(
            Math.max(posisiX, lebarTooltip / 2 + jarakTepi),
            window.innerWidth - lebarTooltip / 2 - jarakTepi
        );

        const atas = posisiY - tinggiTooltip - 14;
        const bawah = posisiY + 14;

        if (atas < jarakTepi && bawah + tinggiTooltip < window.innerHeight - jarakTepi) {
            kotakTooltip.classList.add('below');
        } else {
            kotakTooltip.classList.remove('below');
        }

        kotakTooltip.style.left = kiri + 'px';
        kotakTooltip.style.top = posisiY + 'px';
    }

    function tampilkanTooltip(titikDiagram, posisiX, posisiY) {
        isiTooltip(titikDiagram);
        kotakTooltip.classList.add('show');
        posisikanTooltip(posisiX, posisiY);
    }

    function sembunyikanTooltip() {
        kotakTooltip.classList.remove('show');
    }

    /**
     * Sorot semua titik dengan label yang sama (mis. semua batang "Sarana").
     *
     * @param {HTMLElement} diagram
     * @param {string|null} labelAktif
     */
    function tandaiTitikAktif(diagram, labelAktif) {
        const adaLabelAktif = labelAktif !== null && labelAktif !== undefined;

        Array.prototype.forEach.call(diagram.querySelectorAll('[data-chart-tip]'), function (titik) {
            const labelSama = titik.getAttribute('data-label') === labelAktif;
            titik.classList.toggle('is-active', adaLabelAktif && labelSama);
        });

        diagram.classList.toggle('has-active', adaLabelAktif);
    }

    /**
     * Pilih / lepas pilihan satu titik diagram.
     * Klik titik yang sudah terpilih akan melepas pilihan.
     *
     * @param {HTMLElement} diagram
     * @param {HTMLElement} titikDiagram
     */
    function pilihTitikDiagram(diagram, titikDiagram) {
        const labelTitik = titikDiagram.getAttribute('data-label');
        const sudahDipilih = titikDiagram.classList.contains('is-selected');

        Array.prototype.forEach.call(diagram.querySelectorAll('[data-chart-tip]'), function (titik) {
            const labelSama = titik.getAttribute('data-label') === labelTitik;
            const jadikanTerpilih = !sudahDipilih && labelSama;

            titik.classList.toggle('is-selected', jadikanTerpilih);
            if (titik.hasAttribute('aria-pressed')) {
                titik.setAttribute('aria-pressed', jadikanTerpilih ? 'true' : 'false');
            }
        });
    }

    // Animasi masuk diagram. Kalau pengguna minta gerakan minimal,
    // diagram langsung ditampilkan tanpa animasi.
    if (!kurangiGerakan && 'IntersectionObserver' in window) {
        const pengamatDiagram = new IntersectionObserver(function (daftarEntry) {
            daftarEntry.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                pengamatDiagram.unobserve(entry.target);
            });
        }, { threshold: 0.2 });

        Array.prototype.forEach.call(semuaDiagram, function (diagram) {
            pengamatDiagram.observe(diagram);
        });
    } else {
        Array.prototype.forEach.call(semuaDiagram, function (diagram) {
            diagram.classList.add('is-visible');
        });
    }

    // Jaring aman: diagram yang sudah ada di layar saat load tetap tampil
    // meski IntersectionObserver terlambat memberi tahu.
    window.setTimeout(function () {
        Array.prototype.forEach.call(semuaDiagram, function (diagram) {
            if (diagram.classList.contains('is-visible')) return;
            const posisi = diagram.getBoundingClientRect();
            if (posisi.top < window.innerHeight && posisi.bottom > 0) {
                diagram.classList.add('is-visible');
            }
        });
    }, 150);

    Array.prototype.forEach.call(semuaDiagram, function (diagram) {
        Array.prototype.forEach.call(diagram.querySelectorAll('[data-chart-tip]'), function (titikDiagram) {
            // Mouse masuk: sorot batang + tampilkan tooltip.
            titikDiagram.addEventListener('mouseenter', function (e) {
                tandaiTitikAktif(diagram, titikDiagram.getAttribute('data-label'));
                tampilkanTooltip(titikDiagram, e.clientX, e.clientY);
            });

            // Mouse bergerak: tooltip ikut kursor.
            titikDiagram.addEventListener('mousemove', function (e) {
                if (kotakTooltip.classList.contains('show')) {
                    posisikanTooltip(e.clientX, e.clientY);
                }
            });

            titikDiagram.addEventListener('mouseleave', function () {
                tandaiTitikAktif(diagram, null);
                sembunyikanTooltip();
            });

            // Fokus keyboard: tooltip muncul di atas batang.
            titikDiagram.addEventListener('focus', function () {
                tandaiTitikAktif(diagram, titikDiagram.getAttribute('data-label'));
                const posisi = titikDiagram.getBoundingClientRect();
                tampilkanTooltip(titikDiagram, posisi.left + posisi.width / 2, posisi.top - 2);
            });

            titikDiagram.addEventListener('blur', function () {
                tandaiTitikAktif(diagram, null);
                sembunyikanTooltip();
            });

            // Klik: pilih / lepas pilihan.
            titikDiagram.addEventListener('click', function (e) {
                e.stopPropagation();
                pilihTitikDiagram(diagram, titikDiagram);

                if (!titikDiagram.classList.contains('is-selected')) {
                    tandaiTitikAktif(diagram, null);
                    sembunyikanTooltip();
                    return;
                }

                const posisi = titikDiagram.getBoundingClientRect();
                const posisiX = e.clientX || (posisi.left + posisi.width / 2);
                const posisiY = e.clientY || (posisi.top - 2);

                tandaiTitikAktif(diagram, titikDiagram.getAttribute('data-label'));
                tampilkanTooltip(titikDiagram, posisiX, posisiY);
            });

            // Enter / Spasi = pilih, Esc = lepas sorotan.
            titikDiagram.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    pilihTitikDiagram(diagram, titikDiagram);

                    if (!titikDiagram.classList.contains('is-selected')) {
                        tandaiTitikAktif(diagram, null);
                        sembunyikanTooltip();
                    }
                }

                if (e.key === 'Escape') {
                    tandaiTitikAktif(diagram, null);
                    sembunyikanTooltip();
                }
            });
        });
    });

    // Sentuh / klik di luar diagram: lepas sorotan & tutup tooltip.
    document.addEventListener('pointerdown', function (e) {
        if (!e.target.closest || !e.target.closest('[data-chart-tip]')) {
            Array.prototype.forEach.call(semuaDiagram, function (diagram) {
                tandaiTitikAktif(diagram, null);
            });
        }
    }, true);

    document.addEventListener('click', function (e) {
        if (!e.target.closest || !e.target.closest('[data-chart-tip]')) sembunyikanTooltip();
    });

    window.addEventListener('scroll', sembunyikanTooltip, { passive: true });
});

/* ============================================================
   16. ANIMASI & INTERAKSI GLOBAL
   ------------------------------------------------------------
   Semua efek di bagian ini bersifat dekoratif. Kalau pengguna
   mengaktifkan "prefers-reduced-motion", efek gerak dimatikan
   dan konten tetap langsung terlihat.
   ============================================================ */

(function siapkanAnimasiGlobal() {
    'use strict';

    const kurangiGerakan = window.matchMedia
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- 16a. Progress bar + navbar saat scroll ---------- */
    function inisialisasiUIScroll() {
        const navigasi = document.querySelector('.navbar');
        const barProgres = document.getElementById('scroll-progress-bar');

        function perbaruiPosisiScroll() {
            const posisiY = window.scrollY || document.documentElement.scrollTop || 0;

            if (navigasi) navigasi.classList.toggle('is-scrolled', posisiY > 6);

            if (barProgres) {
                const sisaScroll = document.documentElement.scrollHeight - window.innerHeight;
                const progres = sisaScroll > 0
                    ? Math.min(1, Math.max(0, posisiY / sisaScroll))
                    : 0;
                barProgres.style.transform = 'scaleX(' + progres + ')';
            }
        }

        window.addEventListener('scroll', perbaruiPosisiScroll, { passive: true });
        window.addEventListener('resize', perbaruiPosisiScroll, { passive: true });
        window.addEventListener('load', perbaruiPosisiScroll);
        window.addEventListener('pageshow', perbaruiPosisiScroll);
        perbaruiPosisiScroll();
    }

    /* ---------- 16b. Scroll reveal + stagger ---------- */
    function inisialisasiReveal() {
        if (kurangiGerakan) return;

        // Elemen-elemen ini akan muncul halus saat masuk layar.
        const selektorReveal = [
            '.page-head',
            '.hero-text', '.hero-card',
            '.section-title', '.section-sub',
            '.card', '.chart-card',
            '.stat-item', '.stat-card',
            '.step-card', '.kategori-card',
            '.user-card', '.notif-card',
            '.faq-item', '.guide-card',
            '.track-result', '.profile-head',
            '.empty-state', '.auth-split',
            '.timeline-item', '.chat-item'
        ].join(',');

        const elemenSudahDidaftarkan = new Set();
        const daftarElemenReveal = [];

        Array.prototype.forEach.call(document.querySelectorAll(selektorReveal), function (elemen) {
            if (elemenSudahDidaftarkan.has(elemen)) return;
            if (elemen.closest('[hidden]')) return;
            elemenSudahDidaftarkan.add(elemen);
            daftarElemenReveal.push(elemen);
        });

        if (!daftarElemenReveal.length) return;

        daftarElemenReveal.forEach(function (elemen) {
            elemen.classList.add('reveal');

            const induk = elemen.parentElement;
            if (!induk) return;

            // Beri jeda bertingkat antar elemen bersaudara (stagger),
            // supaya tidak muncul semua serentak.
            const saudaraReveal = Array.prototype.filter.call(induk.children, function (anak) {
                return anak.classList.contains('reveal');
            });
            const urutan = saudaraReveal.indexOf(elemen);
            if (urutan > 0) {
                elemen.style.setProperty('--reveal-delay', Math.min(urutan, 6) * 55 + 'ms');
            }
        });

        function tampilkanSemuaElemen() {
            daftarElemenReveal.forEach(function (elemen) {
                elemen.classList.add('is-revealed');
            });
        }

        function periksaElemenDiLayar(ambang) {
            const batasLayar = window.innerHeight * (ambang || 1.1);

            daftarElemenReveal.forEach(function (elemen) {
                if (elemen.classList.contains('is-revealed')) return;
                const posisi = elemen.getBoundingClientRect();
                if (posisi.top < batasLayar && posisi.bottom > -40) {
                    elemen.classList.add('is-revealed');
                }
            });
        }

        let waktuPemeriksaanTerakhir = 0;
        function periksaSaatScroll() {
            const waktuSekarang = Date.now();
            if (waktuSekarang - waktuPemeriksaanTerakhir < 120) return;
            waktuPemeriksaanTerakhir = waktuSekarang;
            periksaElemenDiLayar(1);
        }

        window.addEventListener('scroll', periksaSaatScroll, { passive: true });
        window.addEventListener('resize', periksaSaatScroll, { passive: true });
        window.setTimeout(function () {
            periksaElemenDiLayar(1.05);
        }, 80);

        if (!('IntersectionObserver' in window)) {
            tampilkanSemuaElemen();
            return;
        }

        const pengamatReveal = new IntersectionObserver(function (daftarEntry) {
            daftarEntry.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                pengamatReveal.unobserve(entry.target);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -8% 0px' });

        daftarElemenReveal.forEach(function (elemen) {
            pengamatReveal.observe(elemen);
        });

        // Jaring aman: elemen yang sudah di layar tetap tampil.
        window.setTimeout(function () {
            periksaElemenDiLayar(1.1);
        }, 900);
    }

    /* ---------- 16c. Angka statistik naik saat masuk layar ---------- */
    function inisialisasiAngkaStatistik() {
        if (kurangiGerakan) return;

        const daftarAngka = document.querySelectorAll('.stat-num, .chart-total, .donut-total');
        if (!daftarAngka.length) return;

        /**
         * Animasi satu angka dari 0 ke nilai akhir.
         * Mengembalikan true kalau selesai / tidak bisa dianimasikan.
         *
         * @param {HTMLElement} elemenAngka
         * @returns {boolean}
         */
        function animasikanAngka(elemenAngka) {
            if (elemenAngka.dataset.hitunganSelesai === '1') return true;

            // Tab tidak terlihat: requestAnimationFrame dijeda browser.
            // Jangan ubah angka asli menjadi 0; coba lagi saat terlihat.
            if (document.hidden) return false;

            elemenAngka.dataset.hitunganSelesai = '1';

            const teksAsli = (elemenAngka.textContent || '').trim();
            const cocokAngka = teksAsli.match(/^([0-9][0-9.,]*)([\s\S]*)$/);
            if (!cocokAngka) return true;

            const nilaiTarget = parseInt(cocokAngka[1].replace(/[^0-9]/g, ''), 10);
            if (!isFinite(nilaiTarget) || nilaiTarget <= 0) return true;

            const akhiranAngka = cocokAngka[2];
            const pakaiPemisahRibuan = cocokAngka[1].indexOf('.') !== -1;

            function formatAngka(nilai) {
                return pakaiPemisahRibuan ? nilai.toLocaleString('id-ID') : String(nilai);
            }

            // Simpan angka asli untuk pembaca layar.
            elemenAngka.setAttribute('aria-label', teksAsli);
            elemenAngka.classList.add('is-counting');

            const waktuMulai = performance.now();
            const durasiAnimasi = 850;

            function langkahAnimasi(waktuSekarang) {
                const progres = Math.min(1, (waktuSekarang - waktuMulai) / durasiAnimasi);
                const progresHalus = 1 - Math.pow(1 - progres, 3); // ease-out cubic

                elemenAngka.textContent = formatAngka(Math.round(nilaiTarget * progresHalus)) + akhiranAngka;

                if (progres < 1) {
                    window.requestAnimationFrame(langkahAnimasi);
                } else {
                    elemenAngka.textContent = formatAngka(nilaiTarget) + akhiranAngka;
                    elemenAngka.classList.remove('is-counting');
                }
            }

            window.requestAnimationFrame(langkahAnimasi);

            // Jaring pengaman: pastikan angka akhir benar walau tab disembunyikan.
            window.setTimeout(function () {
                if (!elemenAngka.classList.contains('is-counting')) return;
                elemenAngka.textContent = formatAngka(nilaiTarget) + akhiranAngka;
                elemenAngka.classList.remove('is-counting');
            }, durasiAnimasi + 400);

            return true;
        }

        if (!('IntersectionObserver' in window)) {
            Array.prototype.forEach.call(daftarAngka, animasikanAngka);
            return;
        }

        const pengamatAngka = new IntersectionObserver(function (daftarEntry) {
            daftarEntry.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                if (animasikanAngka(entry.target)) pengamatAngka.unobserve(entry.target);
            });
        }, { threshold: 0.35 });

        Array.prototype.forEach.call(daftarAngka, function (elemenAngka) {
            if (!elemenAngka.closest('[hidden]')) pengamatAngka.observe(elemenAngka);
        });
    }

    /* ---------- 16d. Efek ripple pada tombol / kartu klik ---------- */
    function inisialisasiRipple() {
        if (kurangiGerakan) return;

        document.addEventListener('pointerdown', function (e) {
            if (e.button !== undefined && e.button !== 0) return; // hanya klik kiri

            const elemenRipple = e.target.closest
                ? e.target.closest('.btn, .nav-avatar-btn, .tab, .page-num, .theme-opt, .vis-opt, .dropdown-item')
                : null;
            if (!elemenRipple) return;
            if (elemenRipple.disabled || elemenRipple.getAttribute('aria-disabled') === 'true') return;

            const kotakElemen = elemenRipple.getBoundingClientRect();
            if (!kotakElemen.width || !kotakElemen.height) return;

            const ukuranRipple = Math.max(kotakElemen.width, kotakElemen.height) * 2;
            const lingkaranRipple = document.createElement('span');
            lingkaranRipple.className = 'ripple';
            lingkaranRipple.style.width = ukuranRipple + 'px';
            lingkaranRipple.style.height = ukuranRipple + 'px';
            lingkaranRipple.style.left = (e.clientX - kotakElemen.left - ukuranRipple / 2) + 'px';
            lingkaranRipple.style.top = (e.clientY - kotakElemen.top - ukuranRipple / 2) + 'px';

            elemenRipple.appendChild(lingkaranRipple);
            lingkaranRipple.addEventListener('animationend', function () {
                lingkaranRipple.remove();
            }, { once: true });
        }, { passive: true });
    }

    /* ---------- 16e. Menu mobile ---------- */
    function inisialisasiMenuMobile() {
        const tombolMenu = document.querySelector('.nav-toggle');
        const menuNavigasi = document.getElementById('nav-menu');
        if (!tombolMenu || !menuNavigasi) return;

        function sinkronkanStatusMenu() {
            const terbuka = menuNavigasi.classList.contains('open');
            tombolMenu.classList.toggle('is-open', terbuka);
            tombolMenu.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            tombolMenu.setAttribute('aria-label', terbuka ? 'Tutup menu' : 'Buka menu');
        }

        // includes/header.php masih memakai onclick untuk membuka/menutup
        // kelas .open. Listener ini hanya menyinkronkan atribut ARIA
        // setelah kelasnya berubah.
        tombolMenu.addEventListener('click', function () {
            window.setTimeout(sinkronkanStatusMenu, 0);
        });

        menuNavigasi.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                menuNavigasi.classList.remove('open');
                sinkronkanStatusMenu();
            }
        });

        document.addEventListener('click', function (e) {
            if (!menuNavigasi.classList.contains('open')) return;
            if (e.target.closest('.nav-toggle') || e.target.closest('.nav-menu')) return;
            menuNavigasi.classList.remove('open');
            sinkronkanStatusMenu();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menuNavigasi.classList.contains('open')) {
                menuNavigasi.classList.remove('open');
                sinkronkanStatusMenu();
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 720 && menuNavigasi.classList.contains('open')) {
                menuNavigasi.classList.remove('open');
                sinkronkanStatusMenu();
            }
        });

        sinkronkanStatusMenu();
    }

    /* ---------- 16f. FAQ: buka/tutup halus ---------- */
    function inisialisasiFaq() {
        if (kurangiGerakan) return;

        Array.prototype.forEach.call(document.querySelectorAll('.faq-item'), function (itemFaq) {
            const ringkasanFaq = itemFaq.querySelector('summary');
            if (!ringkasanFaq || itemFaq.querySelector('.faq-body')) return;

            // Bungkus isi <details> ke dalam .faq-body supaya tingginya
            // bisa dianimasikan tanpa mengubah struktur HTML asli.
            const badanFaq = document.createElement('div');
            badanFaq.className = 'faq-body';

            const isiFaq = document.createElement('div');
            isiFaq.className = 'faq-body-inner';

            while (ringkasanFaq.nextSibling) {
                isiFaq.appendChild(ringkasanFaq.nextSibling);
            }

            badanFaq.appendChild(isiFaq);
            itemFaq.appendChild(badanFaq);

            ringkasanFaq.addEventListener('click', function (e) {
                // Abaikan klik saat animasi sebelumnya belum selesai.
                if (itemFaq.dataset.faqAnimasi === '1') {
                    e.preventDefault();
                    return;
                }

                e.preventDefault();
                itemFaq.dataset.faqAnimasi = '1';

                let animasiSelesai = false;
                const sedangMenutup = itemFaq.open;

                function selesaikanAnimasiFaq() {
                    if (animasiSelesai) return;
                    animasiSelesai = true;

                    itemFaq.classList.remove('is-closing');

                    if (sedangMenutup) {
                        itemFaq.open = false;
                        badanFaq.style.height = '';
                    } else {
                        badanFaq.style.height = 'auto';
                    }

                    delete itemFaq.dataset.faqAnimasi;
                }

                if (sedangMenutup) {
                    itemFaq.classList.add('is-closing');
                    badanFaq.style.height = badanFaq.scrollHeight + 'px';
                    void badanFaq.offsetHeight; // paksa browser menghitung tinggi awal

                    window.requestAnimationFrame(function () {
                        badanFaq.style.height = '0px';
                    });
                } else {
                    itemFaq.open = true;
                    badanFaq.style.height = '0px';
                    void badanFaq.offsetHeight;

                    window.requestAnimationFrame(function () {
                        badanFaq.style.height = badanFaq.scrollHeight + 'px';
                    });
                }

                badanFaq.addEventListener('transitionend', function saatTinggiSelesai(ev) {
                    if (ev.target !== badanFaq || ev.propertyName !== 'height') return;
                    badanFaq.removeEventListener('transitionend', saatTinggiSelesai);
                    selesaikanAnimasiFaq();
                });

                // Jaring aman kalau transitionend tidak muncul.
                window.setTimeout(selesaikanAnimasiFaq, 430);
            });
        });
    }

    /* ---------- 16g. Baris tabel masuk berurutan ---------- */
    function inisialisasiBarisTabel() {
        if (kurangiGerakan) return;

        Array.prototype.forEach.call(document.querySelectorAll('.table-wrap'), function (wadahTabel) {
            const daftarBaris = wadahTabel.querySelectorAll('tbody tr');
            if (!daftarBaris.length) return;

            Array.prototype.forEach.call(daftarBaris, function (baris, indeks) {
                baris.style.setProperty('--row-i', Math.min(indeks, 8));
            });

            function tampilkanBaris() {
                wadahTabel.classList.add('rows-in');
            }

            if (!('IntersectionObserver' in window)) {
                tampilkanBaris();
                return;
            }

            const pengamatTabel = new IntersectionObserver(function (daftarEntry) {
                daftarEntry.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    tampilkanBaris();
                    pengamatTabel.unobserve(wadahTabel);
                });
            }, { threshold: 0.1 });

            pengamatTabel.observe(wadahTabel);
        });
    }

    // Jalankan semua animasi setelah DOM siap.
    jalankanSaatDOMSiap(function jalankanSemuaAnimasi() {
        inisialisasiUIScroll();
        inisialisasiReveal();
        inisialisasiAngkaStatistik();
        inisialisasiRipple();
        inisialisasiMenuMobile();
        inisialisasiFaq();
        inisialisasiBarisTabel();
    });
})();

/* ============================================================
   17. PERTAHANKAN POSISI SCROLL SAAT PAGINATION / FILTER
   ------------------------------------------------------------
   Saat pengguna pindah halaman lewat pagination atau filter,
   posisi scroll disimpan dulu. Setelah halaman baru dimuat,
   posisinya dikembalikan supaya tidak melompat ke atas.
   ============================================================ */

(function siapkanPemulihanPosisiScroll() {
    'use strict';

    const AWALAN_KUNCI_SCROLL = 'sapa-scroll:';

    function kunciPenyimpananScroll(pathHalaman) {
        return AWALAN_KUNCI_SCROLL + pathHalaman;
    }

    // Simpan posisi scroll SEBELUM pindah halaman.
    document.addEventListener('click', function (e) {
        const tautan = e.target.closest
            ? e.target.closest('.pagination a[href], .filter-tabs a[href]')
            : null;
        if (!tautan) return;
        if (tautan.target && tautan.target !== '_self') return;
        if (tautan.hasAttribute('download')) return;

        const alamatTujuan = tautan.getAttribute('href');
        if (!alamatTujuan || alamatTujuan.charAt(0) === '#') return;
        if (/^(mailto:|tel:|javascript:)/i.test(alamatTujuan)) return;

        let urlTujuan;
        try {
            urlTujuan = new URL(tautan.href, location.href);
        } catch (kesalahan) {
            return;
        }

        // Hanya untuk halaman yang sama (pagination/filter), bukan tautan keluar.
        if (urlTujuan.origin !== location.origin) return;
        if (urlTujuan.pathname !== location.pathname) return;
        if (urlTujuan.search === location.search && urlTujuan.hash === location.hash) return;

        try {
            sessionStorage.setItem(
                kunciPenyimpananScroll(location.pathname),
                String(window.scrollY || window.pageYOffset || 0)
            );
        } catch (kesalahan) {
            // sessionStorage diblokir: lewati pemulihan posisi.
        }
    }, true);

    let targetPosisiScroll = null;
    let targetSudahDibaca = false;

    function bacaTargetPosisiScroll() {
        if (targetSudahDibaca) return;
        targetSudahDibaca = true;

        let nilaiTersimpan = null;
        try {
            nilaiTersimpan = sessionStorage.getItem(kunciPenyimpananScroll(location.pathname));
        } catch (kesalahan) {
            return;
        }
        if (nilaiTersimpan === null) return;

        try {
            sessionStorage.removeItem(kunciPenyimpananScroll(location.pathname));
        } catch (kesalahan) {
            // abaikan
        }

        const angkaPosisi = parseInt(nilaiTersimpan, 10);
        if (isFinite(angkaPosisi) && angkaPosisi > 0) {
            targetPosisiScroll = angkaPosisi;
        }
    }

    function pulihkanPosisiScroll() {
        bacaTargetPosisiScroll();
        if (targetPosisiScroll === null) return;
        window.scrollTo(0, targetPosisiScroll);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pulihkanPosisiScroll, { once: true });
    } else {
        pulihkanPosisiScroll();
    }

    window.addEventListener('load', pulihkanPosisiScroll);
    window.setTimeout(pulihkanPosisiScroll, 120);
})();

/* ============================================================
   18. PENCARIAN LANGSUNG (LIVE SEARCH)
   ------------------------------------------------------------
   Saat pengguna mengetik di form.search-form, hasil di dalam
   .card diganti tanpa reload halaman.

   Yang dijaga:
   - satu permintaan aktif saja (yang lama dibatalkan)
   - hasil yang datang terlambat tidak menimpa hasil terbaru
   - fokus tetap di kolom pencarian setelah hasil diganti
   - <select> kaca di dalam hasil baru dipasang ulang lewat event
     'sapa:hasil-diupdate' (lihat bagian 19)
   ============================================================ */

(function siapkanPencarianLangsung() {
    'use strict';

    if (!window.fetch || typeof AbortController === 'undefined'
        || typeof URLSearchParams === 'undefined' || typeof DOMParser === 'undefined') {
        return;
    }

    const kurangiGerakan = window.matchMedia
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let timerPencarian = null;
    let pengendaliPermintaanAktif = null;
    let urlHasilTerakhir = '';

    /**
     * Susun URL pencarian dari semua isian form (q + filter tersembunyi).
     *
     * @param {HTMLFormElement} formulirPencarian
     * @returns {string}
     */
    function susunUrlPencarian(formulirPencarian) {
        const parameter = new URLSearchParams();

        new FormData(formulirPencarian).forEach(function (nilai, kunci) {
            if (String(nilai).trim() !== '') parameter.append(kunci, nilai);
        });

        const queryString = parameter.toString();
        return window.location.pathname + (queryString ? '?' + queryString : '');
    }

    /**
     * Tandai baris tabel hasil baru supaya animasinya berjalan.
     *
     * @param {HTMLElement} kartuHasil
     */
    function tandaiBarisTabelMuncul(kartuHasil) {
        if (kurangiGerakan) return;

        const wadahTabel = kartuHasil.querySelector('.table-wrap');
        if (!wadahTabel || wadahTabel.classList.contains('rows-in')) return;

        Array.prototype.forEach.call(wadahTabel.querySelectorAll('tbody tr'), function (baris, indeks) {
            baris.style.setProperty('--row-i', Math.min(indeks, 8));
        });

        void wadahTabel.offsetWidth;
        wadahTabel.classList.add('rows-in');
    }

    /**
     * Jalankan pencarian.
     *
     * @param {HTMLFormElement} formulirPencarian
     * @param {boolean} langsungJalankan true = tanpa jeda (Enter/Esc)
     */
    function jalankanPencarian(formulirPencarian, langsungJalankan) {
        const inputPencarian = formulirPencarian.querySelector('input[name="q"]');
        const kartuHasil = formulirPencarian.closest('.card');
        if (!inputPencarian || !kartuHasil) return;

        if (timerPencarian) {
            clearTimeout(timerPencarian);
            timerPencarian = null;
        }

        function kirimPermintaanPencarian() {
            const kataKunci = inputPencarian.value;
            const urlPencarian = susunUrlPencarian(formulirPencarian);

            // URL sama = hasil sudah sesuai; tidak perlu request ulang.
            if (urlHasilTerakhir === urlPencarian) return;

            // Batalkan permintaan sebelumnya supaya hasil lama tidak
            // datang belakangan dan menimpa hasil baru.
            if (pengendaliPermintaanAktif) {
                try {
                    pengendaliPermintaanAktif.abort();
                } catch (kesalahan) {
                    // abaikan
                }
            }

            const pengendaliPermintaan = new AbortController();
            pengendaliPermintaanAktif = pengendaliPermintaan;

            // Tandai form yang sedang terlihat. Setelah hasil diganti,
            // form baru akan dicari lagi di blok finally di bawah.
            formulirPencarian.classList.add('is-searching');

            fetch(urlPencarian, {
                headers: { 'X-Requested-With': 'fetch' },
                credentials: 'same-origin',
                signal: pengendaliPermintaan.signal
            })
                .then(function (respons) {
                    if (!respons.ok) throw new Error('HTTP ' + respons.status);
                    return respons.text();
                })
                .then(function (htmlHasil) {
                    // Pengguna sudah mengetik kata lain: biarkan request
                    // berikutnya yang mengganti hasil.
                    if (inputPencarian.value !== kataKunci) return;

                    const dokumenBaru = new DOMParser().parseFromString(htmlHasil, 'text/html');
                    let kartuHasilBaru = null;

                    Array.prototype.forEach.call(dokumenBaru.querySelectorAll('.card'), function (kartu) {
                        if (!kartuHasilBaru && kartu.querySelector('form.search-form')) {
                            kartuHasilBaru = kartu;
                        }
                    });
                    if (!kartuHasilBaru) return;

                    kartuHasil.innerHTML = kartuHasilBaru.innerHTML;

                    // Khusus kolom pencarian (bukan input tersembunyi "q"
                    // milik form filter yang ikut berada di dalam kartu).
                    const inputPencarianBaru = kartuHasil.querySelector('form.search-form input[name="q"]');
                    if (inputPencarianBaru) {
                        inputPencarianBaru.focus();
                        try {
                            inputPencarianBaru.setSelectionRange(
                                inputPencarianBaru.value.length,
                                inputPencarianBaru.value.length
                            );
                        } catch (kesalahan) {
                            // Sebagian browser menolak setSelectionRange
                            // untuk tipe input tertentu; abaikan.
                        }
                    }

                    tandaiBarisTabelMuncul(kartuHasil);

                    urlHasilTerakhir = urlPencarian;
                    if (window.history && history.replaceState) {
                        history.replaceState(history.state, '', urlPencarian);
                    }

                    // Beri tahu bagian lain (dropdown <select> kaca) bahwa
                    // isi kartu sudah diganti dan perlu dipasang ulang.
                    document.dispatchEvent(new CustomEvent('sapa:hasil-diupdate', {
                        detail: { kartu: kartuHasil }
                    }));
                })
                .catch(function (kesalahan) {
                    // AbortError = permintaan sengaja dibatalkan, bukan error.
                    if (kesalahan && kesalahan.name === 'AbortError') return;
                    urlHasilTerakhir = '';
                })
                .then(function selesaiPermintaan() {
                    if (pengendaliPermintaanAktif !== pengendaliPermintaan) return;
                    pengendaliPermintaanAktif = null;

                    // form lama mungkin sudah terlepas dari DOM setelah
                    // kartu diganti; cari form yang sekarang terlihat.
                    const formulirSekarang = kartuHasil.querySelector('form.search-form');
                    if (formulirSekarang) formulirSekarang.classList.remove('is-searching');
                });
        }

        if (langsungJalankan) kirimPermintaanPencarian();
        else timerPencarian = window.setTimeout(kirimPermintaanPencarian, 260);
    }

    // Setiap ketikan di kolom q menunggu 260 ms, lalu mencari.
    document.addEventListener('input', function (e) {
        const elemen = e.target;
        if (!elemen || !elemen.matches || !elemen.matches('form.search-form input[name="q"]')) return;
        jalankanPencarian(elemen.closest('form.search-form'), false);
    });

    // Enter / tombol Cari = langsung cari.
    document.addEventListener('submit', function (e) {
        const formulir = e.target;
        if (!formulir || !formulir.classList || !formulir.classList.contains('search-form')) return;
        e.preventDefault();
        jalankanPencarian(formulir, true);
    }, true);

    // Esc di kolom pencarian = kosongkan lalu cari semua.
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;

        const elemen = e.target;
        if (!elemen || !elemen.matches || !elemen.matches('form.search-form input[name="q"]')) return;
        if (elemen.value === '') return;

        elemen.value = '';
        jalankanPencarian(elemen.closest('form.search-form'), true);
    });
})();

/* ============================================================
   19. DROPDOWN KACA UNTUK <select>
   ------------------------------------------------------------
   Popup <select> bawaan browser tidak bisa digayakan dan di tema
   gelap sering tampil putih dengan teks terang.

   Solusi:
   - <select> ASLI tetap ada di DOM dan tetap mengirim nilai form.
   - Tampilannya disembunyikan teksnya, lalu ditutup tombol .gs-face.
   - Daftar pilihan digambar sendiri di .gs-panel (role=listbox).
   - Keyboard: panah, Home/End, Enter/Space, Esc, Tab, ketik huruf.
   ============================================================ */

(function siapkanDropdownSelectKaca() {
    'use strict';

    let nomorUrutKontrol = 0;
    let kontrolTerbuka = null; // kontrol yang panelnya sedang terbuka

    const SVG_PANAH_BAWAH = '<svg class="gs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    const SVG_CENTANG = '<svg class="gs-opt-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>';

    /** Rapikan spasi ganda / spasi di ujung teks. */
    function rapikanTeks(teks) {
        return (teks || '').replace(/\s+/g, ' ').trim();
    }

    /**
     * Ambil teks label milik <select>, tanpa ikut membaca isi <select>
     * yang mungkin berada di dalam label yang sama.
     *
     * @param {HTMLSelectElement} selectAsli
     * @returns {string}
     */
    function ambilNamaField(selectAsli) {
        const labelSelect = selectAsli.labels && selectAsli.labels[0];
        if (!labelSelect) return rapikanTeks(selectAsli.getAttribute('aria-label'));

        const salinanLabel = labelSelect.cloneNode(true);
        const elemenDibuang = salinanLabel.querySelectorAll('select, button, .gs-err');

        for (let i = 0; i < elemenDibuang.length; i++) {
            elemenDibuang[i].remove();
        }

        return rapikanTeks(salinanLabel.textContent).replace(/\s*\*+\s*$/, '');
    }

    /** Ambil teks pilihan yang sedang aktif di <select>. */
    function ambilTeksNilaiTerpilih(selectAsli) {
        const opsiTerpilih = selectAsli.options[selectAsli.selectedIndex];
        return opsiTerpilih ? rapikanTeks(opsiTerpilih.textContent) : '';
    }

    /**
     * Buat panel daftar pilihan untuk satu kontrol.
     *
     * @param {object} kontrol
     * @returns {HTMLElement}
     */
    function buatPanelPilihan(kontrol) {
        const selectAsli = kontrol.selectAsli;
        const panelPilihan = document.createElement('div');
        panelPilihan.className = 'gs-panel';
        panelPilihan.id = 'gs-panel-' + kontrol.id;
        panelPilihan.setAttribute('role', 'listbox');

        /**
         * Tambahkan satu <option> sebagai baris .gs-opt.
         *
         * @param {HTMLOptionElement} opsiAsli
         */
        function tambahBarisOpsi(opsiAsli) {
            const indeksOpsi = opsiAsli.index;
            const barisOpsi = document.createElement('div');
            barisOpsi.className = 'gs-opt';
            barisOpsi.id = panelPilihan.id + '-opsi-' + indeksOpsi;
            barisOpsi.setAttribute('role', 'option');
            barisOpsi.setAttribute('data-indeks', String(indeksOpsi));
            barisOpsi.setAttribute('aria-selected', indeksOpsi === selectAsli.selectedIndex ? 'true' : 'false');
            if (opsiAsli.disabled) barisOpsi.setAttribute('aria-disabled', 'true');

            const teksOpsi = document.createElement('span');
            teksOpsi.className = 'gs-opt-text';
            teksOpsi.textContent = rapikanTeks(opsiAsli.textContent);

            barisOpsi.appendChild(teksOpsi);
            barisOpsi.insertAdjacentHTML('beforeend', SVG_CENTANG);
            panelPilihan.appendChild(barisOpsi);
        }

        // Salin semua <option> dan <optgroup> ke panel.
        const anakSelect = selectAsli.children;
        for (let i = 0; i < anakSelect.length; i++) {
            const nodeSelect = anakSelect[i];

            if (nodeSelect.tagName === 'OPTGROUP') {
                const judulGrup = document.createElement('div');
                judulGrup.className = 'gs-group';
                judulGrup.textContent = rapikanTeks(nodeSelect.label);
                panelPilihan.appendChild(judulGrup);

                for (let j = 0; j < nodeSelect.children.length; j++) {
                    if (nodeSelect.children[j].tagName === 'OPTION') {
                        tambahBarisOpsi(nodeSelect.children[j]);
                    }
                }
            } else if (nodeSelect.tagName === 'OPTION') {
                tambahBarisOpsi(nodeSelect);
            }
        }

        // Klik baris = pilih opsi.
        panelPilihan.addEventListener('click', function (e) {
            const barisOpsi = e.target.closest ? e.target.closest('.gs-opt') : null;
            if (!barisOpsi || barisOpsi.getAttribute('aria-disabled') === 'true') return;

            pilihOpsi(kontrol, parseInt(barisOpsi.getAttribute('data-indeks'), 10));
        });

        // Mouse bergerak = pindahkan sorotan.
        panelPilihan.addEventListener('mousemove', function (e) {
            const barisOpsi = e.target.closest ? e.target.closest('.gs-opt') : null;
            if (!barisOpsi || barisOpsi.getAttribute('aria-disabled') === 'true') return;

            const indeksBaris = parseInt(barisOpsi.getAttribute('data-indeks'), 10);
            if (indeksBaris === kontrol.indeksAktif) return;

            kontrol.indeksAktif = indeksBaris;
            tandaiOpsiAktif(kontrol);
        });

        return panelPilihan;
    }

    /**
     * Tandai satu baris sebagai "sedang disorot" (bukan dipilih).
     * aria-activedescendant dipakai supaya pembaca layar mengikuti.
     *
     * @param {object} kontrol
     */
    function tandaiOpsiAktif(kontrol) {
        const semuaBaris = kontrol.panel.querySelectorAll('.gs-opt');
        let barisAktif = null;

        for (let i = 0; i < semuaBaris.length; i++) {
            const cocok = parseInt(semuaBaris[i].getAttribute('data-indeks'), 10) === kontrol.indeksAktif;
            semuaBaris[i].classList.toggle('is-active', cocok);
            if (cocok) barisAktif = semuaBaris[i];
        }

        if (barisAktif) {
            kontrol.tombolWajah.setAttribute('aria-activedescendant', barisAktif.id);
            if (barisAktif.scrollIntoView) {
                barisAktif.scrollIntoView({ block: 'nearest' });
            }
        }
    }

    /**
     * Atur posisi panel: di bawah tombol, atau di atasnya kalau ruang
     * bawah tidak cukup. Panel memakai position: fixed (lihat style.css).
     *
     * @param {object} kontrol
     */
    function posisikanPanel(kontrol) {
        const posisiTombol = kontrol.tombolWajah.getBoundingClientRect();
        const panelPilihan = kontrol.panel;

        const lebarPanel = Math.round(
            Math.min(Math.max(posisiTombol.width, 200), window.innerWidth - 16)
        );

        panelPilihan.style.width = lebarPanel + 'px';
        panelPilihan.style.maxHeight = Math.min(320, window.innerHeight - 24) + 'px';
        panelPilihan.style.top = '0px';
        panelPilihan.style.left = Math.round(
            Math.max(8, Math.min(posisiTombol.left, window.innerWidth - lebarPanel - 8))
        ) + 'px';

        const tinggiPanel = panelPilihan.offsetHeight;
        let posisiAtas = posisiTombol.bottom + 6;

        // Kalau bawah tidak cukup dan atas masih cukup, buka ke atas.
        if (posisiAtas + tinggiPanel > window.innerHeight - 8
            && posisiTombol.top - tinggiPanel - 6 >= 8) {
            posisiAtas = posisiTombol.top - tinggiPanel - 6;
        }

        // Kalau dua-duanya tidak cukup (layar pendek / keyboard ponsel),
        // jepit panel di dalam layar.
        posisiAtas = Math.max(8, Math.min(posisiAtas, window.innerHeight - tinggiPanel - 8));
        panelPilihan.style.top = Math.round(posisiAtas) + 'px';
    }

    /**
     * Buka panel daftar pilihan.
     *
     * @param {object} kontrol
     */
    function bukaPanelPilihan(kontrol) {
        if (kontrol.selectAsli.disabled) return;

        // Hanya satu panel boleh terbuka.
        if (kontrolTerbuka && kontrolTerbuka !== kontrol) {
            tutupPanelPilihan(kontrolTerbuka);
        }

        kontrol.panel = buatPanelPilihan(kontrol);
        document.body.appendChild(kontrol.panel);
        posisikanPanel(kontrol);

        kontrol.tombolWajah.setAttribute('aria-expanded', 'true');
        kontrol.tombolWajah.setAttribute('aria-controls', kontrol.panel.id);

        kontrol.pembungkus.classList.add('is-open');
        kontrol.indeksAktif = kontrol.selectAsli.selectedIndex > -1
            ? kontrol.selectAsli.selectedIndex
            : 0;

        tandaiOpsiAktif(kontrol);
        kontrolTerbuka = kontrol;
    }

    /**
     * Tutup panel daftar pilihan.
     *
     * @param {object|null} kontrol
     */
    function tutupPanelPilihan(kontrol) {
        if (!kontrol) return;

        if (kontrol.panel && kontrol.panel.parentNode) {
            kontrol.panel.parentNode.removeChild(kontrol.panel);
        }
        kontrol.panel = null;

        kontrol.tombolWajah.setAttribute('aria-expanded', 'false');
        kontrol.tombolWajah.removeAttribute('aria-controls');
        kontrol.tombolWajah.removeAttribute('aria-activedescendant');
        kontrol.pembungkus.classList.remove('is-open');

        if (kontrolTerbuka === kontrol) kontrolTerbuka = null;
    }

    /**
     * Pilih satu opsi berdasarkan indeks.
     *
     * @param {object} kontrol
     * @param {number} indeksOpsi
     */
    function pilihOpsi(kontrol, indeksOpsi) {
        const selectAsli = kontrol.selectAsli;
        if (!selectAsli.options[indeksOpsi] || selectAsli.options[indeksOpsi].disabled) return;

        const nilaiBerubah = selectAsli.selectedIndex !== indeksOpsi;
        if (nilaiBerubah) selectAsli.selectedIndex = indeksOpsi;

        kontrol.sinkronkanTampilan();
        tutupPanelPilihan(kontrol);
        kontrol.tombolWajah.focus();

        // Beri tahu form bahwa nilainya berubah (onchange pada <select>).
        if (nilaiBerubah) {
            selectAsli.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    /**
     * Pindah sorotan ke atas/bawah, lewati opsi yang disabled.
     *
     * @param {object} kontrol
     * @param {number} arah 1 = bawah, -1 = atas
     */
    function pindahOpsi(kontrol, arah) {
        const totalOpsi = kontrol.selectAsli.options.length;
        if (!totalOpsi) return;

        let indeksBaru = kontrol.indeksAktif;

        for (let langkah = 0; langkah < totalOpsi; langkah++) {
            indeksBaru = (indeksBaru + arah + totalOpsi) % totalOpsi;
            if (!kontrol.selectAsli.options[indeksBaru].disabled) {
                kontrol.indeksAktif = indeksBaru;
                tandaiOpsiAktif(kontrol);
                return;
            }
        }
    }

    /**
     * Lompat ke opsi pertama/terakhir (tombol Home/End).
     *
     * @param {object} kontrol
     * @param {number} indeksTujuan
     */
    function lompatKeOpsi(kontrol, indeksTujuan) {
        const totalOpsi = kontrol.selectAsli.options.length;
        if (!totalOpsi) return;

        const arah = indeksTujuan > kontrol.indeksAktif ? 1 : -1;
        let indeksBaru = indeksTujuan;

        if (kontrol.selectAsli.options[indeksBaru].disabled) {
            for (let langkah = 0; langkah < totalOpsi; langkah++) {
                indeksBaru = (indeksBaru + arah + totalOpsi) % totalOpsi;
                if (!kontrol.selectAsli.options[indeksBaru].disabled) break;
            }
        }

        kontrol.indeksAktif = indeksBaru;
        tandaiOpsiAktif(kontrol);
    }

    /**
     * Apakah ada kolom lain yang tidak valid SEBELUM select ini?
     * Dipakai supaya fokus tidak direbut kalau kolom sebelumnya
     * justru yang pertama harus diperbaiki.
     *
     * @param {object} kontrol
     * @returns {boolean}
     */
    function adaKolomTidakValidSebelum(kontrol) {
        const formulir = kontrol.selectAsli.form;
        if (!formulir) return false;

        const semuaKontrol = formulir.querySelectorAll('input, select, textarea');

        for (let i = 0; i < semuaKontrol.length; i++) {
            const elemen = semuaKontrol[i];
            if (elemen === kontrol.selectAsli) return false;
            if (elemen.willValidate && !elemen.validity.valid) return true;
        }

        return false;
    }

    /**
     * Ubah satu <select> asli menjadi dropdown kaca.
     *
     * @param {HTMLSelectElement} selectAsli
     */
    function tingkatkanSelect(selectAsli) {
        if (!selectAsli || selectAsli.dataset.gs === '1') return;
        if (selectAsli.multiple || selectAsli.size > 1) return; // bukan dropdown biasa

        const gayaSelect = getComputedStyle(selectAsli);
        const warnaTeksSelect = gayaSelect.color;

        // Bungkus <select> dengan .gs supaya posisi tombol & error rapi.
        const pembungkus = document.createElement('span');
        pembungkus.className = 'gs';
        selectAsli.parentNode.insertBefore(pembungkus, selectAsli);
        pembungkus.appendChild(selectAsli);

        const tombolWajah = document.createElement('button');
        tombolWajah.type = 'button';
        tombolWajah.className = 'gs-face';
        tombolWajah.setAttribute('role', 'combobox');
        tombolWajah.setAttribute('aria-haspopup', 'listbox');
        tombolWajah.setAttribute('aria-expanded', 'false');
        tombolWajah.innerHTML = '<span class="gs-label"></span>' + SVG_PANAH_BAWAH;

        // Tiru ukuran & font select asli supaya tidak terlihat berbeda.
        tombolWajah.style.fontFamily = gayaSelect.fontFamily;
        tombolWajah.style.fontSize = gayaSelect.fontSize;
        tombolWajah.style.fontWeight = gayaSelect.fontWeight;
        tombolWajah.style.lineHeight = gayaSelect.lineHeight;
        tombolWajah.style.letterSpacing = gayaSelect.letterSpacing;
        tombolWajah.style.padding = '0 ' + gayaSelect.paddingRight + ' 0 ' + gayaSelect.paddingLeft;
        tombolWajah.style.borderRadius = gayaSelect.borderRadius;
        tombolWajah.style.setProperty('--gs-ink', warnaTeksSelect);

        pembungkus.appendChild(tombolWajah);

        const pesanError = document.createElement('div');
        pesanError.className = 'gs-err';
        pesanError.id = 'gs-err-' + (++nomorUrutKontrol);
        pembungkus.appendChild(pesanError);

        const kontrol = {
            id: nomorUrutKontrol,
            selectAsli: selectAsli,
            pembungkus: pembungkus,
            tombolWajah: tombolWajah,
            pesanError: pesanError,
            labelWajah: tombolWajah.querySelector('.gs-label'),
            panel: null,
            indeksAktif: -1,
            namaField: ambilNamaField(selectAsli)
        };

        /** Samakan teks tombol dengan nilai <select> yang sedang aktif. */
        kontrol.sinkronkanTampilan = function () {
            const teksTerpilih = ambilTeksNilaiTerpilih(selectAsli);
            kontrol.labelWajah.textContent = teksTerpilih;

            // Placeholder = opsi kosong, tampilkan dengan warna lebih redup.
            pembungkus.classList.toggle(
                'is-placeholder',
                selectAsli.value === '' && teksTerpilih !== ''
            );

            if (kontrol.namaField) {
                tombolWajah.setAttribute(
                    'aria-label',
                    teksTerpilih ? kontrol.namaField + ': ' + teksTerpilih : kontrol.namaField
                );
            }

            // Begitu nilai dipilih, hapus tanda error.
            if (selectAsli.value !== '') {
                pembungkus.classList.remove('is-invalid');
                tombolWajah.removeAttribute('aria-invalid');
                tombolWajah.removeAttribute('aria-describedby');
            }

            if (selectAsli.disabled) {
                pembungkus.classList.add('is-disabled');
                tombolWajah.disabled = true;
            }
        };
        kontrol.sinkronkanTampilan();

        // Sembunyikan teks + panah bawaan select. Kotak select tetap
        // menjadi latar/garis, jadi tampilannya tidak berubah drastis.
        selectAsli.style.color = 'transparent';
        selectAsli.style.webkitTextFillColor = 'transparent';
        selectAsli.style.appearance = 'none';
        selectAsli.style.webkitAppearance = 'none';
        selectAsli.style.backgroundImage = 'none';
        selectAsli.style.width = '100%';
        selectAsli.style.cursor = 'pointer';
        selectAsli.tabIndex = -1;
        selectAsli.setAttribute('aria-hidden', 'true');

        // Perubahan nilai dari kode lain / reset form.
        selectAsli.addEventListener('change', function () {
            kontrol.sinkronkanTampilan();
        });

        // Validasi HTML5: tampilkan pesan di bawah kontrol kaca.
        selectAsli.addEventListener('invalid', function (e) {
            e.preventDefault();
            if (pembungkus.classList.contains('is-invalid')) return;

            pembungkus.classList.add('is-invalid');
            tombolWajah.setAttribute('aria-invalid', 'true');
            tombolWajah.setAttribute('aria-describedby', pesanError.id);

            pesanError.textContent = kontrol.namaField
                ? 'Pilih ' + kontrol.namaField.toLowerCase() + ' dulu.'
                : 'Pilih salah satu dulu.';

            // Tiru perilaku browser: fokus ke kontrol tidak valid pertama.
            if (!adaKolomTidakValidSebelum(kontrol)) {
                window.setTimeout(function () {
                    if (document.contains(tombolWajah)) tombolWajah.focus();
                }, 0);
            }
        });

        // Klik mouse pada tombol wajah.
        tombolWajah.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            // Klik dari keyboard (Enter) punya detail 0 dan sudah
            // ditangani keydown; jangan sampai membuka dua kali.
            if (e.detail === 0) return;

            if (kontrolTerbuka === kontrol) tutupPanelPilihan(kontrol);
            else bukaPanelPilihan(kontrol);
        });

        // Ketik beberapa huruf cepat = lompat ke opsi yang cocok.
        let ketikanCepat = '';
        let waktuKetikanTerakhir = 0;

        tombolWajah.addEventListener('keydown', function (e) {
            const panelSedangTerbuka = !!kontrol.panel;

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!panelSedangTerbuka) bukaPanelPilihan(kontrol);
                else pindahOpsi(kontrol, e.key === 'ArrowDown' ? 1 : -1);
            } else if (e.key === 'Home' || e.key === 'End') {
                if (!panelSedangTerbuka) return;
                e.preventDefault();
                lompatKeOpsi(kontrol, e.key === 'Home' ? 0 : selectAsli.options.length - 1);
            } else if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                if (!panelSedangTerbuka) bukaPanelPilihan(kontrol);
                else if (kontrol.indeksAktif > -1) pilihOpsi(kontrol, kontrol.indeksAktif);
            } else if (e.key === 'Escape' || e.key === 'Esc') {
                if (panelSedangTerbuka) {
                    e.preventDefault();
                    tutupPanelPilihan(kontrol);
                }
            } else if (e.key === 'Tab') {
                if (panelSedangTerbuka) tutupPanelPilihan(kontrol);
            } else if (panelSedangTerbuka && e.key.length === 1 && e.key.trim() !== '') {
                const waktuSekarang = Date.now();
                if (waktuSekarang - waktuKetikanTerakhir > 700) ketikanCepat = '';
                ketikanCepat += e.key.toLowerCase();
                waktuKetikanTerakhir = waktuSekarang;

                for (let i = 0; i < selectAsli.options.length; i++) {
                    if (rapikanTeks(selectAsli.options[i].textContent).toLowerCase().indexOf(ketikanCepat) === 0) {
                        lompatKeOpsi(kontrol, i);
                        break;
                    }
                }
            }
        });

        // Klik pada <label for="..."> memfokuskan select asli; alihkan
        // fokus ke tombol kaca supaya cincin fokus terlihat.
        selectAsli.addEventListener('focus', function () {
            if (document.activeElement === selectAsli) tombolWajah.focus();
        });

        // Tandai sudah ditingkatkan paling akhir, setelah semua berhasil.
        selectAsli.dataset.gs = '1';
    }

    /**
     * Tingkatkan semua <select> di dalam root tertentu.
     * Dipanggil saat halaman pertama kali dimuat DAN setelah live search
     * mengganti isi kartu (lihat event 'sapa:hasil-diupdate').
     *
     * @param {Document|HTMLElement} root
     */
    function tingkatkanSemuaSelect(root) {
        const daftarSelect = (root || document).querySelectorAll('select');
        for (let i = 0; i < daftarSelect.length; i++) {
            tingkatkanSelect(daftarSelect[i]);
        }
    }

    // ===== Event global: klik di luar, resize, scroll, hasil live search =====

    document.addEventListener('pointerdown', function (e) {
        if (!kontrolTerbuka) return;
        if (kontrolTerbuka.panel && kontrolTerbuka.panel.contains(e.target)) return;
        if (kontrolTerbuka.tombolWajah.contains(e.target)) return;
        tutupPanelPilihan(kontrolTerbuka);
    }, true);

    window.addEventListener('resize', function () {
        if (kontrolTerbuka) tutupPanelPilihan(kontrolTerbuka);
    });

    window.addEventListener('scroll', function (e) {
        if (!kontrolTerbuka) return;
        if (kontrolTerbuka.panel && e.target && kontrolTerbuka.panel.contains(e.target)) return;
        tutupPanelPilihan(kontrolTerbuka);
    }, true);

    // Live search mengganti isi .card. Select baru di dalamnya belum
    // punya tampilan kaca; pasang ulang di sini.
    document.addEventListener('sapa:hasil-diupdate', function (e) {
        if (kontrolTerbuka) tutupPanelPilihan(kontrolTerbuka);

        const kartuBaru = e.detail && e.detail.kartu;
        if (kartuBaru) tingkatkanSemuaSelect(kartuBaru);
    });

    // Mulai: pasang ke semua select yang ada saat halaman siap.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            tingkatkanSemuaSelect(document);
        }, { once: true });
    } else {
        tingkatkanSemuaSelect(document);
    }
})();
