// Toast notif modern (pengganti alert kuno)
function showToast(msg, type = 'info', duration = 3500) {
    let wrap = document.querySelector('.toast-container');
    if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-container'; document.body.appendChild(wrap); }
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
function previewFoto(input) {
    const img = document.getElementById('preview-foto');
    const meta = document.getElementById('foto-meta');
    const zone = document.getElementById('drop-zone');
    if (!img) return;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 5 * 1024 * 1024) {
            showToast('Foto kebesaran (' + (file.size/1024/1024).toFixed(1) + ' MB). Maksimal 5 MB — kompres dulu ya.', 'error', 4000);
            input.value = '';
            img.hidden = true;
            if (meta) meta.hidden = true;
            return;
        }
        const allow = ['image/jpeg','image/png','image/webp'];
        if (file.type && !allow.includes(file.type)) {
            showToast('Format foto harus JPG, PNG, atau WEBP.', 'error');
            input.value = '';
            img.hidden = true;
            return;
        }
        img.src = URL.createObjectURL(file);
        img.hidden = false;
        if (meta) {
            meta.textContent = file.name + ' • ' + (file.size/1024).toFixed(0) + ' KB';
            meta.hidden = false;
        }
        if (zone) zone.style.borderColor = 'var(--success)';
    } else {
        img.hidden = true;
        if (meta) meta.hidden = true;
    }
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

    // loading state pada tombol submit
    document.querySelectorAll('form').forEach(f=>{
        f.addEventListener('submit', ()=>{
            const btn=f.querySelector('button[type="submit"]');
            if(btn){ btn.dataset.orig=btn.innerHTML; btn.disabled=true; btn.style.opacity='.7'; btn.innerHTML='Memproses…'; setTimeout(()=>{btn.disabled=false; btn.style.opacity=''; if(btn.dataset.orig) btn.innerHTML=btn.dataset.orig;}, 4000); }
        });
    });
});

// Hilangkan alert otomatis setelah 5 detik + animasi
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .5s ease, transform .5s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-6px)';
            setTimeout(function () { el.remove(); }, 500);
        }, 5000);
    });
});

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
