<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_or_die();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama'] ?? '');
        if ($nama === '') $error='Nama kategori wajib diisi.';
        elseif(mb_strlen($nama)<3) $error='Nama kategori minimal 3 karakter.';
        elseif(mb_strlen($nama)>60) $error='Nama kategori maksimal 60 karakter.';
        else {
            $stmt = $koneksi->prepare('INSERT INTO kategori (nama) VALUES (?)');
            $stmt->bind_param('s', $nama);
            if ($stmt->execute()) set_flash('success','Kategori "'.$nama.'" berhasil ditambahkan.');
            else $error='Kategori sudah ada atau gagal disimpan.';
            $stmt->close();
        }
    } elseif ($aksi === 'hapus') {
        $kid = (int)($_POST['id'] ?? 0);
        $stmt = $koneksi->prepare('SELECT COUNT(*) AS n FROM laporan WHERE kategori_id=?');
        $stmt->bind_param('i',$kid); $stmt->execute(); $dipakai=(int)$stmt->get_result()->fetch_assoc()['n']; $stmt->close();
        if ($dipakai>0) $error="Kategori tidak bisa dihapus karena dipakai oleh $dipakai laporan.";
        else { $stmt=$koneksi->prepare('DELETE FROM kategori WHERE id=?'); $stmt->bind_param('i',$kid); $stmt->execute(); $stmt->close(); set_flash('success','Kategori berhasil dihapus.'); }
    } elseif ($aksi === 'edit') {
        $kid=(int)($_POST['id']??0); $nama=trim($_POST['nama']??'');
        if($nama===''||mb_strlen($nama)<3) $error='Nama kategori baru minimal 3 karakter.';
        else { $stmt=$koneksi->prepare('UPDATE kategori SET nama=? WHERE id=?'); $stmt->bind_param('si',$nama,$kid); if($stmt->execute() && $stmt->affected_rows>=0) set_flash('success','Kategori diperbarui.'); else $error='Gagal memperbarui (mungkin duplikat).'; $stmt->close(); }
    }
    if ($error==='') { header('Location: '.BASE_URL.'/admin/kategori.php'); exit; }
}

// Pagination: 5 kategori per halaman
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 5;
$total_rows = (int)$koneksi->query("SELECT COUNT(*) AS n FROM kategori")->fetch_assoc()['n'];
$total_pages = max(1, (int)ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;
$stmt = $koneksi->prepare("SELECT k.*, COUNT(l.id) AS jumlah FROM kategori k LEFT JOIN laporan l ON l.kategori_id=k.id GROUP BY k.id ORDER BY k.nama LIMIT ? OFFSET ?");
$stmt->bind_param('ii', $per_page, $offset);
$stmt->execute();
$kategori_list = $stmt->get_result();

function kpage($p) {
    return '?page=' . (int)$p;
}

$PAGE_TITLE='Kelola Kategori';
$ACTIVE_MENU='kategori';
require __DIR__.'/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= icon('sliders',26) ?> Kelola Kategori</h1>
        <p>Tambah, ubah, atau hapus kategori laporan.</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline"><?= icon('arrow-left',16) ?> Kembali ke Panel</a>
</div>

<?php if($error): ?><div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div><?php endif; ?>

<div class="detail-grid">
    <div class="card">
        <h2>Daftar Kategori</h2>
        <p class="meta" style="margin-bottom:12px"><?= $total_rows ?> kategori · Halaman <?= $page ?>/<?= $total_pages ?></p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama Kategori</th><th>Jumlah Laporan</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php while($k=$kategori_list->fetch_assoc()): ?>
                    <tr>
                        <td><span class="kategori-mini-icon"><?= icon(kategori_icon($k['nama']),16) ?></span> <strong><?= e($k['nama']) ?></strong></td>
                        <td><span class="badge badge-secondary"><?= (int)$k['jumlah'] ?> laporan</span></td>
                        <td style="display:flex;gap:6px;flex-wrap:wrap">
                            <form method="POST" class="inline-form" onsubmit="const n=prompt('Nama baru kategori:', '<?= e($k['nama']) ?>'); if(n===null) return false; this.querySelector('[name=nama]').value=n; return n.trim()!=='';">
                                <?= csrf_field() ?><input type="hidden" name="aksi" value="edit"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><input type="hidden" name="nama" value=""><button type="submit" class="btn btn-sm btn-outline">Ubah</button>
                            </form>
                            <form method="POST" class="inline-form" onsubmit="return confirm('Hapus kategori &quot;<?= e($k['nama']) ?>&quot;?')">
                                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><button type="submit" class="btn btn-sm btn-danger" <?= $k['jumlah']>0?'disabled title="Sedang dipakai"':'' ?>>Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <a class="btn btn-sm btn-outline" href="<?= e(kpage(max(1, $page - 1))) ?>" <?= $page <= 1 ? 'style="pointer-events:none;opacity:.5"' : '' ?>>&lt; Sebelumnya</a>
            <?php for ($p = max(1, $page - 2); $p <= min($total_pages, $page + 2); $p++): ?>
                <a href="<?= e(kpage($p)) ?>" class="page-num <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a class="btn btn-sm btn-outline" href="<?= e(kpage(min($total_pages, $page + 1))) ?>" <?= $page >= $total_pages ? 'style="pointer-events:none;opacity:.5"' : '' ?>>Selanjutnya &gt;</a>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><?= icon('plus',20) ?> Tambah Kategori</h2>
        <form method="POST" class="form">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
            <div class="form-group">
                <label for="nama">Nama Kategori Baru</label>
                <input type="text" id="nama" name="nama" required maxlength="60" placeholder="Contoh: Laboratorium" aria-describedby="nama-kategori-help">
                <?= field_help('3–60 karakter. Ikon menyesuaikan nama kategori secara otomatis.', 'nama-kategori-help') ?>
            </div>
            <button type="submit" class="btn btn-primary">Tambah</button>
        </form>
        <p class="meta" style="margin-top:12px">Ikon kategori otomatis sesuai nama (akademik, kantin, kebersihan, dll).</p>
    </div>
</div>

<?php require __DIR__.'/../includes/footer.php'; ?>
