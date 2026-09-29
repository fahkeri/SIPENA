// Preview foto sebelum diunggah (halaman Buat Laporan)
function previewFoto(input) {
    const img = document.getElementById('preview-foto');
    if (!img) return;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 2 * 1024 * 1024) {
            alert('Ukuran foto maksimal 2 MB.');
            input.value = '';
            img.hidden = true;
            return;
        }
        img.src = URL.createObjectURL(file);
        img.hidden = false;
    } else {
        img.hidden = true;
    }
}

// Toggle tampil/sembunyi password (tombol ikon mata)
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

// Hilangkan alert otomatis setelah 5 detik
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.alert').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .5s ease';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 500);
        }, 5000);
    });
});
