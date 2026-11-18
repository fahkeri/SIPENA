// Toast notif modern (pengganti alert kuno)
// duration bisa diisi manual; kalau tidak, otomatis nyesuaikan panjang teks
function showToast(msg, type = 'info', duration = null) {
    if (duration === null) {
        // dasar 3.2s + ~18ms per karakter, dibatasi 3s–10s
        duration = Math.min(10000, Math.max(3000, 3200 + msg.length * 18));
    }
    let wrap = document.querySelector('.toast-container');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-container'; document.body.appendChild(wrap); }
    // Batasi maksimal 3 toast tampil barengan biar nggak numpuk
    while (wrap.children.length >= 3) { wrap.firstElementChild.remove(); }
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    const icons = { success: '✓', error: '✕', info: 'ℹ' };
    el.innerHTML = '<span style="font-size:1.2rem">' + (icons[type]||'ℹ') + '</span><span>' + msg + '</span><button class="toast-close" aria-label="Tutup">×</button>';
    el.querySelector('.toast-close').onclick = () => dismiss();
    wrap.appendChild(el);
    function dismiss(){ el.classList.add('toast-out'); setTimeout(()=>el.remove(), 300); }
    el.onclick = (e)=>{ if(!e.target.closest('.toast-close')) dismiss(); };
    setTimeout(dismiss, duration);
}

// Preview foto sebelum diunggah (halaman Buat Laporan)
// Tampil sebagai kartu thumbnail rapi + tombol hapus. Kotak disembunyikan
// total saat belum ada file (tidak ada lagi img kosong yang rusak).
let fotoObjectURL = null;
function sembunyikanPreview() {
    const wrap = document.getElementById('preview-wrap');
    const zone = document.getElementById('drop-zone');
    if (wrap) wrap.hidden = true;
    if (zone) zone.style.borderColor = '';
    if (fotoObjectURL) { URL.revokeObjectURL(fotoObjectURL); fotoObjectURL = null; }
}
function previewFoto(input) {
    const wrap = document.getElementById('preview-wrap');
    const img = document.getElementById('preview-foto');
    const nama = document.getElementById('foto-nama');
    const meta = document.getElementById('foto-meta');
    const zone = document.getElementById('drop-zone');
    if (!wrap || !img) return;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 5 * 1024 * 1024) {
            showToast('Foto kebesaran (' + (file.size/1024/1024).toFixed(1) + ' MB). Maksimal 5 MB — kompres dulu ya.', 'error', 4000);
            input.value = '';
            sembunyikanPreview();
            return;
        }
        const allow = ['image/jpeg','image/png','image/webp'];
        if (file.type && !allow.includes(file.type)) {
            showToast('Format foto harus JPG, PNG, atau WEBP.', 'error');
            input.value = '';
            sembunyikanPreview();
            return;
        }
        if (fotoObjectURL) URL.revokeObjectURL(fotoObjectURL);
        fotoObjectURL = URL.createObjectURL(file);
        img.src = fotoObjectURL;
        if (nama) nama.textContent = file.name;
        if (meta) meta.textContent = (file.size/1024).toFixed(0) + ' KB • siap diunggah';
        wrap.hidden = false;
        if (zone) zone.style.borderColor = 'var(--success)';
        showToast('Foto terpasang. Klik Kirim Laporan kalau sudah yakin.', 'success');
    } else {
        sembunyikanPreview();
    }
}
function hapusFoto() {
    const input = document.getElementById('foto');
    if (input) input.value = '';
    sembunyikanPreview();
    showToast('Foto dihapus.', 'info');
}

// Drag & drop
document.addEventListener('DOMContentLoaded', function(){
    const zone = document.getElementById('drop-zone');
    const input = document.getElementById('foto');
    if (!zone || !input) return;
    ['dragenter','dragover'].forEach(ev => zone.addEventListener(ev, e=>{ e.preventDefault(); zone.classList.add('dragover'); }));
    ['dragleave','drop'].forEach(ev => zone.addEventListener(ev, e=>{ e.preventDefault(); zone.classList.remove('dragover'); }));
    zone.addEventListener('drop', e=>{
        const f = e.dataTransfer.files[0];
        if (f) { input.files = e.dataTransfer.files; previewFoto(input); }
    });
});

// Toggle tampil/sembunyi password
document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('.pass-toggle') : null;
    if (!btn) return;
    var wrap = btn.closest('.pass-wrap');
    var input = wrap ? wrap.querySelector('input') : null;
    if (!input) return;
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    var on = btn.querySelector('.ic-on');
    var off = btn.querySelector('.ic-off');
    if (on) on.hidden = show;
    if (off) off.hidden = !show;
});

// Character counter + strength
document.addEventListener('DOMContentLoaded', function(){
    const judul = document.getElementById('judul');
    const isi = document.getElementById('isi');
    const cj = document.getElementById('c-judul');
    const ci = document.getElementById('c-isi');
    const ct = document.getElementById('c-tanggapan');
    function bind(inp, out, max){
        if(!inp||!out) return;
        const upd=()=> out.textContent = inp.value.length + ' / ' + max + (inp.value.length>max*0.9?' • hampir penuh':'');
        inp.addEventListener('input', upd); upd();
    }
    bind(judul, cj, 150);
    bind(isi, ci, 3000);
    const ta = document.getElementById('isi');
    // tanggapan page uses same id 'isi'
    if (ct && ta) bind(ta, ct, 2000);

    // password strength
    function strength(pw){
        let s=0;
        if(pw.length>=8) s++;
        if(/[A-Z]/.test(pw)) s++;
        if(/[0-9]/.test(pw)) s++;
        if(/[^A-Za-z0-9]/.test(pw)) s++;
        return s;
    }
    function attach(pwId, barId, labelId){
        const pw=document.getElementById(pwId);
        const bar=document.getElementById(barId);
        const lab=document.getElementById(labelId);
        if(!pw||!bar) return;
        pw.addEventListener('input', ()=>{
            const sc=strength(pw.value);
            bar.className='pw-bar';
            if(pw.value.length===0){ if(lab) lab.textContent=''; return; }
            if(sc<=1){ bar.classList.add('weak'); if(lab) lab.textContent=' • lemah'; lab.style.color='#ef4444'; }
            else if(sc===2){ bar.classList.add('medium'); if(lab) lab.textContent=' • sedang'; lab.style.color='#f59e0b'; }
            else { bar.classList.add('strong'); if(lab) lab.textContent=' • kuat'; lab.style.color='#16a34a'; }
        });
    }
    attach('password','pw-bar','pw-strength');
    attach('password_baru','pw-bar2','pw-strength2');

    // Loading state pada tombol submit (khusus form POST yang benar-benar dikirim).
    // Tiga hal yang dijaga di sini:
    // 1) Pakai e.submitter kalau ada. Sebagian form punya DUA tombol submit
    //    (mis. "Tampilkan nama" / "Sembunyikan nama" di detail laporan).
    //    Tanpa ini, yang berputar selalu tombol pertama.
    // 2) Form dikunci sementara, jadi klik ganda atau Enter dua kali tidak
    //    menghasilkan dua laporan.
    // 3) Tombol TIDAK diaktifkan lagi pakai timer. Dulu ada timer 4 detik; kalau
    //    server lambat, tombolnya aktif lagi dan laporan bisa masuk dua kali.
    //    Pemulihan hanya saat halaman kembali dari cache browser (pageshow).
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!(f instanceof HTMLFormElement)) return;
        if (e.defaultPrevented) return;
        if ((f.getAttribute('method') || 'get').toLowerCase() !== 'post') return;

        var kirimPada = parseInt(f.dataset.kirimPada || '0', 10);
        if (kirimPada > 0 && (Date.now() - kirimPada) < 10000) { e.preventDefault(); return; }
        f.dataset.kirimPada = String(Date.now());

        var btn = (e.submitter && e.submitter.type === 'submit')
            ? e.submitter
            : f.querySelector('button[type="submit"]');
        if (!btn) return;
        if (btn.dataset.orig === undefined) btn.dataset.orig = btn.innerHTML;

        // Tunda satu tick supaya nilai tombol yang diklik tetap ikut terkirim
        // walau browser mengumpulkan data form setelah event ini selesai.
        window.setTimeout(function () {
            btn.classList.add('is-loading');
            btn.disabled = true;
            btn.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span> Memproses…';
        }, 0);
    });
});

