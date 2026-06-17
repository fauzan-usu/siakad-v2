<?php
// modules/superadmin/pengumuman.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

if ($action === 'hapus' && $id) {
    $db->prepare("UPDATE pengumuman SET aktif=0 WHERE id=?")->execute([$id]);
    setFlash('success', 'Pengumuman dihapus.');
    header('Location: ' . APP_URL . '/modules/superadmin/pengumuman.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul  = sanitize($_POST['judul'] ?? '');
    $isi    = sanitize($_POST['isi'] ?? '');
    $target = sanitize($_POST['target'] ?? 'semua');
    $editId = (int)($_POST['edit_id'] ?? 0);
    if ($judul && $isi) {
        if ($editId) {
            $db->prepare("UPDATE pengumuman SET judul=?,isi=?,target=? WHERE id=?")
               ->execute([$judul, $isi, $target, $editId]);
            setFlash('success', 'Pengumuman diperbarui.');
        } else {
            $db->prepare("INSERT INTO pengumuman (judul,isi,penulis_id,target) VALUES (?,?,?,?)")
               ->execute([$judul, $isi, $_SESSION['user_id'], $target]);
            setFlash('success', 'Pengumuman ditambahkan.');
        }
        header('Location: ' . APP_URL . '/modules/superadmin/pengumuman.php'); exit;
    }
}

$editData = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM pengumuman WHERE id=?");
    $s->execute([$id]); $editData = $s->fetch();
}

$list = $db->query("
    SELECT p.*, u.nama as penulis FROM pengumuman p
    JOIN users u ON u.id = p.penulis_id WHERE p.aktif=1 ORDER BY p.created_at DESC
")->fetchAll();

$pageTitle = 'Pengumuman';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-bold" style="color:var(--primary);">Manajemen Pengumuman</h5>
    <a href="?action=tambah" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Buat Pengumuman</a>
</div>

<?php if ($action === 'tambah' || $action === 'edit'): ?>
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-megaphone me-2"></i><?= $action==='edit'?'Edit Pengumuman':'Buat Pengumuman Baru' ?></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Judul Pengumuman</label>
                    <input type="text" name="judul" class="form-control" value="<?=e($editData['judul']??'')?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Target Penerima</label>
                    <select name="target" class="form-select">
                        <?php foreach (['semua'=>'Semua (Guru & Murid)','guru'=>'Guru saja','murid'=>'Murid saja'] as $v=>$l): ?>
                        <option value="<?=$v?>" <?=($editData['target']??'semua')===$v?'selected':''?>><?=$l?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Isi Pengumuman</label>
                    <textarea name="isi" class="form-control" rows="5" required><?=e($editData['isi']??'')?></textarea>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Kirim</button>
                <a href="?" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach($list as $p): ?>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <h6 class="fw-700 mb-1" style="color:var(--primary);"><?=e($p['judul'])?></h6>
                    <span class="badge bg-<?=$p['target']==='semua'?'primary':($p['target']==='guru'?'info':'success')?> ms-2" style="font-size:10px;">
                        <?=ucfirst($p['target'])?>
                    </span>
                </div>
                <p class="text-muted mb-2" style="font-size:12.5px;"><?=e(mb_substr($p['isi'],0,150))?><?=mb_strlen($p['isi'])>150?'...':''?></p>
                <small class="text-muted"><?=e($p['penulis'])?> · <?=formatTanggalID($p['created_at'])?></small>
            </div>
            <div class="card-footer bg-white border-top-0 d-flex gap-2 pt-0 px-3 pb-3">
                <a href="?action=edit&id=<?=$p['id']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
                <a href="?action=hapus&id=<?=$p['id']?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('Hapus pengumuman ini?')"><i class="bi bi-trash me-1"></i>Hapus</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
