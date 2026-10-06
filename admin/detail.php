<?php
require __DIR__ . '/../config/koneksi.php';
wajib_admin();

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $koneksi->prepare("SELECT l.*, k.nama AS kategori, u.nama AS pelapor, u.nis, u.email FROM laporan l JOIN kategori k ON k.id=l.kategori_id JOIN users u ON u.id=l.user_id WHERE l.id=?");
$stmt->bind_param('i',$id); $stmt->execute(); $laporan=$stmt->get_result()->fetch_assoc(); $stmt->close();
if(!$laporan){ set_flash('error','Laporan tidak ditemukan.'); header('Location: '.BASE_URL.'/admin/index.php'); exit; }

// Hapus laporan dari halaman detail
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['_hapus_laporan_detail'])){
    csrf_check_or_die();
    $foto = $laporan['foto'] ?? null;
    if (!empty($foto)) { $f = __DIR__ . '/../uploads/' . basename($foto); if (is_file($f)) @unlink($f); }
    $del = $koneksi->prepare('DELETE FROM laporan WHERE id=?');
    $del->bind_param('i',$id); $del->execute(); $del->close();
    $koneksi->query("DELETE FROM notifikasi WHERE link LIKE '%id=" . $id . "%' OR link LIKE '%" . $id . "'");
    set_flash('success','Laporan ' . $laporan['no_tiket'] . ' berhasil dihapus.');
    header('Location: '.BASE_URL.'/admin/index.php'); exit;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check_or_die();
    $isi = trim($_POST['isi'] ?? '');
    $status = $_POST['status'] ?? $laporan['status'];
    if($isi==='') $error='Isi tanggapan wajib diisi (minimal 10 karakter).';
    elseif(mb_strlen($isi)<10) $error='Tanggapan terlalu pendek, minimal 10 karakter.';
    elseif(mb_strlen($isi)>2000) $error='Tanggapan maksimal 2000 karakter.';
    else {
        $admin_id=(int)$_SESSION['user_id'];
        $stmt=$koneksi->prepare('INSERT INTO tanggapan (laporan_id, admin_id, isi) VALUES (?,?,?)');
        $stmt->bind_param('iis',$id,$admin_id,$isi); $stmt->execute(); $stmt->close();
        if(in_array($status,['Menunggu','Diproses','Selesai'],true)){
            $stmt=$koneksi->prepare('UPDATE laporan SET status=? WHERE id=?');
            $stmt->bind_param('si',$status,$id); $stmt->execute(); $stmt->close();
        }
        // Beri tahu pelapor lewat bell notifikasi
        kirim_notifikasi($koneksi, (int)$laporan['user_id'],
            'Tanggapan baru: ' . $laporan['no_tiket'],
            'Status: ' . $status . ' — ' . mb_strimwidth($isi, 0, 80, '…'),
            BASE_URL . '/detail_laporan.php?id=' . $id);
        set_flash('success','Tanggapan berhasil dikirim & status diperbarui.');
        header('Location: '.BASE_URL.'/admin/detail.php?id='.$id); exit;
    }
}
$stmt=$koneksi->prepare("SELECT t.*, u.nama AS nama_admin FROM tanggapan t JOIN users u ON u.id=t.admin_id WHERE t.laporan_id=? ORDER BY t.created_at ASC");
$stmt->bind_param('i',$id); $stmt->execute(); $tanggapan=$stmt->get_result();

$PAGE_TITLE='Tanggapi Laporan';
$ACTIVE_MENU='admin';
require __DIR__.'/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Tanggapi Laporan</h1>
        <p>Tiket: <code class="ticket-inline"><?= e($laporan['no_tiket']) ?></code> · <?= e(waktu_lalu($laporan['created_at'])) ?></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-outline"><?= icon('arrow-left',16) ?> Kembali ke Panel</a>
        <form method="POST" onsubmit="return confirm('Hapus laporan <?= e(addslashes($laporan['no_tiket'])) ?> beserta foto & tanggapan? Tidak bisa dikembalikan.')">
            <?= csrf_field() ?><input type="hidden" name="_hapus_laporan_detail" value="1">
            <button type="submit" class="btn btn-danger"><?= icon('trash',16) ?> Hapus Laporan</button>
        </form>
    </div>
</div>

<?php if($error): ?><div class="alert alert-error"><?= icon('alert-triangle') ?> <?= e($error) ?></div><?php endif; ?>

<div class="detail-grid">
    <div class="card">
        <div class="detail-header"><span class="chip"><?= e($laporan['kategori']) ?></span><?= badge_status($laporan['status']) ?></div>
        <h2><?= e($laporan['judul']) ?></h2>
        <p class="meta">Pelapor: <strong><?= e($laporan['pelapor']) ?></strong> (<?= e($laporan['nis']) ?>) · <?= e($laporan['email']) ?><br>Dikirim <?= date('d M Y, H:i',strtotime($laporan['created_at'])) ?> · <?= e(waktu_lalu($laporan['created_at'])) ?></p>
        <div class="detail-body"><?= nl2br(e($laporan['isi'])) ?></div>
        <?php if($laporan['foto']): ?>
            <p class="meta"><strong>Foto bukti:</strong></p>
            <a href="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" target="_blank"><img src="<?= BASE_URL ?>/uploads/<?= e($laporan['foto']) ?>" alt="Foto bukti" class="foto-bukti" loading="lazy"></a>
        <?php endif; ?>
        <div class="progress-status" style="margin-top:18px">
            <?php $urutan=['Menunggu','Diproses','Selesai']; $aktif=array_search($laporan['status'],$urutan,true); foreach($urutan as $i=>$s): ?>
                <div class="progress-step <?= $i<=$aktif?'done':'' ?>"><span class="dot"></span><span><?= e($s) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <div class="card">
            <h2><?= icon('message-circle',20) ?> Riwayat Tanggapan (<?= $tanggapan->num_rows ?>)</h2>
            <?php if($tanggapan->num_rows===0): ?><p class="meta">Belum ada tanggapan. Jadilah yang pertama menanggapi.</p>
            <?php else: ?><div class="chat-list"><?php while($t=$tanggapan->fetch_assoc()): ?><div class="chat-item"><div class="chat-head"><strong><?= e($t['nama_admin']) ?></strong> <span class="badge badge-info">Admin</span></div><p><?= nl2br(e($t['isi'])) ?></p><small class="meta"><?= date('d M Y, H:i',strtotime($t['created_at'])) ?> · <?= e(waktu_lalu($t['created_at'])) ?></small></div><?php endwhile; ?></div><?php endif; ?>
        </div>

        <div class="card">
            <h2><?= icon('pen',20) ?> Kirim Tanggapan</h2>
            <form method="POST" class="form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="isi">Isi Tanggapan <small id="c-tanggapan" class="meta">0 / 2000</small></label>
                    <textarea id="isi" name="isi" rows="5" required maxlength="2000" placeholder="Tulis tindak lanjut atau penjelasan untuk pelapor..."></textarea>
                </div>
                <div class="form-group">
                    <label for="status">Ubah Status Laporan</label>
                    <select id="status" name="status">
                        <?php foreach(['Menunggu','Diproses','Selesai'] as $s): ?><option value="<?= $s ?>" <?= $laporan['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><?= icon('send') ?> Kirim Tanggapan</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__.'/../includes/footer.php'; ?>
