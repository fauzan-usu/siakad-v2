<?php
// modules/superadmin/guru.php — CRUD Data Guru
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

// ── HAPUS ──────────────────────────────────────────────────
if ($action === 'hapus' && $id) {
    // Soft delete
    $db->prepare("UPDATE users SET aktif=0 WHERE id=? AND role='guru'")->execute([$id]);
    setFlash('success', 'Guru berhasil dinonaktifkan.');
    header('Location: ' . APP_URL . '/modules/superadmin/guru.php');
    exit;
}

// ── SIMPAN (CREATE / UPDATE) ───────────────────────────────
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
            // Update
            if ($pwd) {
                $hashed = password_hash($pwd, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET nama=?,email=?,username=?,password=? WHERE id=? AND role='guru'");
                $stmt->execute([$nama, $email, $username, $hashed, $editId]);
            } else {
                $stmt = $db->prepare("UPDATE users SET nama=?,email=?,username=? WHERE id=? AND role='guru'");
                $stmt->execute([$nama, $email, $username, $editId]);
            }
            setFlash('success', 'Data guru berhasil diperbarui.');
        } else {
            // Insert
            if (!$pwd) { $error = 'Password wajib diisi untuk guru baru.'; $action = 'tambah'; }
            else {
                $hashed = password_hash($pwd, PASSWORD_DEFAULT);
                try {
                    $stmt = $db->prepare("INSERT INTO users (nama,email,username,password,role) VALUES (?,?,?,?,'guru')");
                    $stmt->execute([$nama, $email, $username, $hashed]);
                    setFlash('success', 'Guru baru berhasil ditambahkan.');
                } catch (PDOException $e) {
                    $error  = 'Email atau username sudah digunakan.';
                    $action = 'tambah';
                }
            }
        }
        if (!$error) {
            header('Location: ' . APP_URL . '/modules/superadmin/guru.php');
            exit;
        }
    }
}

// ── DATA UNTUK EDIT ────────────────────────────────────────
$editData = null;
if ($action === 'edit' && $id) {
    $editData = $db->prepare("SELECT * FROM users WHERE id=? AND role='guru'");
    $editData->execute([$id]);
    $editData = $editData->fetch();
    if (!$editData) { header('Location: ' . APP_URL . '/modules/superadmin/guru.php'); exit; }
}

// ── LIST DATA ─────────────────────────────────────────────
$search = sanitize($_GET['q'] ?? '');
$sqlSearch = $search ? "%$search%" : '%';
$gurList = $db->prepare("
    SELECT u.*,
           COUNT(DISTINCT gm.kelas_id) as total_kelas
    FROM users u
    LEFT JOIN guru_mengajar gm ON gm.guru_id = u.id
    WHERE u.role='guru' AND u.aktif=1
      AND (u.nama LIKE ? OR u.email LIKE ? OR u.username LIKE ?)
    GROUP BY u.id
    ORDER BY u.nama
");
$gurList->execute([$sqlSearch, $sqlSearch, $sqlSearch]);
$gurList = $gurList->fetchAll();

$pageTitle = 'Manajemen Guru';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="mb-0 fw-bold" style="color:var(--primary);">Data Guru</h5>
        <small class="text-muted"><?= count($gurList) ?> guru aktif terdaftar</small>
    </div>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Tambah Guru
    </a>
</div>

<?php if ($action === 'tambah' || $action === 'edit'): ?>
<!-- FORM TAMBAH / EDIT -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-person-badge me-2"></i>
        <?= $action === 'edit' ? 'Edit Data Guru' : 'Tambah Guru Baru' ?>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control"
                           value="<?= e($editData['nama'] ?? ($_POST['nama'] ?? '')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control"
                           value="<?= e($editData['email'] ?? ($_POST['email'] ?? '')) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control"
                           value="<?= e($editData['username'] ?? ($_POST['username'] ?? '')) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">
                        Password <?= $action === 'edit' ? '<small class="text-muted">(kosongkan jika tidak diubah)</small>' : '<span class="text-danger">*</span>' ?>
                    </label>
                    <input type="password" name="password" class="form-control"
                           placeholder="<?= $action === 'edit' ? 'Biarkan kosong jika tidak diubah' : 'Minimal 6 karakter' ?>">
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i><?= $action === 'edit' ? 'Simpan Perubahan' : 'Tambah Guru' ?>
                </button>
                <a href="?" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- SEARCH -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="action" value="list">
            <input type="text" name="q" class="form-control form-control-sm"
                   placeholder="Cari nama, email, atau username..." value="<?= e($search) ?>">
            <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
            <?php if ($search): ?><a href="?" class="btn btn-outline-secondary btn-sm">Reset</a><?php endif; ?>
        </form>
    </div>
</div>

<!-- TABLE -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="40">#</th>
                        <th>Nama Guru</th>
                        <th>Email</th>
                        <th>Username</th>
                        <th>Kelas Diampu</th>
                        <th>Bergabung</th>
                        <th width="120">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($gurList)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data guru ditemukan.</td></tr>
                    <?php else: ?>
                    <?php foreach ($gurList as $i => $g): ?>
                    <tr>
                        <td class="text-muted"><?= $i+1 ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="background:var(--primary);width:34px;height:34px;font-size:12px;">
                                    <?= getInitials($g['nama']) ?>
                                </div>
                                <strong><?= e($g['nama']) ?></strong>
                            </div>
                        </td>
                        <td><?= e($g['email']) ?></td>
                        <td><code><?= e($g['username']) ?></code></td>
                        <td>
                            <span class="badge bg-info text-dark"><?= $g['total_kelas'] ?> kelas</span>
                        </td>
                        <td><small class="text-muted"><?= formatTanggalID($g['created_at']) ?></small></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="?action=edit&id=<?= $g['id'] ?>"
                                   class="btn btn-warning btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="?action=hapus&id=<?= $g['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Yakin menonaktifkan guru ini?')"
                                   title="Hapus">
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