// Halaman dipulihkan dari cache browser (tombol Back/Forward): tombol submit
// terakhir bisa menggantung sebagai "Memproses…". Kembalikan ke keadaan semula.
window.addEventListener('pageshow', function (e) {
    if (!e.persisted && !document.querySelector('button.is-loading')) return;
    document.querySelectorAll('form[data-kirim-pada]').forEach(function (f) {
        f.removeAttribute('data-kirim-pada');
    });
    document.querySelectorAll('button.is-loading').forEach(function (btn) {
        btn.classList.remove('is-loading');
        btn.disabled = false;
        if (btn.dataset.orig !== undefined) btn.innerHTML = btn.dataset.orig;
    });
});

// CATATAN: .alert di aplikasi ini SELALU konten tetap yang harus bisa dibaca
// kapan saja — alasan penolakan laporan, pesan error validasi form, peringatan
// hapus akun, dan instruksi petugas. Dulu ada kode yang menghapus semua .alert
// setelah 5 detik (mirip toast); itu salah, karena informasinya jadi hilang
// sebelum dibaca. Pesan sementara (flash) sudah ditangani showToast(), jadi
// blok auto-hide itu dihapus.

// Helper global salin tiket pakai toast (dipakai di buat_laporan & detail)
function salinTiket(id = 'ticket-num') {
    const el = document.getElementById(id);
    const t = el ? el.innerText.trim() : '';
    if (!t) return showToast('Tiket tidak ditemukan.', 'error');
    navigator.clipboard.writeText(t).then(() => showToast('Tiket disalin: ' + t, 'success')).catch(() => showToast('Gagal menyalin tiket.', 'error'));
}
function salinTeks(teks) {
    navigator.clipboard.writeText(teks).then(() => showToast('Disalin: ' + teks, 'success')).catch(() => showToast('Gagal menyalin.', 'error'));
}

// Popup konfirmasi modern (pengganti confirm() / alert() browser)
// Muncul di kanan atas sebagai toast dengan 2 tombol — tidak memblok halaman.
function showConfirm(msg, opts) {
    opts = opts || {};
    const okLabel = opts.okLabel || 'Ya, lanjutkan';
    const cancelLabel = opts.cancelLabel || 'Batal';
    const type = opts.type || 'info'; // 'info' | 'error'
    let wrap = document.querySelector('.toast-container');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-container'; document.body.appendChild(wrap); }
    return new Promise(function (resolve) {
        const el = document.createElement('div');
        el.className = 'toast toast-' + type + ' toast-confirm';
        el.innerHTML = '<span>' + msg + '</span><span class="toast-confirm-actions">'
            + '<button type="button" class="btn btn-sm btn-outline toast-confirm-cancel">' + cancelLabel + '</button>'
            + '<button type="button" class="btn btn-sm btn-primary toast-confirm-ok">' + okLabel + '</button>'
            + '</span>';
        const okBtn = el.querySelector('.toast-confirm-ok');
        const cancelBtn = el.querySelector('.toast-confirm-cancel');
        function cleanup() {
            okBtn.removeEventListener('click', onOk);
            cancelBtn.removeEventListener('click', onCancel);
            el.classList.add('toast-out');
            setTimeout(function () { el.remove(); }, 300);
        }
        function onOk() { cleanup(); resolve(true); }
        function onCancel() { cleanup(); resolve(false); }
        okBtn.addEventListener('click', onOk);
        cancelBtn.addEventListener('click', onCancel);
        // klik area toast = batal (jangan kirim)
        el.addEventListener('click', function (e) {
            if (!e.target.closest('button')) onCancel();
        });
        // Esc = batal
        function onEsc(e) { if (e.key === 'Escape') { onCancel(); document.removeEventListener('keydown', onEsc); } }
        document.addEventListener('keydown', onEsc);
        wrap.appendChild(el);
        okBtn.focus();
    });
}

// Dialog isian teks — pengganti prompt() bawaan browser.
// Mengembalikan Promise<string|null>. Fokus terkurung di dalam dialog,
// Esc = batal, Enter = simpan.
function showPrompt(judul, nilaiAwal, opts) {
    opts = opts || {};
    return new Promise(function (resolve) {
        const wrap = document.createElement('div');
        wrap.className = 'prompt-modal';
        wrap.innerHTML =
            '<div class="prompt-modal-backdrop" data-prompt-batal></div>' +
            '<div class="prompt-modal-box" role="dialog" aria-modal="true" aria-labelledby="prompt-judul">' +
                '<h3 class="prompt-modal-title" id="prompt-judul"></h3>' +
                '<input type="text" class="prompt-modal-input" autocomplete="off" maxlength="' + (Number(opts.maxlength) || 60) + '">' +
                '<div class="prompt-modal-actions">' +
                    '<button type="button" class="btn btn-outline btn-sm" data-prompt-batal>' + (opts.cancelLabel || 'Batal') + '</button>' +
                    '<button type="button" class="btn btn-primary btn-sm" data-prompt-ok>' + (opts.okLabel || 'Simpan') + '</button>' +
                '</div>' +
            '</div>';

        const box = wrap.querySelector('.prompt-modal-box');
        const input = wrap.querySelector('.prompt-modal-input');
        wrap.querySelector('.prompt-modal-title').textContent = judul;
        input.value = nilaiAwal == null ? '' : String(nilaiAwal);

        const fokusAwal = document.activeElement;
        let selesai = false;

        function tutup(hasil) {
            if (selesai) return;
            selesai = true;
            document.removeEventListener('keydown', onKey, true);
            wrap.remove();
            if (fokusAwal && typeof fokusAwal.focus === 'function') fokusAwal.focus();
            resolve(hasil);
        }
        function simpan() {
            const v = input.value.trim();
            if (v === '') { input.focus(); return; }
            tutup(v);
        }
        function onKey(e) {
            if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); tutup(null); return; }
            if (e.key === 'Enter' && e.target === input) { e.preventDefault(); simpan(); return; }
            if (e.key === 'Tab') {
                const f = box.querySelectorAll('input, button');
                const pertama = f[0], terakhir = f[f.length - 1];
                if (e.shiftKey && document.activeElement === pertama) { e.preventDefault(); terakhir.focus(); }
                else if (!e.shiftKey && document.activeElement === terakhir) { e.preventDefault(); pertama.focus(); }
            }
        }
        wrap.addEventListener('click', function (e) {
            if (e.target.closest('[data-prompt-ok]')) simpan();
            else if (e.target.closest('[data-prompt-batal]')) tutup(null);
        });
        document.addEventListener('keydown', onKey, true);
        document.body.appendChild(wrap);
        input.focus();
        input.select();
    });
}

