<?php
// modules/superadmin/mapel.php — CRUD Mata Pelajaran
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

if ($action === 'hapus' && $id) {
    $db->prepare("UPDATE mata_pelajaran SET aktif=0 WHERE id=?")->execute([$id]);
    setFlash('success', 'Mata pelajaran dinonaktifkan.');
    header('Location: ' . APP_URL . '/modules/superadmin/mapel.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = sanitize($_POST['nama'] ?? '');
    $kode    = strtoupper(sanitize($_POST['kode'] ?? ''));
    $deskr   = sanitize($_POST['deskripsi'] ?? '');
    $editId  = (int)($_POST['edit_id'] ?? 0);

    if (!$nama || !$kode) {
        $error  = 'Nama dan kode wajib diisi.';
        $action = $editId ? 'edit' : 'tambah';
    } else {
        try {
            if ($editId) {
                $db->prepare("UPDATE mata_pelajaran SET nama=?,kode=?,deskripsi=? WHERE id=?")
                   ->execute([$nama, $kode, $deskr ?: null, $editId]);
                setFlash('success', 'Mata pelajaran diperbarui.');
            } else {
                $db->prepare("INSERT INTO mata_pelajaran (nama,kode,deskripsi) VALUES (?,?,?)")
                   ->execute([$nama, $kode, $deskr ?: null]);
                setFlash('success', 'Mata pelajaran baru ditambahkan.');
            }
        } catch (PDOException $e) {
            $error = 'Kode mata pelajaran sudah digunakan.';
            $action = $editId ? 'edit' : 'tambah';
        }
        if (!$error) { header('Location: ' . APP_URL . '/modules/superadmin/mapel.php'); exit; }
    }
}

$editData = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM mata_pelajaran WHERE id=?");
    $s->execute([$id]);
    $editData = $s->fetch();
}

$mapelList = $db->query("SELECT * FROM mata_pelajaran WHERE aktif=1 ORDER BY nama")->fetchAll();

$pageTitle = 'Mata Pelajaran';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-bold" style="color:var(--primary);">Manajemen Mata Pelajaran</h5>
    <a href="?action=tambah" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Tambah Mapel</a>
</div>

<?php if ($action === 'tambah' || $action === 'edit'): ?>
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-journal-bookmark me-2"></i><?= $action==='edit'?'Edit Mapel':'Tambah Mapel Baru' ?></div>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" value="<?=e($editData['nama']??'')?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Kode <span class="text-danger">*</span></label>
                    <input type="text" name="kode" class="form-control text-uppercase"
                           value="<?=e($editData['kode']??'')?>" placeholder="MTK" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Deskripsi</label>
                    <input type="text" name="deskripsi" class="form-control" value="<?=e($editData['deskripsi']??'')?>">
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                <a href="?" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th>#</th><th>Kode</th><th>Nama Mata Pelajaran</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php if(empty($mapelList)): ?>
                <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada mata pelajaran.</td></tr>
                <?php else: ?>
                <?php foreach($mapelList as $i=>$m): ?>
                <tr>
                    <td><?=$i+1?></td>
                    <td><span class="badge bg-primary"><?=e($m['kode'])?></span></td>
                    <td><strong><?=e($m['nama'])?></strong></td>
                    <td><small class="text-muted"><?=$m['deskripsi']?e($m['deskripsi']):'-'?></small></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="?action=edit&id=<?=$m['id']?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i></a>
                            <a href="?action=hapus&id=<?=$m['id']?>" class="btn btn-danger btn-sm"
                               onclick="return confirm('Hapus mata pelajaran ini?')"><i class="bi bi-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
