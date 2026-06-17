<?php
// modules/superadmin/murid.php — Manajemen Data Murid
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

if ($action === 'hapus' && $id) {
    $db->prepare("UPDATE users SET aktif=0 WHERE id=? AND role='murid'")->execute([$id]);
    setFlash('success', 'Murid berhasil dinonaktifkan.');
    header('Location: ' . APP_URL . '/modules/superadmin/murid.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = sanitize($_POST['nama'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $username = sanitize($_POST['username'] ?? '');
    $pwd      = $_POST['password'] ?? '';
    $editId   = (int)($_POST['edit_id'] ?? 0);

    if (!$nama || !$email || !$username) {
        $error  = 'Nama, email, dan username wajib diisi.';
        $action = $editId ? 'edit' : 'tambah';
    } else {
        if ($editId) {
            if ($pwd) {
                $hashed = password_hash($pwd, PASSWORD_DEFAULT);
                $db->prepare("UPDATE users SET nama=?,email=?,username=?,password=? WHERE id=? AND role='murid'")
                   ->execute([$nama, $email, $username, $hashed, $editId]);
            } else {
                $db->prepare("UPDATE users SET nama=?,email=?,username=? WHERE id=? AND role='murid'")
                   ->execute([$nama, $email, $username, $editId]);
            }
            setFlash('success', 'Data murid berhasil diperbarui.');
        } else {
            if (!$pwd) { $error = 'Password wajib diisi.'; $action = 'tambah'; }
            else {
                try {
                    $hashed = password_hash($pwd, PASSWORD_DEFAULT);
                    $db->prepare("INSERT INTO users (nama,email,username,password,role) VALUES (?,?,?,?,'murid')")
                       ->execute([$nama, $email, $username, $hashed]);
                    setFlash('success', 'Murid baru berhasil ditambahkan.');
                } catch (PDOException $e) {
                    $error  = 'Email atau username sudah digunakan.';
                    $action = 'tambah';
                }
            }
        }
        if (!$error) { header('Location: ' . APP_URL . '/modules/superadmin/murid.php'); exit; }
    }
}

$editData = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM users WHERE id=? AND role='murid'");
    $s->execute([$id]);
    $editData = $s->fetch();
}

$search = sanitize($_GET['q'] ?? '');
$kelas_filter = (int)($_GET['kelas_id'] ?? 0);
$sqlSearch = $search ? "%$search%" : '%';

$sql = "
    SELECT u.*, mk.kelas_id, k.nama_kelas
    FROM users u
    LEFT JOIN murid_kelas mk ON mk.murid_id = u.id AND mk.aktif=1
    LEFT JOIN kelas k ON k.id = mk.kelas_id
    WHERE u.role='murid' AND u.aktif=1
      AND (u.nama LIKE ? OR u.email LIKE ? OR u.username LIKE ?)
";
$params = [$sqlSearch, $sqlSearch, $sqlSearch];
if ($kelas_filter) { $sql .= " AND mk.kelas_id = ?"; $params[] = $kelas_filter; }
$sql .= " ORDER BY u.nama";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$muridList = $stmt->fetchAll();

$kelasList = $db->query("SELECT id, nama_kelas, tingkat FROM kelas WHERE aktif=1 ORDER BY tingkat, nama_kelas")->fetchAll();

$pageTitle = 'Manajemen Murid';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="mb-0 fw-bold" style="color:var(--primary);">Data Murid</h5>
        <small class="text-muted"><?= count($muridList) ?> murid aktif terdaftar</small>
    </div>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Tambah Murid
    </a>
</div>

<?php if ($action === 'tambah' || $action === 'edit'): ?>
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-person me-2"></i><?= $action === 'edit' ? 'Edit Murid' : 'Tambah Murid Baru' ?></div>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control"
                           value="<?= e($editData['nama'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control"
                           value="<?= e($editData['email'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control"
                           value="<?= e($editData['username'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">
                        Password <?= $action === 'edit' ? '<small class="text-muted">(kosongkan jika tidak diubah)</small>' : '<span class="text-danger">*</span>' ?>
                    </label>
                    <input type="password" name="password" class="form-control">
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i><?= $action === 'edit' ? 'Simpan' : 'Tambah Murid' ?>
                </button>
                <a href="?" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Filter & Search -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="q" class="form-control form-control-sm" style="max-width:250px;"
                   placeholder="Cari nama / email..." value="<?= e($search) ?>">
            <select name="kelas_id" class="form-select form-select-sm" style="max-width:180px;">
                <option value="">Semua Kelas</option>
                <?php foreach ($kelasList as $k): ?>
                <option value="<?= $k['id'] ?>" <?= $kelas_filter == $k['id'] ? 'selected' : '' ?>>
                    <?= e($k['nama_kelas']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>Nama Murid</th><th>Username</th><th>Email</th><th>Kelas</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($muridList)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data murid.</td></tr>
                    <?php else: ?>
                    <?php foreach ($muridList as $i => $m): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="background:#059669;width:32px;height:32px;font-size:11px;">
                                    <?= getInitials($m['nama']) ?>
                                </div>
                                <strong><?= e($m['nama']) ?></strong>
                            </div>
                        </td>
                        <td><code><?= e($m['username']) ?></code></td>
                        <td><?= e($m['email']) ?></td>
                        <td>
                            <?php if ($m['nama_kelas']): ?>
                            <span class="badge bg-info text-dark"><?= e($m['nama_kelas']) ?></span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Belum ada kelas</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="?action=edit&id=<?= $m['id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i></a>
                                <a href="?action=hapus&id=<?= $m['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Nonaktifkan murid ini?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