// Form "Ubah" kategori: dulu memakai prompt() bawaan browser.
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('js-ubah-kategori')) return;
    e.preventDefault();
    const inputNama = form.querySelector('[name="nama"]');
    if (!inputNama) return;
    showPrompt('Nama kategori baru', form.getAttribute('data-nama') || '', { maxlength: 60 }).then(function (nama) {
        if (nama === null) return;
        inputNama.value = nama;
        form.classList.remove('js-ubah-kategori');
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
    });
}, true);

// Ubah semua form pakai onsubmit="return confirm(...)" jadi toast-confirm tanpa reload kode HTML:
// Form ditandai otomatis: tidak perlu ubah PHP, cukup tangkap submit event.
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const attr = form.getAttribute('onsubmit');
    if (!attr || attr.indexOf('confirm(') === -1) return;
    // ambil pesan dari onsubmit="return confirm('...')"
    const m = attr.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
    const msg = m ? m[2].replace(/\\'/g, "'").replace(/\\"/g, '"') : 'Yakin lanjutkan?';
    // Simpan tombol yang benar-benar diklik. requestSubmit() TANPA argumen
    // tidak mengirim name/value tombol sama sekali, jadi form yang nilainya
    // dibawa <button name="..." value="..."> (mis. tombol Anonim di detail
    // laporan) akan terkirim tanpa nilai itu -> server tidak melakukan apa-apa
    // dan pengguna tidak melihat pesan apa pun.
    const submitter = (e.submitter && e.submitter.type === 'submit') ? e.submitter : null;
    // cegah submit asli + matikan confirm() browser
    e.preventDefault();
    form.removeAttribute('onsubmit');
    form.setAttribute('data-confirm-bound', '1');
    showConfirm(msg, { okLabel: 'Ya', cancelLabel: 'Batal', type: 'error' }).then(function (ok) {
        if (ok) {
            // kirim ulang tanpa handler confirm (hindari loop), bawa tombolnya
            if (typeof form.requestSubmit === 'function') form.requestSubmit(submitter || undefined);
            else form.submit();
        } else {
            // kembalikan handler kalau dibatalkan (supaya klik kedua tetap konfirmasi)
            form.setAttribute('onsubmit', attr);
        }
    });
}, true);

// Link pakai onclick="return confirm(...)" / href notifikasi?hapus_dibaca dll — ubah jadi toast juga
document.addEventListener('click', function (e) {
    const a = e.target.closest ? e.target.closest('a[onclick*="confirm("]') : null;
    if (!a) return;
    const attr = a.getAttribute('onclick');
    if (!attr || attr.indexOf('confirm(') === -1) return;
    e.preventDefault();
    const m = attr.match(/confirm\s*\(\s*(['"])(.*?)\1\s*\)/);
    const msg = m ? m[2].replace(/\\'/g, "'").replace(/\\"/g, '"') : 'Yakin lanjutkan?';
    const href = a.getAttribute('href');
    a.removeAttribute('onclick');
    showConfirm(msg, { okLabel: 'Ya', cancelLabel: 'Batal', type: 'error' }).then(function (ok) {
        if (ok) {
            if (href && href !== '#') window.location.href = href;
        } else {
            a.setAttribute('onclick', attr);
        }
    });
}, true);

// Dropdown navbar (bell & avatar): buka/tutup, klik di luar menutup, Esc menutup
function tutupSemuaDropdown(kecuali) {
    document.querySelectorAll('.dropdown-menu.open').forEach(function (m) {
        if (m !== kecuali) m.classList.remove('open');
    });
}
document.addEventListener('click', function (e) {
    const btn = e.target.closest ? e.target.closest('[data-dropdown-btn]') : null;
    if (btn) {
        const menu = document.querySelector('[data-dropdown-menu="' + btn.getAttribute('data-dropdown-btn') + '"]');
        if (!menu) return;
        const sedangBuka = menu.classList.contains('open');
        tutupSemuaDropdown();
        if (!sedangBuka) menu.classList.add('open');
        return;
    }
    if (!e.target.closest || !e.target.closest('.dropdown-menu')) tutupSemuaDropdown();
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') tutupSemuaDropdown();
});

// Tema terang / gelap. Disimpan di browser (localStorage 'sapa-theme'):
// 'light' | 'dark' | 'auto' (auto = ikut pengaturan sistem perangkat).
function temaAktif() {
    try { return localStorage.getItem('sapa-theme') || 'auto'; }
    catch (e) { return 'auto'; }
}
function temaEfektif() {
    const t = temaAktif();
    if (t === 'dark') return 'dark';
    if (t === 'light') return 'light';
    return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
}
function terapkanTema() {
    document.documentElement.setAttribute('data-theme', temaEfektif());
}
function setTheme(mode, animate) {
    if (['light', 'dark', 'auto'].indexOf(mode) === -1) mode = 'auto';
    try { localStorage.setItem('sapa-theme', mode); } catch (e) {}
    function terapkan() {
        terapkanTema();
        sinkronPilihanTema();
        sinkronBadge();
    }
    var kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (animate && !kurangiGerak && typeof document.startViewTransition === 'function') {
        var sudah = false;
        function sekali() {
            if (sudah) return;
            sudah = true;
            terapkan();
        }
        document.startViewTransition(sekali);
        // Jaring aman: tetap terapkan tema walau callback transisi tertunda.
        window.setTimeout(sekali, 150);
    } else {
        terapkan();
    }
}
function toggleTheme() {
    setTheme(temaEfektif() === 'dark' ? 'light' : 'dark', true);
}
// Tandai opsi tema yang aktif di halaman Pengaturan
function sinkronPilihanTema() {
    const aktif = temaAktif();
    document.querySelectorAll('[data-theme-opt]').forEach(function (el) {
        el.classList.toggle('active', el.getAttribute('data-theme-opt') === aktif);
    });
}
// Preferensi: tampilkan/sembunyikan angka badge di ikon bell
function sinkronBadge() {
    let tampil = true;
    try { tampil = localStorage.getItem('sapa-show-badge') !== '0'; } catch (e) {}
    const badge = document.getElementById('nav-notif-badge');
    if (badge) badge.style.display = tampil ? '' : 'none';
    const sw = document.getElementById('pref-badge');
    if (sw) sw.checked = tampil;
}
function toggleBadgePref(checkbox) {
    try { localStorage.setItem('sapa-show-badge', checkbox.checked ? '1' : '0'); } catch (e) {}
    sinkronBadge();
}
document.addEventListener('DOMContentLoaded', function () {
    terapkanTema();
    sinkronPilihanTema();
    sinkronBadge();
    // Kalau tema = auto, ikuti perubahan sistem secara live
    if (window.matchMedia) {
        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        const onChange = function () { if (temaAktif() === 'auto') terapkanTema(); };
        if (mq.addEventListener) mq.addEventListener('change', onChange);
        else if (mq.addListener) mq.addListener(onChange);
    }
    // Klik opsi tema di halaman Pengaturan
    document.querySelectorAll('[data-theme-opt]').forEach(function (el) {
        el.addEventListener('click', function () { setTheme(el.getAttribute('data-theme-opt'), true); });
    });
    // Sinkron kartu pilihan (fallback jika browser belum dukung :has)
    function sinkronPilihan() {
        document.querySelectorAll('.jenis-opts').forEach(function (wrap) {
            wrap.querySelectorAll('.vis-opt').forEach(function (label) {
                const radio = label.querySelector('input[type="radio"]');
                label.classList.toggle('active', !!(radio && radio.checked));
            });
        });
    }
    document.querySelectorAll('.jenis-opts input[type="radio"]').forEach(function (r) {
        r.addEventListener('change', sinkronPilihan);
    });
    sinkronPilihan();
});

// Tombol kembali ke atas: muncul setelah scroll ke bawah, lalu gulir halus ke atas
document.addEventListener('DOMContentLoaded', function () {
    const tombol = document.getElementById('scrollTop');
    if (!tombol) return;
    let ticking = false;
    function perbarui() {
        tombol.classList.toggle('show', window.scrollY > 320);
        ticking = false;
    }
    window.addEventListener('scroll', function () {
        if (!ticking) {
            window.requestAnimationFrame(perbarui);
            ticking = true;
        }
    }, { passive: true });
    perbarui();
    tombol.addEventListener('click', function () {
        const kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: kurangiGerak ? 'auto' : 'smooth' });
    });
});

// Diagram laporan: animasi saat masuk layar + tooltip, hover, klik, dan keyboard
document.addEventListener('DOMContentLoaded', function () {
    const diagrams = document.querySelectorAll('[data-chart]');
    if (!diagrams.length) return;

    const kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Tooltip tunggal, dipakai ulang semua diagram
    const tip = document.createElement('div');
    tip.className = 'chart-tooltip';
    tip.setAttribute('role', 'status');
    tip.setAttribute('aria-live', 'polite');
    document.body.appendChild(tip);

    function isiTip(el) {
        tip.textContent = '';
        const label = document.createElement('strong');
        label.textContent = el.getAttribute('data-label') || '';
        const nilai = document.createTextNode(' · ' + (el.getAttribute('data-value') || '0') + ' laporan');
        const persen = document.createElement('span');
        persen.className = 'tip-pct';
        persen.textContent = '(' + (el.getAttribute('data-pct') || '0') + '%)';
        tip.appendChild(label);
        tip.appendChild(nilai);
        tip.appendChild(persen);
    }

    function posisikanTip(x, y) {
        const pad = 8;
        const lebar = tip.offsetWidth;
        const tinggi = tip.offsetHeight;
        const kiri = Math.min(Math.max(x, lebar / 2 + pad), window.innerWidth - lebar / 2 - pad);
        const atas = y - tinggi - 14;
        const bawah = y + 14;
        if (atas < pad && bawah + tinggi < window.innerHeight - pad) {
            tip.classList.add('below');
        } else {
            tip.classList.remove('below');
        }
        tip.style.left = kiri + 'px';
        tip.style.top = y + 'px';
    }

    function tampilkanTip(el, x, y) {
        isiTip(el);
        tip.classList.add('show');
        posisikanTip(x, y);
    }

    function sembunyikanTip() {
        tip.classList.remove('show');
    }

    function tandaiAktif(chart, label) {
        const ada = label !== null && label !== undefined;
        chart.querySelectorAll('[data-chart-tip]').forEach(function (el) {
            el.classList.toggle('is-active', ada && el.getAttribute('data-label') === label);
        });
        chart.classList.toggle('has-active', ada);
    }

    function pilih(el) {
        const chart = el.closest('[data-chart]');
        if (!chart) return;
        const label = el.getAttribute('data-label');
        const sudah = el.classList.contains('is-selected');
        chart.querySelectorAll('[data-chart-tip]').forEach(function (item) {
            const cocok = item.getAttribute('data-label') === label;
            const aktif = !sudah && cocok;
            item.classList.toggle('is-selected', aktif);
            if (item.hasAttribute('aria-pressed')) item.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        });
    }

    // Animasi gambar diagram saat pertama kali terlihat
    if (!kurangiGerak && 'IntersectionObserver' in window) {
        const pengamat = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    pengamat.unobserve(entry.target);
                }
            });
        }, { threshold: .2 });
        diagrams.forEach(function (chart) { pengamat.observe(chart); });
    } else {
        diagrams.forEach(function (chart) { chart.classList.add('is-visible'); });
    }

    // Jaring aman: diagram yang sudah ada di layar saat load tetap dianimasikan
    setTimeout(function () {
        diagrams.forEach(function (chart) {
            if (chart.classList.contains('is-visible')) return;
            const r = chart.getBoundingClientRect();
            if (r.top < window.innerHeight && r.bottom > 0) chart.classList.add('is-visible');
        });
    }, 150);

    diagrams.forEach(function (chart) {
        chart.querySelectorAll('[data-chart-tip]').forEach(function (el) {
            el.addEventListener('mouseenter', function (e) {
                tandaiAktif(chart, el.getAttribute('data-label'));
                tampilkanTip(el, e.clientX, e.clientY);
            });
            el.addEventListener('mousemove', function (e) {
                if (tip.classList.contains('show')) posisikanTip(e.clientX, e.clientY);
            });
            el.addEventListener('mouseleave', function () {
                tandaiAktif(chart, null);
                sembunyikanTip();
            });
            el.addEventListener('focus', function () {
                tandaiAktif(chart, el.getAttribute('data-label'));
                const r = el.getBoundingClientRect();
                tampilkanTip(el, r.left + r.width / 2, r.top - 2);
            });
            el.addEventListener('blur', function () {
                tandaiAktif(chart, null);
                sembunyikanTip();
            });
            el.addEventListener('click', function (e) {
                e.stopPropagation();
                pilih(el);
                if (!el.classList.contains('is-selected')) {
                    tandaiAktif(chart, null);
                    sembunyikanTip();
                    return;
                }
                const r = el.getBoundingClientRect();
                const x = e.clientX || (r.left + r.width / 2);
                const y = e.clientY || (r.top - 2);
                tandaiAktif(chart, el.getAttribute('data-label'));
                tampilkanTip(el, x, y);
            });
            el.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    pilih(el);
                    if (!el.classList.contains('is-selected')) {
                        tandaiAktif(chart, null);
                        sembunyikanTip();
                    }
                }
                if (e.key === 'Escape') {
                    tandaiAktif(chart, null);
                    sembunyikanTip();
                }
            });
        });
    });

    // Sentuh/klik di luar diagram: tutup tooltip dan lepas sorotan
    document.addEventListener('pointerdown', function (e) {
        if (!e.target.closest || !e.target.closest('[data-chart-tip]')) {
            diagrams.forEach(function (chart) { tandaiAktif(chart, null); });
        }
    }, true);
    document.addEventListener('click', function (e) {
        if (!e.target.closest || !e.target.closest('[data-chart-tip]')) sembunyikanTip();
    });
    window.addEventListener('scroll', sembunyikanTip, { passive: true });
});

/* ============================================================
   INTERAKSI & ANIMASI GLOBAL
   ============================================================ */
(function () {
    'use strict';

    var kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function saatSiap(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn, { once: true });
        } else {
            fn();
        }
    }

    /* ---------- Progress bar + navbar saat scroll ---------- */
    function initScrollUI() {
        var nav = document.querySelector('.navbar');
        var bar = document.getElementById('scroll-progress-bar');

        function perbarui() {
            var y = window.scrollY || document.documentElement.scrollTop || 0;
            if (nav) nav.classList.toggle('is-scrolled', y > 6);
            if (bar) {
                var max = document.documentElement.scrollHeight - window.innerHeight;
                var progres = max > 0 ? Math.min(1, Math.max(0, y / max)) : 0;
                bar.style.transform = 'scaleX(' + progres + ')';
            }
        }

        window.addEventListener('scroll', perbarui, { passive: true });
        window.addEventListener('resize', perbarui, { passive: true });
        window.addEventListener('load', perbarui);
        window.addEventListener('pageshow', perbarui);
        perbarui();
    }

    /* ---------- Scroll reveal + stagger ---------- */
    function initReveal() {
        if (kurangiGerak) return;

        var selektor = [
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

        var terlihat = new Set();
        var items = [];
        Array.prototype.forEach.call(document.querySelectorAll(selektor), function (el) {
            if (terlihat.has(el)) return;
            if (el.closest('[hidden]')) return;
            terlihat.add(el);
            items.push(el);
        });
        if (!items.length) return;

        items.forEach(function (el) {
            el.classList.add('reveal');
            var induk = el.parentElement;
            if (!induk) return;
            var saudara = Array.prototype.filter.call(induk.children, function (anak) {
                return anak.classList.contains('reveal');
            });
            var urutan = saudara.indexOf(el);
            if (urutan > 0) {
                el.style.setProperty('--reveal-delay', Math.min(urutan, 6) * 55 + 'ms');
            }
        });

        function tampilkanSemua() {
            items.forEach(function (el) { el.classList.add('is-revealed'); });
        }

        function periksa(ambang) {
            var batas = window.innerHeight * (ambang || 1.1);
            items.forEach(function (el) {
                if (el.classList.contains('is-revealed')) return;
                var r = el.getBoundingClientRect();
                if (r.top < batas && r.bottom > -40) {
                    el.classList.add('is-revealed');
                }
            });
        }

        var terakhirCek = 0;
        function cekSaatScroll() {
            var sekarang = Date.now();
            if (sekarang - terakhirCek < 120) return;
            terakhirCek = sekarang;
            periksa(1);
        }

        window.addEventListener('scroll', cekSaatScroll, { passive: true });
        window.addEventListener('resize', cekSaatScroll, { passive: true });
        window.setTimeout(function () { periksa(1.05); }, 80);

        if (!('IntersectionObserver' in window)) {
            tampilkanSemua();
            return;
        }

        var pengamat = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                pengamat.unobserve(entry.target);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -8% 0px' });

        items.forEach(function (el) { pengamat.observe(el); });

        // Jaring aman: elemen yang sudah ada di layar tetap tampil meski observer telat.
        setTimeout(function () { periksa(1.1); }, 900);
    }

    /* ---------- Angka statistik naik saat masuk layar ---------- */
    function initCounters() {
        if (kurangiGerak) return;

        var angka = document.querySelectorAll('.stat-num, .chart-total, .donut-total');
        if (!angka.length) return;

        function hitung(el) {
            if (el.dataset.countSelesai === '1') return true;
            // Tab tak terlihat: requestAnimationFrame dijeda, jadi jangan ubah
            // angka asli dulu (biar tidak mentok di 0). Coba lagi saat terlihat.
            if (document.hidden) return false;
            el.dataset.countSelesai = '1';
            var teks = (el.textContent || '').trim();
            var cocok = teks.match(/^([0-9][0-9.,]*)([\s\S]*)$/);
            if (!cocok) return true;
            var target = parseInt(cocok[1].replace(/[^0-9]/g, ''), 10);
            if (!isFinite(target) || target <= 0) return true;
            var akhiran = cocok[2];
            var pakaiPemisah = cocok[1].indexOf('.') !== -1;
            function formatAngka(n) {
                return pakaiPemisah ? n.toLocaleString('id-ID') : String(n);
            }
            el.setAttribute('aria-label', teks);
            el.classList.add('is-counting');
            var mulai = performance.now();
            var durasi = 850;

            function langkah(sekarang) {
                var p = Math.min(1, (sekarang - mulai) / durasi);
                var halus = 1 - Math.pow(1 - p, 3);
                el.textContent = formatAngka(Math.round(target * halus)) + akhiran;
                if (p < 1) {
                    window.requestAnimationFrame(langkah);
                } else {
                    el.textContent = formatAngka(target) + akhiran;
                    el.classList.remove('is-counting');
                }
            }
            window.requestAnimationFrame(langkah);
            // Jaring pengaman: pastikan angka akhir selalu benar walau
            // requestAnimationFrame dijeda (tab/window tak terlihat).
            window.setTimeout(function () {
                if (!el.classList.contains('is-counting')) return;
                el.textContent = formatAngka(target) + akhiran;
                el.classList.remove('is-counting');
            }, durasi + 400);
            return true;
        }

        if (!('IntersectionObserver' in window)) {
            Array.prototype.forEach.call(angka, hitung);
            return;
        }

        var pengamat = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                if (hitung(entry.target)) pengamat.unobserve(entry.target);
            });
        }, { threshold: 0.35 });

        Array.prototype.forEach.call(angka, function (el) {
            if (!el.closest('[hidden]')) pengamat.observe(el);
        });
    }

    /* ---------- Efek ripple pada tombol / kartu klik ---------- */
    function initRipple() {
        if (kurangiGerak) return;

        document.addEventListener('pointerdown', function (e) {
            if (e.button !== undefined && e.button !== 0) return;
            var host = e.target.closest ? e.target.closest('.btn, .nav-avatar-btn, .tab, .page-num, .theme-opt, .vis-opt, .dropdown-item') : null;
            if (!host || host.disabled || host.getAttribute('aria-disabled') === 'true') return;
            var kotak = host.getBoundingClientRect();
            if (!kotak.width || !kotak.height) return;
            var ukuran = Math.max(kotak.width, kotak.height) * 2;
            var ripple = document.createElement('span');
            ripple.className = 'ripple';
            ripple.style.width = ripple.style.height = ukuran + 'px';
            ripple.style.left = (e.clientX - kotak.left - ukuran / 2) + 'px';
            ripple.style.top = (e.clientY - kotak.top - ukuran / 2) + 'px';
            host.appendChild(ripple);
            ripple.addEventListener('animationend', function () { ripple.remove(); }, { once: true });
        }, { passive: true });
    }

    /* ---------- Menu mobile: aria, tutup saat klik link / luar / Esc ---------- */
    function initMobileNav() {
        var tombol = document.querySelector('.nav-toggle');
        var menu = document.getElementById('nav-menu');
        if (!tombol || !menu) return;

        function sinkron() {
            var terbuka = menu.classList.contains('open');
            tombol.classList.toggle('is-open', terbuka);
            tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            tombol.setAttribute('aria-label', terbuka ? 'Tutup menu' : 'Buka menu');
        }

        tombol.addEventListener('click', function () {
            window.setTimeout(sinkron, 0);
        });
        menu.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                menu.classList.remove('open');
                sinkron();
            }
        });
        document.addEventListener('click', function (e) {
            if (!menu.classList.contains('open')) return;
            if (e.target.closest('.nav-toggle') || e.target.closest('.nav-menu')) return;
            menu.classList.remove('open');
            sinkron();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.classList.contains('open')) {
                menu.classList.remove('open');
                sinkron();
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 720 && menu.classList.contains('open')) {
                menu.classList.remove('open');
                sinkron();
            }
        });
        sinkron();
    }

    /* ---------- FAQ: buka/tutup halus tanpa merusak <details> ---------- */
    function initFaq() {
        if (kurangiGerak) return;

        Array.prototype.forEach.call(document.querySelectorAll('.faq-item'), function (item) {
            var ringkas = item.querySelector('summary');
            if (!ringkas || item.querySelector('.faq-body')) return;

            var badan = document.createElement('div');
            badan.className = 'faq-body';
            var isi = document.createElement('div');
            isi.className = 'faq-body-inner';
            while (ringkas.nextSibling) isi.appendChild(ringkas.nextSibling);
            badan.appendChild(isi);
            item.appendChild(badan);

            ringkas.addEventListener('click', function (e) {
                if (item.dataset.faqAnimasi === '1') {
                    e.preventDefault();
                    return;
                }
                e.preventDefault();
                item.dataset.faqAnimasi = '1';
                var selesai = false;
                var menutup = item.open;

                function beres() {
                    if (selesai) return;
                    selesai = true;
                    item.classList.remove('is-closing');
                    if (menutup) {
                        item.open = false;
                        badan.style.height = '';
                    } else {
                        badan.style.height = 'auto';
                    }
                    delete item.dataset.faqAnimasi;
                }

                if (menutup) {
                    item.classList.add('is-closing');
                    badan.style.height = badan.scrollHeight + 'px';
                    void badan.offsetHeight;
                    window.requestAnimationFrame(function () {
                        badan.style.height = '0px';
                    });
                } else {
                    item.open = true;
                    badan.style.height = '0px';
                    void badan.offsetHeight;
                    window.requestAnimationFrame(function () {
                        badan.style.height = badan.scrollHeight + 'px';
                    });
                }

                badan.addEventListener('transitionend', function onEnd(ev) {
                    if (ev.target !== badan || ev.propertyName !== 'height') return;
                    badan.removeEventListener('transitionend', onEnd);
                    beres();
                });
                window.setTimeout(beres, 430);
            });
        });
    }

    /* ---------- Baris tabel masuk berurutan ---------- */
    function initTableRows() {
        if (kurangiGerak) return;

        Array.prototype.forEach.call(document.querySelectorAll('.table-wrap'), function (wrap) {
            var baris = wrap.querySelectorAll('tbody tr');
            if (!baris.length) return;
            Array.prototype.forEach.call(baris, function (tr, i) {
                tr.style.setProperty('--row-i', Math.min(i, 8));
            });

            function tampilkan() { wrap.classList.add('rows-in'); }

            if (!('IntersectionObserver' in window)) {
                tampilkan();
                return;
            }
            var pengamat = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    tampilkan();
                    pengamat.unobserve(wrap);
                });
            }, { threshold: 0.1 });
            pengamat.observe(wrap);
        });
    }

    saatSiap(function () {
        initScrollUI();
        initReveal();
        initCounters();
        initRipple();
        initMobileNav();
        initFaq();
        initTableRows();
    });
})();

/* ============================================================
   PERTAHANKAN POSISI SCROLL SAAT PAGINATION / FILTER
   ============================================================ */
(function () {
    'use strict';

    var PREFIX = 'sapa-scroll:';

    function kunci(path) {
        return PREFIX + path;
    }

    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('.pagination a[href], .filter-tabs a[href]') : null;
        if (!a) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download')) return;
        var href = a.getAttribute('href');
        if (!href || href.charAt(0) === '#') return;
        if (/^(mailto:|tel:|javascript:)/i.test(href)) return;
        var url;
        try { url = new URL(a.href, location.href); } catch (err) { return; }
        if (url.origin !== location.origin) return;
        if (url.pathname !== location.pathname) return;
        if (url.search === location.search && url.hash === location.hash) return;
        try {
            sessionStorage.setItem(kunci(location.pathname), String(window.scrollY || window.pageYOffset || 0));
        } catch (err) {}
    }, true);

    var target = null;
    var sudahBaca = false;

    function bacaTarget() {
        if (sudahBaca) return;
        sudahBaca = true;
        var raw = null;
        try { raw = sessionStorage.getItem(kunci(location.pathname)); } catch (err) {}
        if (raw === null) return;
        try { sessionStorage.removeItem(kunci(location.pathname)); } catch (err) {}
        var n = parseInt(raw, 10);
        if (isFinite(n) && n > 0) target = n;
    }

    function pulihkan() {
        bacaTarget();
        if (target === null) return;
        window.scrollTo(0, target);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pulihkan, { once: true });
    } else {
        pulihkan();
    }
    window.addEventListener('load', pulihkan);
    window.setTimeout(pulihkan, 120);
})();

/* ============================================================
   LIVE SEARCH — cari langsung tanpa reload
   ============================================================ */
(function () {
    'use strict';

    if (!window.fetch || typeof AbortController === 'undefined' || typeof WeakMap === 'undefined' || typeof URLSearchParams === 'undefined') return;

    var kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var petaState = new WeakMap();

    function ambilState(form) {
        var s = petaState.get(form);
        if (!s) {
            s = { timer: null, controller: null, lastUrl: '' };
            petaState.set(form, s);
        }
        return s;
    }

    function buatUrl(form) {
        var params = new URLSearchParams();
        new FormData(form).forEach(function (v, k) {
            if (String(v).trim() !== '') params.append(k, v);
        });
        var qs = params.toString();
        return window.location.pathname + (qs ? '?' + qs : '');
    }

    function tandaiBaris(kartu) {
        if (kurangiGerak) return;
        var wrap = kartu.querySelector('.table-wrap');
        if (!wrap || wrap.classList.contains('rows-in')) return;
        Array.prototype.forEach.call(wrap.querySelectorAll('tbody tr'), function (tr, i) {
            tr.style.setProperty('--row-i', Math.min(i, 8));
        });
        void wrap.offsetWidth;
        wrap.classList.add('rows-in');
    }

    function cari(form, langsung) {
        var input = form.querySelector('input[name="q"]');
        var kartu = form.closest('.card');
        if (!input || !kartu) return;

        var s = ambilState(form);
        if (s.timer) { clearTimeout(s.timer); s.timer = null; }

        function jalan() {
            var nilai = input.value;
            var url = buatUrl(form);
            if (s.lastUrl === url) return;
            if (s.controller) { try { s.controller.abort(); } catch (e) {} }
            var ctrl = new AbortController();
            s.controller = ctrl;
            form.classList.add('is-searching');

            fetch(url, {
                headers: { 'X-Requested-With': 'fetch' },
                credentials: 'same-origin',
                signal: ctrl.signal
            }).then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.text();
            }).then(function (html) {
                if (input.value !== nilai) return; // user masih mengetik, biarkan request berikutnya
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var kartuBaru = null;
                Array.prototype.forEach.call(doc.querySelectorAll('.card'), function (c) {
                    if (!kartuBaru && c.querySelector('form.search-form')) kartuBaru = c;
                });
                if (!kartuBaru) return;
                kartu.innerHTML = kartuBaru.innerHTML;
                var inputBaru = kartu.querySelector('input[name="q"]');
                if (inputBaru) {
                    inputBaru.focus();
                    try { inputBaru.setSelectionRange(inputBaru.value.length, inputBaru.value.length); } catch (e) {}
                }
                tandaiBaris(kartu);
                s.lastUrl = url;
                if (window.history && history.replaceState) {
                    history.replaceState(history.state, '', url);
                }
                document.dispatchEvent(new CustomEvent('sapa:hasil-diupdate', { detail: { kartu: kartu } }));
            }).catch(function (err) {
                if (err && err.name === 'AbortError') return;
                s.lastUrl = '';
            }).then(function () {
                if (s.controller === ctrl) form.classList.remove('is-searching');
            });
        }

        if (langsung) jalan();
        else s.timer = window.setTimeout(jalan, 260);
    }

    document.addEventListener('input', function (e) {
        var el = e.target;
        if (!el || !el.matches || !el.matches('form.search-form input[name="q"]')) return;
        cari(el.closest('form.search-form'), false);
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.classList || !form.classList.contains('search-form')) return;
        e.preventDefault();
        cari(form, true);
    }, true);

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var el = e.target;
        if (!el || !el.matches || !el.matches('form.search-form input[name="q"]')) return;
        if (el.value === '') return;
        el.value = '';
        cari(el.closest('form.search-form'), true);
    });
})();

/* ============================================================
   DROPDOWN KACA UNTUK <select>
   ------------------------------------------------------------
   Popup <select> bawaan browser tidak bisa digayakan dan di tema
   gelap sering tampil putih dengan teks terang. Kontrol aslinya
   tetap dipakai untuk pengiriman form + validasi; daftar pilihannya
   kita gambar sendiri supaya ikut bahasa visual kaca.
   ============================================================ */
(function () {
    'use strict';

    var idUrut = 0;
    var terbuka = null;   // instance yang panelnya sedang terbuka

    var SVG_CHEVRON = '<svg class="gs-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    var SVG_CHECK = '<svg class="gs-opt-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>';

    function rapikan(teks) {
        return (teks || '').replace(/\s+/g, ' ').trim();
    }

    /* Teks label field, tanpa ikut membaca isi <select> di dalamnya */
    function namaField(sel) {
        var label = sel.labels && sel.labels[0];
        if (!label) return rapikan(sel.getAttribute('aria-label'));
        var salin = label.cloneNode(true);
        var buang = salin.querySelectorAll('select, button, .gs-err');
        for (var i = 0; i < buang.length; i++) buang[i].remove();
        return rapikan(salin.textContent).replace(/\s*\*+\s*$/, '');
    }

    function teksNilai(sel) {
        var opsi = sel.options[sel.selectedIndex];
        return opsi ? rapikan(opsi.textContent) : '';
    }

    function buatPanel(inst) {
        var sel = inst.sel;
        var panel = document.createElement('div');
        panel.className = 'gs-panel';
        panel.id = 'gs-panel-' + inst.id;
        panel.setAttribute('role', 'listbox');

        function tambahOpsi(opsi) {
            var i = opsi.index;
            var baris = document.createElement('div');
            baris.className = 'gs-opt';
            baris.id = panel.id + '-o' + i;
            baris.setAttribute('role', 'option');
            baris.setAttribute('data-idx', String(i));
            baris.setAttribute('aria-selected', i === sel.selectedIndex ? 'true' : 'false');
            if (opsi.disabled) baris.setAttribute('aria-disabled', 'true');
            var teks = document.createElement('span');
            teks.className = 'gs-opt-text';
            teks.textContent = rapikan(opsi.textContent);
            baris.appendChild(teks);
            baris.insertAdjacentHTML('beforeend', SVG_CHECK);
            panel.appendChild(baris);
        }

        var anak = sel.children;
        for (var i = 0; i < anak.length; i++) {
            var node = anak[i];
            if (node.tagName === 'OPTGROUP') {
                var grup = document.createElement('div');
                grup.className = 'gs-group';
                grup.textContent = rapikan(node.label);
                panel.appendChild(grup);
                for (var j = 0; j < node.children.length; j++) {
                    if (node.children[j].tagName === 'OPTION') tambahOpsi(node.children[j]);
                }
            } else if (node.tagName === 'OPTION') {
                tambahOpsi(node);
            }
        }

        panel.addEventListener('click', function (e) {
            var baris = e.target.closest ? e.target.closest('.gs-opt') : null;
            if (!baris || baris.getAttribute('aria-disabled') === 'true') return;
            pilih(inst, parseInt(baris.getAttribute('data-idx'), 10));
        });
        panel.addEventListener('mousemove', function (e) {
            var baris = e.target.closest ? e.target.closest('.gs-opt') : null;
            if (!baris || baris.getAttribute('aria-disabled') === 'true') return;
            var i = parseInt(baris.getAttribute('data-idx'), 10);
            if (i === inst.aktifIdx) return;
            inst.aktifIdx = i;
            tandaiAktif(inst);
        });

        return panel;
    }

    function tandaiAktif(inst) {
        var baris = inst.panel.querySelectorAll('.gs-opt');
        var aktifEl = null;
        for (var i = 0; i < baris.length; i++) {
            var cocok = parseInt(baris[i].getAttribute('data-idx'), 10) === inst.aktifIdx;
            baris[i].classList.toggle('is-active', cocok);
            if (cocok) aktifEl = baris[i];
        }
        if (aktifEl) {
            inst.face.setAttribute('aria-activedescendant', aktifEl.id);
            if (aktifEl.scrollIntoView) aktifEl.scrollIntoView({ block: 'nearest' });
        }
    }

    function letakPanel(inst) {
        var r = inst.face.getBoundingClientRect();
        var panel = inst.panel;
        var lebar = Math.round(Math.min(Math.max(r.width, 200), window.innerWidth - 16));
        panel.style.width = lebar + 'px';
        panel.style.maxHeight = Math.min(320, window.innerHeight - 24) + 'px';
        panel.style.top = '0px';
        panel.style.left = Math.round(Math.max(8, Math.min(r.left, window.innerWidth - lebar - 8))) + 'px';
        var tinggi = panel.offsetHeight;
        var atas = r.bottom + 6;
        if (atas + tinggi > window.innerHeight - 8 && r.top - tinggi - 6 >= 8) {
            atas = r.top - tinggi - 6;
        }
        // Kalau bawah dan atas sama-sama tidak cukup (viewport pendek /
        // keyboard ponsel terbuka), jepit panel ke dalam layar.
        atas = Math.max(8, Math.min(atas, window.innerHeight - tinggi - 8));
        panel.style.top = Math.round(atas) + 'px';
    }

    function bukaPanel(inst) {
        if (inst.sel.disabled) return;
        if (terbuka && terbuka !== inst) tutupPanel(terbuka);
        inst.panel = buatPanel(inst);
        document.body.appendChild(inst.panel);
        letakPanel(inst);
        inst.face.setAttribute('aria-expanded', 'true');
        inst.face.setAttribute('aria-controls', inst.panel.id);
        inst.wrap.classList.add('is-open');
        inst.aktifIdx = inst.sel.selectedIndex > -1 ? inst.sel.selectedIndex : 0;
        tandaiAktif(inst);
        terbuka = inst;
    }

    function tutupPanel(inst) {
        if (!inst) return;
        if (inst.panel && inst.panel.parentNode) inst.panel.parentNode.removeChild(inst.panel);
        inst.panel = null;
        inst.face.setAttribute('aria-expanded', 'false');
        inst.face.removeAttribute('aria-controls');
        inst.face.removeAttribute('aria-activedescendant');
        inst.wrap.classList.remove('is-open');
        if (terbuka === inst) terbuka = null;
    }

    function pilih(inst, i) {
        var sel = inst.sel;
        if (!sel.options[i] || sel.options[i].disabled) return;
        var berubah = sel.selectedIndex !== i;
        if (berubah) sel.selectedIndex = i;
        inst.sinkron();
        tutupPanel(inst);
        inst.face.focus();
        if (berubah) sel.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function gerak(inst, arah) {
        var total = inst.sel.options.length;
        if (!total) return;
        var i = inst.aktifIdx;
        for (var n = 0; n < total; n++) {
            i = (i + arah + total) % total;
            if (!inst.sel.options[i].disabled) {
                inst.aktifIdx = i;
                tandaiAktif(inst);
                return;
            }
        }
    }

    function keUjung(inst, idx) {
        var total = inst.sel.options.length;
        if (!total) return;
        var arah = idx > inst.aktifIdx ? 1 : -1;
        inst.aktifIdx = idx;
        if (inst.sel.options[idx].disabled) {
            for (var n = 0; n < total; n++) {
                idx = (idx + arah + total) % total;
                if (!inst.sel.options[idx].disabled) break;
            }
            inst.aktifIdx = idx;
        }
        tandaiAktif(inst);
    }

    function adaInvalidSebelum(inst) {
        var form = inst.sel.form;
        if (!form) return false;
        var kontrol = form.querySelectorAll('input, select, textarea');
        for (var i = 0; i < kontrol.length; i++) {
            var el = kontrol[i];
            if (el === inst.sel) return false;
            if (el.willValidate && !el.validity.valid) return true;
        }
        return false;
    }

    function mulai(sel) {
        if (!sel || sel.dataset.gs === '1') return;
        if (sel.multiple || sel.size > 1) return;
        sel.dataset.gs = '1';

        var cs = getComputedStyle(sel);
        var warna = cs.color;

        var wrap = document.createElement('span');
        wrap.className = 'gs';
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);

        var face = document.createElement('button');
        face.type = 'button';
        face.className = 'gs-face';
        face.setAttribute('role', 'combobox');
        face.setAttribute('aria-haspopup', 'listbox');
        face.setAttribute('aria-expanded', 'false');
        face.innerHTML = '<span class="gs-label"></span>' + SVG_CHEVRON;
        face.style.fontFamily = cs.fontFamily;
        face.style.fontSize = cs.fontSize;
        face.style.fontWeight = cs.fontWeight;
        face.style.lineHeight = cs.lineHeight;
        face.style.letterSpacing = cs.letterSpacing;
        face.style.padding = '0 ' + cs.paddingRight + ' 0 ' + cs.paddingLeft;
        face.style.borderRadius = cs.borderRadius;
        face.style.setProperty('--gs-ink', warna);
        wrap.appendChild(face);

        var err = document.createElement('div');
        err.className = 'gs-err';
        err.id = 'gs-err-' + (++idUrut);
        wrap.appendChild(err);

        var inst = {
            id: idUrut,
            sel: sel,
            wrap: wrap,
            face: face,
            err: err,
            label: face.querySelector('.gs-label'),
            panel: null,
            aktifIdx: -1,
            nama: namaField(sel)
        };

        inst.sinkron = function () {
            var teks = teksNilai(sel);
            inst.label.textContent = teks;
            wrap.classList.toggle('is-placeholder', sel.value === '' && teks !== '');
            if (inst.nama) {
                face.setAttribute('aria-label', teks ? inst.nama + ': ' + teks : inst.nama);
            }
            if (sel.value !== '') {
                wrap.classList.remove('is-invalid');
                face.removeAttribute('aria-invalid');
                face.removeAttribute('aria-describedby');
            }
            if (sel.disabled) {
                wrap.classList.add('is-disabled');
                face.disabled = true;
            }
        };
        inst.sinkron();

        /* Sembunyikan teks + panah bawaan; kotak select tetap jadi latarnya */
        sel.style.color = 'transparent';
        sel.style.webkitTextFillColor = 'transparent';
        sel.style.appearance = 'none';
        sel.style.webkitAppearance = 'none';
        sel.style.backgroundImage = 'none';
        sel.style.width = '100%';
        sel.style.cursor = 'pointer';
        sel.tabIndex = -1;
        sel.setAttribute('aria-hidden', 'true');

        sel.addEventListener('change', function () { inst.sinkron(); });

        sel.addEventListener('invalid', function (e) {
            e.preventDefault();
            if (wrap.classList.contains('is-invalid')) return;
            wrap.classList.add('is-invalid');
            face.setAttribute('aria-invalid', 'true');
            face.setAttribute('aria-describedby', err.id);
            err.textContent = inst.nama ? ('Pilih ' + inst.nama.toLowerCase() + ' dulu.') : 'Pilih salah satu dulu.';
            /* Tiru perilaku browser: fokus ke kontrol tidak valid pertama */
            if (!adaInvalidSebelum(inst)) {
                window.setTimeout(function () {
                    if (document.contains(face)) face.focus();
                }, 0);
            }
        });

        face.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (e.detail === 0) return;   /* klik dari keyboard sudah ditangani keydown */
            if (terbuka === inst) tutupPanel(inst);
            else bukaPanel(inst);
        });

        var ketikan = '';
        var waktuKetikan = 0;

        face.addEventListener('keydown', function (e) {
            var sedangTerbuka = !!inst.panel;

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!sedangTerbuka) bukaPanel(inst);
                else gerak(inst, e.key === 'ArrowDown' ? 1 : -1);
            } else if (e.key === 'Home' || e.key === 'End') {
                if (!sedangTerbuka) return;
                e.preventDefault();
                keUjung(inst, e.key === 'Home' ? 0 : sel.options.length - 1);
            } else if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                e.preventDefault();
                if (!sedangTerbuka) bukaPanel(inst);
                else if (inst.aktifIdx > -1) pilih(inst, inst.aktifIdx);
            } else if (e.key === 'Escape' || e.key === 'Esc') {
                if (sedangTerbuka) {
                    e.preventDefault();
                    tutupPanel(inst);
                }
            } else if (e.key === 'Tab') {
                if (sedangTerbuka) tutupPanel(inst);
            } else if (sedangTerbuka && e.key.length === 1 && e.key.trim() !== '') {
                var sekarang = Date.now();
                if (sekarang - waktuKetikan > 700) ketikan = '';
                ketikan += e.key.toLowerCase();
                waktuKetikan = sekarang;
                for (var i = 0; i < sel.options.length; i++) {
                    if (rapikan(sel.options[i].textContent).toLowerCase().indexOf(ketikan) === 0) {
                        keUjung(inst, i);
                        break;
                    }
                }
            }
        });

        sel.addEventListener('focus', function () {
            /* fokus bisa datang dari klik pada teks <label> */
            if (document.activeElement === sel) face.focus();
        });
    }

    function init() {
        var daftar = document.querySelectorAll('select');
        for (var i = 0; i < daftar.length; i++) mulai(daftar[i]);
    }

    document.addEventListener('pointerdown', function (e) {
        if (!terbuka) return;
        if (terbuka.panel && terbuka.panel.contains(e.target)) return;
        if (terbuka.face.contains(e.target)) return;
        tutupPanel(terbuka);
    }, true);

    window.addEventListener('resize', function () {
        if (terbuka) tutupPanel(terbuka);
    });

    window.addEventListener('scroll', function (e) {
        if (!terbuka) return;
        if (terbuka.panel && e.target && terbuka.panel.contains(e.target)) return;
        tutupPanel(terbuka);
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();

